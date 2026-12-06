<?php
declare(strict_types=1);

function page_header(string $title, bool $admin = false): void
{
    $company = setting('company_name', 'VIZORA');
    ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — <?= e($company) ?></title>
<meta name="theme-color" content="#4338ca">
<link rel="icon" href="<?= $admin ? '../assets/favicon.svg' : 'assets/favicon.svg' ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $admin ? '../assets/app.css' : 'assets/app.css' ?>">
</head>
<body class="<?= $admin ? 'is-admin' : '' ?>" data-vat="<?= e(setting('vat_rate', '14')) ?>">
<?php if ($admin): ?>
<header class="admin-top">
  <div class="wrap admin-top__inner">
    <a class="brand" href="index.php">
      <span class="brand__mark">V</span>
      <span class="brand__text"><?= e($company) ?><small>الفواتير والحسابات</small></span>
    </a>
    <nav class="admin-nav">
      <a href="index.php">الرئيسية</a>
      <a href="invoices.php">الفواتير</a>
      <a href="customers.php">العملاء</a>
      <a href="settings.php">الإعدادات</a>
      <a class="admin-nav__out" href="logout.php">خروج</a>
    </nav>
  </div>
</header>
<?php else: ?>
<header class="site-head">
  <div class="wrap site-head__inner">
    <a class="brand" href="index.php">
      <span class="brand__mark">V</span>
      <span class="brand__text"><?= e($company) ?><small>الفواتير والحسابات</small></span>
    </a>
    <div class="site-head__actions">
      <a class="btn btn--ghost btn--sm" href="admin/login.php">دخول الإدارة</a>
    </div>
  </div>
</header>
<?php endif; ?>
<main class="wrap page">
<?php
}

function page_footer(bool $admin = false): void
{
    ?>
</main>
<footer class="site-foot">
  <div class="wrap">
    <p><strong><?= e(setting('company_name')) ?></strong> — <?= e(setting('company_address')) ?></p>
    <p class="muted">تم البناء بواسطة VIZORA · نظام فواتير عربي</p>
  </div>
</footer>
<script src="<?= $admin ? '../assets/app.js' : 'assets/app.js' ?>"></script>
</body>
</html>
<?php
}

function flash_box(): void
{
    $f = flash();
    if ($f) {
        echo '<div class="alert alert--' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}
