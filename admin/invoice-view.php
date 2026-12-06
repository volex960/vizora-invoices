<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/helpers.php';
require __DIR__ . '/../inc/auth.php';
require __DIR__ . '/../inc/layout.php';
require __DIR__ . '/../inc/invoice_doc.php';
date_default_timezone_set(vz_config()['timezone']);
auth_require();

$id = (int)($_GET['id'] ?? 0);
$inv = load_invoice('i.id = ?', [$id]);
if (!$inv) {
    flash('الفاتورة غير موجودة.', 'err');
    redirect('invoices.php');
}
$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
      . rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/x.php')), '/');
$publicUrl = $base . '/invoice.php?token=' . urlencode($inv['token']);

page_header('فاتورة ' . $inv['invoice_no'], true);
?>
<div class="toolbar no-print" style="max-width:940px; margin:0 auto 14px; display:flex; gap:8px; justify-content:space-between; flex-wrap:wrap">
  <div style="display:flex; gap:8px; flex-wrap:wrap">
    <a class="btn btn--ghost btn--sm" href="invoices.php">كل الفواتير</a>
    <a class="btn btn--ghost btn--sm" href="invoice-edit.php?id=<?= (int)$inv['id'] ?>">تعديل</a>
    <a class="btn btn--ghost btn--sm" href="<?= e($publicUrl) ?>" target="_blank">رابط العميل ↗</a>
  </div>
  <button class="btn btn--primary btn--sm" onclick="window.print()">طباعة / حفظ PDF</button>
</div>
<?php render_invoice($inv, $inv['items']); ?>
<?php page_footer(true); ?>
