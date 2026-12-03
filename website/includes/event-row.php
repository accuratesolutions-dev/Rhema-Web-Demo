<?php
/** One event row with an inline RSVP form. Expects $ev (array) and $i (int). */
$start = strtotime($ev['starts_at']);
$taken = $ev['capacity'] ? (int) val('SELECT COALESCE(SUM(guests),0) FROM rsvps WHERE event_id = ?', [$ev['id']]) : 0;
$full = $ev['capacity'] && $taken >= (int) $ev['capacity'];
$past = strtotime($ev['ends_at'] ?: $ev['starts_at']) < time();
$fid = 'rsvp-' . (int) $ev['id'];
?>
<div class="ev lift reveal" data-delay="<?= ($i ?? 0) * 70 ?>" id="event-<?= (int) $ev['id'] ?>">
  <div class="date"><small><?= strtoupper(date('M', $start)) ?></small><b><?= date('j', $start) ?></b></div>
  <div class="ev-info">
    <h3><?= e($ev['title']) ?></h3>
    <p><?= date('l', $start) ?> · <?= ftime($ev['starts_at']) ?><?= $ev['location'] ? ' · ' . e($ev['location']) : '' ?></p>
    <?php if (!empty($show_desc) && $ev['image_path']): ?><img src="<?= e($ev['image_path']) ?>" alt="" loading="lazy" style="width:100%;max-width:420px;border-radius:14px;margin:10px 0 4px;aspect-ratio:16/9;object-fit:cover"><?php endif; ?>
    <?php if (!empty($show_desc) && $ev['description']): ?><p style="margin-top:6px;color:var(--ink-2)"><?= e($ev['description']) ?></p><?php endif; ?>
    <?php if ($ev['capacity'] && !$past): ?><p class="small" style="font-weight:700;color:<?= $full ? 'var(--red)' : '#146c3a' ?>"><?= $full ? 'Fully booked' : max(0, $ev['capacity'] - $taken) . ' places left' ?></p><?php endif; ?>
  </div>
  <div class="ev-actions">
    <a class="btn btn-line btn-sm" href="ics.php?id=<?= (int) $ev['id'] ?>">Add to calendar</a>
    <?php if ($ev['rsvp'] && !$full && !$past): ?><button type="button" class="btn btn-red btn-sm" data-rsvp="<?= $fid ?>" aria-expanded="false" aria-controls="<?= $fid ?>"><?= e($ev['rsvp_label'] ?: 'RSVP') ?></button><?php endif; ?>
  </div>
  <?php if ($ev['rsvp'] && !$full && !$past): ?>
  <form id="<?= $fid ?>" class="ev-form" action="submit.php?type=rsvp" method="post" data-ajax>
    <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
    <label class="field">Name<input name="name" required maxlength="80" autocomplete="name"></label>
    <label class="field">Phone<input name="phone" type="tel" required maxlength="30" autocomplete="tel"></label>
    <label class="field" style="flex:0 1 110px">People<select name="guests"><?php for ($g = 1; $g <= 8; $g++): ?><option><?= $g ?></option><?php endfor; ?></select></label>
    <label class="hp" aria-hidden="true">Leave empty<input name="website" tabindex="-1" autocomplete="off"></label>
    <button class="btn btn-dark btn-sm" type="submit">Confirm</button>
    <p class="form-msg" role="status"></p>
  </form>
  <?php endif; ?>
</div>
