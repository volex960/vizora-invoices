<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/layout.php';
date_default_timezone_set(vz_config()['timezone']);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $no    = trim((string)($_POST['invoice_no'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $st = db()->prepare('SELECT i.token FROM invoices i JOIN customers c ON c.id = i.customer_id
                         WHERE i.invoice_no = ? AND (c.phone = ? OR c.phone = ?)');
    $st->execute([$no, $phone, ltrim($phone, '0')]);
    $token = $st->fetchColumn();
    if ($token) {
        redirect('invoice.php?token=' . urlencode((string)$token));
    }
    $error = 'لم نجد فاتورة بهذا الرقم مع هذا الهاتف. تأكد من البيانات أو تواصل معنا.';
}

page_header('استعلام عن فاتورة');
?>
<?php if (vz_users_count() === 0): ?>
<div class="card" style="border-inline-start:4px solid #c8892a">
  <h2 style="font-size:18px; margin-bottom:6px">أول تشغيل: أنشئ حساب الإدارة</h2>
  <p class="muted" style="margin-bottom:10px">لا يوجد حساب إدارة بعد. اضغط الزر لإنشاء حسابك (اسم مستخدم وكلمة مرور من 8 أحرف)، وبعدها تدخل لوحة الإدارة مباشرة.</p>
  <a class="btn btn--primary" href="admin/setup.php">إنشاء حساب الإدارة</a>
</div>
<?php endif; ?>
<section class="hero">
  <h1>استعلام عن فاتورة</h1>
  <p>أدخل رقم الفاتورة ورقم الهاتف المسجل لدينا لعرض الفاتورة وطباعتها أو حفظها PDF.</p>
</section>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); align-items:start">
  <div class="card">
    <h2 style="font-size:18px">بيانات الفاتورة</h2>
    <?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="index.php">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:12px">
        <label for="invoice_no">رقم الفاتورة</label>
        <input type="text" id="invoice_no" name="invoice_no" placeholder="INV-2026-0001" required dir="ltr">
      </div>
      <div class="field" style="margin-bottom:16px">
        <label for="phone">رقم الهاتف المسجل</label>
        <input type="tel" id="phone" name="phone" placeholder="01xxxxxxxxx" required dir="ltr">
      </div>
      <button class="btn btn--primary btn--block" type="submit">عرض الفاتورة</button>
    </form>
  </div>

  <div class="card">
    <h3>لماذا نظام فواتير؟</h3>
    <ul class="muted" style="padding-inline-start:18px; line-height:1.9">
      <li>فواتير ضريبية بالعربي مع الرقم الضريبي والسجل التجاري.</li>
      <li>حساب ضريبة القيمة المضافة والخصم تلقائياً.</li>
      <li>تفقيط المبلغ بالحروف العربية.</li>
      <li>طباعة على A4 أو حفظ PDF من المتصفح مباشرة.</li>
    </ul>
    <p class="muted">للدخول إلى لوحة الإدارة: <a href="admin/login.php">admin/login.php</a></p>
  </div>
</div>
<?php page_footer(); ?>
