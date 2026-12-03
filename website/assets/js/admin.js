/* Rhema admin - small helpers */
(function () {
  'use strict';
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Mobile sidebar */
  var side = document.getElementById('side'), tog = document.querySelector('.side-toggle');
  if (side && tog) tog.addEventListener('click', function () {
    var open = side.classList.toggle('open');
    tog.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  /* Confirm before deleting */
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  /* File drop zones show the chosen file name */
  $$('.drop').forEach(function (d) {
    var input = d.querySelector('input[type=file]'), label = d.querySelector('span');
    input.addEventListener('change', function () {
      if (input.files.length) label.textContent = input.files[0].name + ' (' + Math.round(input.files[0].size / 1024 / 1024 * 10) / 10 + ' MB)';
    });
    ['dragenter', 'dragover'].forEach(function (ev) { d.addEventListener(ev, function () { d.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { d.addEventListener(ev, function () { d.classList.remove('over'); }); });
  });

  /* Repeatable rows (service times, beliefs) */
  $$('[data-repeat]').forEach(function (wrap) {
    var tpl = document.getElementById(wrap.getAttribute('data-repeat'));
    var add = document.querySelector('[data-add="' + wrap.id + '"]');
    if (add && tpl) add.addEventListener('click', function () {
      wrap.insertAdjacentHTML('beforeend', tpl.innerHTML);
      var last = wrap.lastElementChild, i = last && last.querySelector('input');
      if (i) i.focus();
    });
    wrap.addEventListener('click', function (e) {
      var x = e.target.closest('.x');
      if (x) x.closest('.rep-row').remove();
    });
  });

  /* Warn about unsaved edits */
  $$('form[data-guard]').forEach(function (f) {
    var dirty = false;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* Show a busy state on long uploads */
  $$('form[enctype="multipart/form-data"]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit].primary');
      if (b && f.querySelector('input[type=file]') && $$('input[type=file]', f).some(function (i) { return i.files.length; })) {
        setTimeout(function () { b.disabled = true; b.textContent = 'Uploading… please keep this page open'; }, 0);
      }
    });
  });
})();
