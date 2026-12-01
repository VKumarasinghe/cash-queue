<?php
$active = $active ?? '';
$nav = [
  'dashboard'    => ['dashboard/index.php',    'speedometer2',   'Dashboard'],
  'transactions' => ['transactions/index.php', 'arrow-left-right','Transactions'],
  'categories'   => ['categories/index.php',   'tags',           'Categories'],
  'budgets'      => ['budgets/index.php',      'pie-chart',      'Budgets'],
  'savings'      => ['savings/index.php',      'piggy-bank',     'Savings Goals'],
  'reports'      => ['reports/index.php',      'bar-chart-line', 'Reports'],
  'reminders'    => ['reminders/index.php',    'bell',           'Bill Reminders'],
];
?>
<aside class="sidebar" id="sidebar">
  <a href="<?= url('dashboard/index.php') ?>" class="brand">
    <img src="<?= url('assets/images/logo.svg') ?>" alt="CQ" width="42" height="42">
    <span><strong>CASH QUEUE</strong><small><?= e(APP_TAGLINE) ?></small></span>
  </a>
  <nav class="nav flex-column">
    <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
      <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= url($href) ?>"><i class="bi bi-<?= $icon ?>"></i><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom">
    <a class="nav-link <?= $active === 'profile' ? 'active' : '' ?>" href="<?= url('profile.php') ?>"><i class="bi bi-person-gear"></i>Profile</a>
    <a class="nav-link" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-left"></i>Logout</a>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
