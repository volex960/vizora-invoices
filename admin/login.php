<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
date_default_timezone_set(vz_config()['timezone']);

if (vz_users_count() === 0) {
    redirect('setup.php');
}
if (auth_user()) {
    redirect('index.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (auth_attempt(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''))) {
        redirect('index.php');
    }
    $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>دخول لوحة الإدارة — <?= e(setting('company_name')) ?></title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/app.css">
</head>
<body class="is-admin">
<main class="wrap page" style="max-width:440px; padding-top:8vh">
  <div class="card">
    <div style="text-align:center; margin-bottom:18px">
      <div class="brand__mark" style="margin:0 auto 10px">V</div>
      <h1 style="font-size:22px; margin-bottom:2px">لوحة إدارة الفواتير</h1>
      <p class="muted"><?= e(setting('company_name')) ?></p>
    </div>
    <?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="login.php">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:12px">
        <label for="username">اسم المستخدم</label>
        <input type="text" id="username" name="username" required autofocus autocomplete="username">
      </div>
      <div class="field" style="margin-bottom:16px">
        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
      </div>
      <button class="btn btn--primary btn--block" type="submit">دخول</button>
    </form>
    <p class="muted" style="margin-top:14px; text-align:center"><a href="../index.php">← العودة لصفحة الاستعلام</a></p>
  </div>
</main>
</body>
</html>
