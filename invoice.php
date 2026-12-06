<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/invoice_doc.php';
date_default_timezone_set(vz_config()['timezone']);

$token = (string)($_GET['token'] ?? '');
$inv = $token !== '' ? load_invoice('i.token = ?', [$token]) : null;

if (!$inv) {
    http_response_code(404);
    page_header('الفاتورة غير موجودة');
    echo '<div class="card" style="max-width:560px;margin:0 auto"><h2>لم نجد هذه الفاتورة</h2>'
       . '<p class="muted">الرابط غير صحيح أو انتهت صلاحيته.</p>'
       . '<a class="btn btn--primary" href="index.php">العودة للاستعلام</a></div>';
    page_footer();
    exit;
}

page_header('فاتورة ' . $inv['invoice_no']);
?>
<div class="toolbar no-print" style="max-width:940px; margin:0 auto 14px; display:flex; gap:8px; justify-content:space-between; flex-wrap:wrap">
  <a class="btn btn--ghost btn--sm" href="index.php">استعلام آخر</a>
  <button class="btn btn--primary btn--sm" onclick="window.print()">طباعة / حفظ PDF</button>
</div>
<?php render_invoice($inv, $inv['items']); ?>
<?php page_footer(); ?>
