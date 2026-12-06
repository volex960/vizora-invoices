<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/layout.php';
date_default_timezone_set(vz_config()['timezone']);
auth_require();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'general') {
        foreach (['company_name','company_tax_no','company_cr_no','company_address','company_phone','company_email','currency','invoice_prefix','footer_note'] as $k) {
            setting_set($k, trim((string)($_POST[$k] ?? '')));
        }
        setting_set('vat_rate', (string)max(0, min(100, (float)($_POST['vat_rate'] ?? 14))));
        flash('تم حفظ الإعدادات.');
        redirect('settings.php');
    }
    if ($action === 'password') {
        $u = auth_user();
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($current, $u['password_hash'])) {
            flash('كلمة المرور الحالية غير صحيحة.', 'err');
        } elseif (strlen($new) < 8) {
            flash('كلمة المرور الجديدة يجب أن تكون ٨ أحرف على الأقل.', 'err');
        } elseif ($new !== $confirm) {
            flash('كلمتا المرور غير متطابقتين.', 'err');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
            flash('تم تغيير كلمة المرور.');
        }
        redirect('settings.php');
    }
}

page_header('الإعدادات', true);
?>
<?php flash_box(); ?>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); align-items:start">
  <div class="card">
    <h2 style="font-size:18px">بيانات الشركة (تظهر في الفاتورة)</h2>
    <form method="post" action="settings.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="general">
      <div class="field" style="margin-bottom:10px">
        <label for="company_name">اسم الشركة</label>
        <input type="text" id="company_name" name="company_name" value="<?= e(setting('company_name')) ?>" required>
      </div>
      <div class="form-grid" style="margin-bottom:10px">
        <div class="field">
          <label for="company_tax_no">الرقم الضريبي</label>
          <input type="text" id="company_tax_no" name="company_tax_no" dir="ltr" value="<?= e(setting('company_tax_no')) ?>">
        </div>
        <div class="field">
          <label for="company_cr_no">السجل التجاري</label>
          <input type="text" id="company_cr_no" name="company_cr_no" dir="ltr" value="<?= e(setting('company_cr_no')) ?>">
        </div>
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="company_address">العنوان</label>
        <input type="text" id="company_address" name="company_address" value="<?= e(setting('company_address')) ?>">
      </div>
      <div class="form-grid" style="margin-bottom:10px">
        <div class="field">
          <label for="company_phone">الهاتف</label>
          <input type="text" id="company_phone" name="company_phone" dir="ltr" value="<?= e(setting('company_phone')) ?>">
        </div>
        <div class="field">
          <label for="company_email">البريد الإلكتروني</label>
          <input type="text" id="company_email" name="company_email" dir="ltr" value="<?= e(setting('company_email')) ?>">
        </div>
      </div>
      <div class="form-grid" style="margin-bottom:10px">
        <div class="field">
          <label for="vat_rate">نسبة ضريبة القيمة المضافة %</label>
          <input type="number" step="0.01" min="0" max="100" id="vat_rate" name="vat_rate" value="<?= e(setting('vat_rate', '14')) ?>">
        </div>
        <div class="field">
          <label for="invoice_prefix">بادئة رقم الفاتورة</label>
          <input type="text" id="invoice_prefix" name="invoice_prefix" dir="ltr" value="<?= e(setting('invoice_prefix', 'INV')) ?>">
        </div>
        <div class="field">
          <label for="currency">العملة</label>
          <input type="text" id="currency" name="currency" value="<?= e(setting('currency', 'ج.م')) ?>">
        </div>
      </div>
      <div class="field" style="margin-bottom:14px">
        <label for="footer_note">ملاحظة أسفل الفاتورة</label>
        <textarea id="footer_note" name="footer_note"><?= e(setting('footer_note')) ?></textarea>
      </div>
      <button class="btn btn--primary" type="submit">حفظ الإعدادات</button>
    </form>
  </div>

  <div class="card">
    <h2 style="font-size:18px">تغيير كلمة مرور المدير</h2>
    <p class="muted">غيّر كلمة المرور الافتراضية فور التثبيت.</p>
    <form method="post" action="settings.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <div class="field" style="margin-bottom:10px">
        <label for="current_password">كلمة المرور الحالية</label>
        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="new_password">كلمة المرور الجديدة</label>
        <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
      </div>
      <div class="field" style="margin-bottom:14px">
        <label for="confirm_password">تأكيد كلمة المرور</label>
        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
      </div>
      <button class="btn btn--primary" type="submit">تغيير كلمة المرور</button>
    </form>
  </div>
</div>
<?php page_footer(true); ?>
