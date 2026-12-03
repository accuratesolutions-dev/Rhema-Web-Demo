<?php
require __DIR__ . '/_layout.php';
$me = require_admin();
$funds = lines('funds') ?: ['Offering'];

if (is_post()) {
    check_csrf();
    if (post('do') === 'delete') {
        $g = row("SELECT * FROM gifts WHERE id = ? AND method != 'paystack'", [(int) post('id')]);
        if ($g) { q('DELETE FROM gifts WHERE id = ?', [$g['id']]); flash('Record deleted.'); }
        else flash('Online payments cannot be deleted here; they are your record of what Paystack received.', 'err');
        redirect('giving.php');
    }
    $amount = (float) str_replace(',', '', post('amount'));
    if ($amount <= 0) { flash('Enter an amount.', 'err'); redirect('giving.php'); }
    insert('gifts', [
        'reference' => 'MAN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
        'name' => mb_substr(post('name'), 0, 80), 'amount_kobo' => (int) round($amount * 100),
        'fund' => in_array(post('fund'), $funds, true) ? post('fund') : $funds[0],
        'method' => in_array(post('method'), ['transfer', 'cash', 'pos'], true) ? post('method') : 'transfer',
        'status' => 'success', 'note' => mb_substr(post('note'), 0, 200),
        'given_on' => preg_match('/^\d{4}-\d{2}-\d{2}$/', post('given_on')) ? post('given_on') : date('Y-m-d'),
    ]);
    flash('Gift recorded.');
    redirect('giving.php');
}

$month = preg_match('/^\d{4}-\d{2}$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
$from = "$month-01";
$to = date('Y-m-t', strtotime($from));
$byFund = rows("SELECT fund, SUM(amount_kobo) AS total, COUNT(*) AS n FROM gifts WHERE status = 'success' AND given_on BETWEEN ? AND ? GROUP BY fund ORDER BY total DESC", [$from, $to]);
$total = array_sum(array_column($byFund, 'total'));
$online = (int) val("SELECT COALESCE(SUM(amount_kobo),0) FROM gifts WHERE status = 'success' AND method = 'paystack' AND given_on BETWEEN ? AND ?", [$from, $to]);
$list = rows('SELECT * FROM gifts WHERE given_on BETWEEN ? AND ? ORDER BY given_on DESC, id DESC', [$from, $to]);
$year = (int) val("SELECT COALESCE(SUM(amount_kobo),0) FROM gifts WHERE status = 'success' AND given_on >= ?", [date('Y') . '-01-01']);
$keys = setting('paystack_public') && setting('paystack_secret');
$methods = ['paystack' => 'Online', 'transfer' => 'Bank transfer', 'cash' => 'Cash', 'pos' => 'POS'];

admin_head('Giving', 'giving', $me);
?>
<?php if (!$keys): ?><div class="note">Online card giving is off until you add your Paystack keys in <a href="settings.php?tab=giving">Site settings › Giving</a>. Until then the website shows your bank transfer details.</div><?php endif; ?>
<div class="stats">
  <div class="stat"><p>Total, <?= date('F Y', strtotime($from)) ?></p><b><?= naira((int) $total) ?></b><small class="muted"><?= count(array_filter($list, fn($g) => $g['status'] === 'success')) ?> gifts</small></div>
  <div class="stat"><p>Of which online</p><b><?= naira($online) ?></b><small class="muted">Through Paystack</small></div>
  <div class="stat"><p>This year so far</p><b><?= naira($year, true) ?></b><small class="muted">All recorded giving</small></div>
</div>
<div class="cols">
  <div class="panel c2">
    <div class="panel-head">
      <form method="get" class="filters" style="margin:0"><?= f_text('Month', 'month', $month, 'type="month"') ?><button class="btn sm" type="submit">Show</button></form>
      <a class="btn sm" href="export.php?type=gifts&month=<?= e($month) ?>">Download CSV</a>
    </div>
    <?php if ($byFund): $max = max(array_column($byFund, 'total')); ?>
      <div style="margin-bottom:16px"><?php foreach ($byFund as $i => $f): ?>
        <div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;font-size:14px"><span style="font-weight:600"><?= e($f['fund']) ?> <span class="muted">(<?= (int) $f['n'] ?>)</span></span><b><?= naira((int) $f['total']) ?></b></div>
        <div class="bar"><i style="width:<?= round($f['total'] / $max * 100) ?>%;background:<?= ['#B5161B', '#141414', '#8F8DD8', '#E5B800', '#1a7f45'][$i % 5] ?>"></i></div></div>
      <?php endforeach; ?></div>
    <?php endif; ?>
    <?php if ($list): ?><div class="scroll"><table class="table">
      <tr><th>Date</th><th>Name</th><th>Fund</th><th>How</th><th class="num">Amount</th><th>Status</th><th></th></tr>
      <?php foreach ($list as $g): ?>
        <tr><td style="white-space:nowrap"><?= fdate($g['given_on'], 'j M') ?></td><td><?= e($g['name'] ?: 'Anonymous') ?><?= $g['email'] ? '<br><span class="muted small">' . e($g['email']) . '</span>' : '' ?></td>
        <td><?= e($g['fund']) ?></td><td><?= e($methods[$g['method']] ?? $g['method']) ?></td><td class="num"><b><?= naira((int) $g['amount_kobo']) ?></b></td><td><?= status_pill($g['status']) ?></td>
        <td><?php if ($g['method'] !== 'paystack'): ?><form method="post" class="inline" data-confirm="Delete this record?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int) $g['id'] ?>"><button class="btn sm danger">Delete</button></form><?php else: ?><span class="muted small"><?= e($g['reference']) ?></span><?php endif; ?></td></tr>
      <?php endforeach; ?>
    </table></div><?php else: ?><p class="empty">No giving recorded for this month.</p><?php endif; ?>
  </div>
  <form class="panel c1 form" method="post">
    <?= csrf_field() ?>
    <h2>Record a transfer or cash gift</h2>
    <p class="muted small" style="margin-top:-8px">Online gifts are recorded automatically.</p>
    <?= f_text('Name (optional)', 'name', '', 'maxlength="80"') ?>
    <div class="row"><?= f_text('Amount (₦)', 'amount', '', 'inputmode="decimal" required') ?><?= f_text('Date', 'given_on', date('Y-m-d'), 'type="date"') ?></div>
    <div class="row"><?= f_select('Fund', 'fund', $funds) ?><?= f_select('How', 'method', ['transfer' => 'Bank transfer', 'cash' => 'Cash', 'pos' => 'POS']) ?></div>
    <?= f_text('Note (optional)', 'note', '', 'maxlength="200"') ?>
    <button class="btn primary" type="submit">Save gift</button>
  </form>
</div>
<?php admin_foot();
