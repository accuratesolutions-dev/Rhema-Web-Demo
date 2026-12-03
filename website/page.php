<?php
/** Policy pages: privacy and safeguarding. Text is edited in Admin > Settings. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$pages = ['privacy' => 'Privacy policy', 'safeguarding' => 'Safeguarding policy'];
$p = $_GET['p'] ?? '';
if (!isset($pages[$p])) redirect('index.php');

page_head($pages[$p]);
?>
<section class="page-hero"><div class="wrap"><h1 class="rise"><?= e($pages[$p]) ?></h1></div></section>
<section class="band">
  <div class="wrap prose">
    <?= nl2p(setting($p . '_text')) ?>
    <?php if ($m = setting('email')): ?><p>Questions? Email <a href="mailto:<?= e($m) ?>"><?= e($m) ?></a><?= setting('phone') ? ' or call ' . e(setting('phone')) : '' ?>.</p><?php endif; ?>
  </div>
</section>
<?php page_foot();
