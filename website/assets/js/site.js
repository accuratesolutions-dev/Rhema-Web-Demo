/* Rhema Baptist Church - public site behaviour (no libraries). */
(function () {
  'use strict';
  var doc = document.documentElement;
  doc.classList.remove('no-js');
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Toast */
  var toastEl = $('.toast'), toastTimer;
  function toast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 4200);
  }

  /* Mobile menu */
  var menuBtn = $('.menu-btn');
  if (menuBtn) {
    var setMenu = function (open) {
      document.body.classList.toggle('menu-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };
    menuBtn.addEventListener('click', function () { setMenu(!document.body.classList.contains('menu-open')); });
    $$('#menu a').forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  }

  /* Header shadow + quick bar hide near footer */
  var topbar = $('#topbar'), quick = $('.quickbar'), footer = $('.footer');
  function onScroll() {
    if (topbar) topbar.classList.toggle('scrolled', window.scrollY > 8);
    if (quick && footer) quick.classList.toggle('hide', footer.getBoundingClientRect().top < window.innerHeight - 40);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* Reveal on scroll */
  var reveals = $$('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (el, i) {
      el.style.transitionDelay = (el.dataset.delay || 0) + 'ms';
      io.observe(el);
    });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* AJAX forms: visit, prayer, rsvp, ministry sign-up */
  $$('form[data-ajax]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('[type=submit]'), msg = form.querySelector('.form-msg');
      var label = btn ? btn.textContent : '';
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Something went wrong. Please try again.' }; }); })
        .then(function (res) {
          if (msg) { msg.className = 'form-msg ' + (res.ok ? 'ok' : 'err'); msg.textContent = res.ok ? res.message : res.error; }
          if (res.ok) { form.reset(); toast(res.message); }
        })
        .catch(function () {
          if (msg) { msg.className = 'form-msg err'; msg.textContent = 'No connection. Check your internet and try again.'; }
        })
        .finally(function () { if (btn) { btn.disabled = false; btn.textContent = label; } });
    });
  });

  /* Event RSVP toggles */
  $$('[data-rsvp]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = document.getElementById(b.getAttribute('data-rsvp'));
      if (!f) return;
      var open = f.classList.toggle('open');
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var i = f.querySelector('input:not([type=hidden])'); if (i) i.focus(); }
    });
  });

  /* Copy buttons */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-copy');
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(function () { toast('Copied ' + t); }, function () { toast(t); });
      else toast(t);
    });
  });

  /* Giving */
  var give = $('#give-form');
  if (give) {
    var amountInput = $('#give-amount');
    $$('.amt', give).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('.amt', give).forEach(function (x) { x.classList.remove('on'); x.setAttribute('aria-pressed', 'false'); });
        b.classList.add('on'); b.setAttribute('aria-pressed', 'true');
        amountInput.value = b.getAttribute('data-amount');
        updateLabel();
      });
    });
    amountInput.addEventListener('input', function () {
      $$('.amt', give).forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-amount') === amountInput.value); });
      updateLabel();
    });
    function updateLabel() {
      var n = parseInt(amountInput.value, 10), l = $('#give-label');
      if (l) l.textContent = n > 0 ? '₦' + n.toLocaleString('en-NG') : '';
    }
    updateLabel();

    function loadPaystack(cb) {
      if (window.PaystackPop) return cb();
      var s = document.createElement('script');
      s.src = 'https://js.paystack.co/v1/inline.js';
      s.onload = cb;
      s.onerror = function () { toast('Could not reach Paystack. Check your connection or use bank transfer.'); resetBtn(); };
      document.head.appendChild(s);
    }
    var gbtn = $('#give-btn'), glabel = gbtn ? gbtn.innerHTML : '';
    function resetBtn() { if (gbtn) { gbtn.disabled = false; gbtn.innerHTML = glabel; } }
    var gmsg = give.querySelector('.form-msg');
    function showMsg(ok, text) { if (gmsg) { gmsg.className = 'form-msg ' + (ok ? 'ok' : 'err'); gmsg.textContent = text; } }

    give.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!give.dataset.pk) {
        var bank = $('#bank');
        if (bank) bank.scrollIntoView({ behavior: 'smooth', block: 'center' });
        toast('Online card giving is being set up. Please use the bank transfer details.');
        return;
      }
      gbtn.disabled = true; gbtn.textContent = 'Opening secure checkout…';
      fetch('give.php?action=init', { method: 'POST', body: new FormData(give), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res.ok) { showMsg(false, res.error); resetBtn(); return; }
          loadPaystack(function () {
            var handler = window.PaystackPop.setup({
              key: res.key, email: res.email, amount: res.amount, currency: 'NGN', ref: res.reference,
              metadata: { custom_fields: [{ display_name: 'Fund', variable_name: 'fund', value: res.fund }] },
              callback: function (resp) {
                showMsg(true, 'Confirming your gift…');
                fetch('give.php?action=verify&reference=' + encodeURIComponent(resp.reference), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                  .then(function (r) { return r.json(); })
                  .then(function (v) { showMsg(v.ok, v.ok ? v.message : v.error); if (v.ok) { give.reset(); toast(v.message); } })
                  .catch(function () { showMsg(true, 'Payment received. Your receipt will arrive by email.'); })
                  .finally(resetBtn);
              },
              onClose: function () { resetBtn(); }
            });
            handler.openIframe();
          });
        })
        .catch(function () { showMsg(false, 'No connection. Check your internet and try again.'); resetBtn(); });
    });
  }

  /* Sermon page: count a play once audio or video starts */
  var counted = false;
  $$('[data-play-count]').forEach(function (el) {
    var count = function () {
      if (counted) return; counted = true;
      var fd = new FormData(); fd.append('id', el.getAttribute('data-play-count')); fd.append('_csrf', el.getAttribute('data-csrf'));
      fetch('submit.php?type=play', { method: 'POST', body: fd, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    };
    el.addEventListener(el.tagName === 'AUDIO' ? 'play' : 'click', count, { once: true });
  });
  $$('[data-load-video]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var f = document.createElement('iframe');
      f.src = btn.getAttribute('data-load-video') + (btn.getAttribute('data-load-video').indexOf('?') > -1 ? '&' : '?') + 'autoplay=1';
      f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      f.allowFullscreen = true;
      f.title = btn.getAttribute('aria-label') || 'Sermon video';
      btn.innerHTML = ''; btn.appendChild(f);
    }, { once: true });
  });
})();
