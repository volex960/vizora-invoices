<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
date_default_timezone_set(vz_config()['timezone']);

// First-run setup: shown only while there is no admin account yet.
if (vz_users_count() > 0) {
    redirect(auth_user() ? 'index.php' : 'login.php');
}

$errors    = [];
$username  = '';
$display   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $display  = trim((string)($_POST['display_name'] ?? ''));
    $pass     = (string)($_POST['password'] ?? '');
    $pass2    = (string)($_POST['password_confirm'] ?? '');

    if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
        $errors[] = 'اسم المستخدم من 3 إلى 30 حرفاً: حروف إنجليزية أو أرقام أو . _ -';
    }
    if (mb_strlen($pass) < 8) {
        $errors[] = 'كلمة المرور 8 أحرف على الأقل.';
    }
    if ($pass !== $pass2) {
        $errors[] = 'كلمتا المرور غير متطابقتين.';
    }

    if (!$errors) {
        if (vz_create_first_user($username, $pass, $display !== '' ? $display : $username)) {
            auth_attempt($username, $pass);
            redirect('index.php');
        }
        $errors[] = 'تعذر إنشاء الحساب: يوجد حساب إدارة بالفعل.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إنشاء حساب الإدارة — VIZORA Invoices</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/app.css">
</head>
<body class="is-admin">
<main class="wrap page" style="max-width:480px; padding-top:6vh">
  <div class="card">
    <div style="text-align:center; margin-bottom:18px">
      <div class="brand__mark" style="margin:0 auto 10px">V</div>
      <h1 style="font-size:22px; margin-bottom:2px">إنشاء حساب الإدارة</h1>
      <p class="muted">هذه أول مرة تفتح فيها النظام. أنشئ حسابك الآن، وستدخل لوحة الإدارة مباشرة.</p>
    </div>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert--err"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="setup.php">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:12px">
        <label for="display_name">الاسم الظاهر</label>
        <input type="text" id="display_name" name="display_name" value="<?= e($display) ?>" placeholder="مدير الحسابات">
      </div>
      <div class="field" style="margin-bottom:12px">
        <label for="username">اسم المستخدم</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" required dir="ltr" autocomplete="username" pattern="[A-Za-z0-9._-]{3,30}">
      </div>
      <div class="field" style="margin-bottom:12px">
        <label for="password">كلمة المرور (8 أحرف على الأقل)</label>
        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
      </div>
      <div class="field" style="margin-bottom:16px">
        <label for="password_confirm">تأكيد كلمة المرور</label>
        <input type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
      </div>
      <button class="btn btn--primary btn--block" type="submit">إنشاء الحساب والدخول</button>
    </form>
    <p class="muted" style="margin-top:14px; text-align:center">هذه الشاشة تظهر مرة واحدة فقط، ثم تختفي نهائياً.</p>
  </div>
</main>
</body>
</html>
