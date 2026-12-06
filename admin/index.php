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

$monthStart = date('Y-m-01');
$today = date('Y-m-d');

$monthTotal = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE issue_date >= '$monthStart' AND status <> 'draft'")->fetchColumn();
$paidTotal  = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status = 'paid' AND issue_date >= '$monthStart'")->fetchColumn();
$openTotal  = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status IN ('issued','overdue')")->fetchColumn();
$counts     = $pdo->query("SELECT status, COUNT(*) c FROM invoices GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$recent = $pdo->query("SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON c.id=i.customer_id
                       ORDER BY i.id DESC LIMIT 6")->fetchAll();
$overdue = $pdo->query("SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON c.id=i.customer_id
                        WHERE i.status = 'issued' AND i.due_date < '$today' ORDER BY i.due_date LIMIT 5")->fetchAll();

page_header('الرئيسية', true);
?>
<?php flash_box(); ?>
<div class="toolbar">
  <h1 style="font-size:24px; margin:0">أهلاً، <?= e(auth_user()['display_name'] ?: auth_user()['username']) ?></h1>
  <div style="display:flex; gap:8px; flex-wrap:wrap">
    <a class="btn btn--ghost btn--sm" href="../index.php" target="_blank">صفحة الاستعلام ↗</a>
    <a class="btn btn--primary btn--sm" href="invoice-edit.php">فاتورة جديدة</a>
  </div>
</div>

<div class="grid grid--stats" style="margin-bottom:20px">
  <div class="stat stat--primary">
    <div class="stat__label">فواتير هذا الشهر</div>
    <div class="stat__value" style="font-size:22px"><?= money($monthTotal) ?></div>
    <div class="stat__hint">بدون المسودات</div>
  </div>
  <div class="stat">
    <div class="stat__label">محصّل هذا الشهر</div>
    <div class="stat__value" style="font-size:22px"><?= money($paidTotal) ?></div>
    <div class="stat__hint">الفواتير المدفوعة</div>
  </div>
  <div class="stat">
    <div class="stat__label">مستحق غير محصّل</div>
    <div class="stat__value" style="font-size:22px"><?= money($openTotal) ?></div>
    <div class="stat__hint">صادرة + متأخرة</div>
  </div>
  <div class="stat">
    <div class="stat__label">عدد الفواتير</div>
    <div class="stat__value"><?= array_sum($counts) ?></div>
    <div class="stat__hint">مسودة: <?= (int)($counts['draft'] ?? 0) ?> · مدفوعة: <?= (int)($counts['paid'] ?? 0) ?></div>
  </div>
</div>

<div class="card">
  <div class="section-head" style="margin-top:0">
    <h2>أحدث الفواتير</h2>
    <a class="btn btn--ghost btn--sm" href="invoices.php">كل الفواتير</a>
  </div>
  <?php if (!$recent): ?>
    <div class="empty">لا توجد فواتير بعد. ابدأ بـ «فاتورة جديدة».</div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الفاتورة</th><th>العميل</th><th>التاريخ</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td dir="ltr" style="text-align:right"><strong><?= e($r['invoice_no']) ?></strong></td>
          <td><?= e($r['customer_name']) ?></td>
          <td><?= e(ar_date($r['issue_date'])) ?></td>
          <td style="direction:ltr; text-align:right"><?= money((float)$r['total']) ?></td>
          <td><span class="badge badge--<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span></td>
          <td><a class="btn btn--ghost btn--sm" href="invoice-view.php?id=<?= (int)$r['id'] ?>">عرض</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php if ($overdue): ?>
<div class="card">
  <div class="section-head" style="margin-top:0"><h2>فواتير متأخرة</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>الفاتورة</th><th>العميل</th><th>الاستحقاق</th><th>الإجمالي</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($overdue as $o): ?>
        <tr>
          <td dir="ltr" style="text-align:right"><?= e($o['invoice_no']) ?></td>
          <td><?= e($o['customer_name']) ?></td>
          <td><?= e(ar_date($o['due_date'])) ?></td>
          <td style="direction:ltr; text-align:right"><?= money((float)$o['total']) ?></td>
          <td><a class="btn btn--ghost btn--sm" href="invoices.php?status=issued">متابعة</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php page_footer(true); ?>
