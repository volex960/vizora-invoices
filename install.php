<?php
declare(strict_types=1);
$checks = [
    ['إصدار PHP 8.0 أو أحدث', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION],
    ['امتداد PDO', extension_loaded('pdo'), extension_loaded('pdo') ? 'متوفر' : 'غير متوفر'],
    ['PDO SQLite', extension_loaded('pdo_sqlite'), extension_loaded('pdo_sqlite') ? 'متوفر' : 'غير متوفر (لوضع SQLite)'],
    ['PDO MySQL', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'متوفر' : 'غير متوفر (لوضع MySQL)'],
    ['مجلد db قابل للكتابة', is_writable(__DIR__ . '/db'), is_writable(__DIR__ . '/db') ? 'نعم' : 'لا'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تثبيت VIZORA Invoices</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<main class="wrap page" style="max-width:760px">
  <h1>تثبيت VIZORA Invoices</h1>
  <p class="muted">تحقق من المتطلبات، ثم افتح لوحة الإدارة — قاعدة SQLite تُنشأ تلقائياً في أول فتح، وتظهر شاشة إنشاء حساب الإدارة.</p>
  <div class="card">
    <table style="min-width:0"><tbody>
      <?php foreach ($checks as $c): ?>
        <tr>
          <td style="border:none"><?= htmlspecialchars($c[0]) ?></td>
          <td style="border:none; text-align:left">
            <span class="badge <?= $c[1] ? 'badge--done' : 'badge--cancelled' ?>"><?= $c[1] ? 'جاهز' : 'يحتاج ضبط' ?></span>
            <small class="muted"><?= htmlspecialchars($c[2]) ?></small>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card">
    <h2 style="font-size:18px">الخطوات التالية</h2>
    <ol class="muted" style="padding-inline-start:20px">
      <li>افتح <a href="admin/login.php">لوحة الإدارة</a> — في أول مرة تظهر شاشة <strong>إنشاء حساب الإدارة</strong>: اكتب اسم المستخدم وكلمة مرور من 8 أحرف على الأقل، وبعدها تدخل اللوحة مباشرة. لا يوجد مستخدم افتراضي ولا كلمة مرور جاهزة في الحزمة.</li>
      <li>عدّل بيانات الشركة والرقم الضريبي من الإعدادات.</li>
      <li>أضف العملاء ثم أنشئ أول فاتورة.</li>
      <li>لوضع MySQL: استورد <code>db/schema.mysql.sql</code> واضبط <code>inc/config.php</code>.</li>
      <li><strong>احذف هذا الملف</strong> بعد الانتهاء.</li>
    </ol>
  </div>
</main>
</body>
</html>
