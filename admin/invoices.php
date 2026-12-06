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
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['delete'] ?? '') === '1') {
        $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM invoices WHERE id = ?')->execute([$id]);
        flash('تم حذف الفاتورة.', 'warn');
    } elseif (($_POST['mark_paid'] ?? '') === '1') {
        $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
        flash('تم تسجيل الفاتورة كمدفوعة.');
    }
    redirect('invoices.php');
}

$status = (string)($_GET['status'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$where = [];
$args = [];
if (in_array($status, ['draft', 'issued', 'paid', 'overdue'], true)) {
    $where[] = 'i.status = ?';
    $args[] = $status;
}
if ($q !== '') {
    $where[] = '(i.invoice_no LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($args, $like, $like, $like);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

if (($_GET['export'] ?? '') === 'csv') {
    $stmt = $pdo->prepare("SELECT i.invoice_no, i.issue_date, i.due_date, c.name, c.phone, i.subtotal, i.discount, i.vat, i.total, i.status
                           FROM invoices i JOIN customers c ON c.id=i.customer_id $sqlWhere ORDER BY i.id DESC");
    $stmt->execute($args);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="invoices-' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['رقم الفاتورة', 'تاريخ الإصدار', 'الاستحقاق', 'العميل', 'الهاتف', 'قبل الضريبة', 'الخصم', 'الضريبة', 'الإجمالي', 'الحالة']);
    foreach ($stmt as $r) {
        fputcsv($out, [$r['invoice_no'], $r['issue_date'], $r['due_date'], $r['name'], $r['phone'],
                       $r['subtotal'], $r['discount'], $r['vat'], $r['total'], status_label($r['status'])]);
    }
    fclose($out);
    exit;
}

$stmt = $pdo->prepare("SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON c.id=i.customer_id
                       $sqlWhere ORDER BY i.id DESC LIMIT 200");
$stmt->execute($args);
$rows = $stmt->fetchAll();
$sum = array_sum(array_map(fn($r) => (float)$r['total'], $rows));

page_header('الفواتير', true);
?>
<?php flash_box(); ?>
<div class="toolbar">
  <h1 style="font-size:24px; margin:0">الفواتير <small class="muted" style="font-weight:600">(<?= count($rows) ?>)</small></h1>
  <div style="display:flex; gap:8px; flex-wrap:wrap">
    <a class="btn btn--ghost btn--sm" href="invoices.php?<?= e(http_build_query(array_filter(['status'=>$status,'q'=>$q,'export'=>'csv']))) ?>">تصدير CSV</a>
    <a class="btn btn--primary btn--sm" href="invoice-edit.php">فاتورة جديدة</a>
  </div>
</div>

<form class="filters card" method="get" action="invoices.php">
  <div class="field">
    <label for="f-status">الحالة</label>
    <select id="f-status" name="status">
      <option value="">الكل</option>
      <?php foreach (['draft','issued','paid','overdue'] as $s): ?>
        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field" style="flex:1; min-width:200px">
    <label for="f-q">بحث برقم الفاتورة أو اسم العميل أو الهاتف</label>
    <input type="text" id="f-q" name="q" value="<?= e($q) ?>" placeholder="INV-2026 أو اسم العميل">
  </div>
  <button class="btn btn--primary btn--sm" type="submit">تصفية</button>
  <a class="btn btn--ghost btn--sm" href="invoices.php">إلغاء</a>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>الفاتورة</th><th>العميل</th><th>الإصدار</th><th>الاستحقاق</th><th>الإجمالي</th><th>الحالة</th><th>إجراءات</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted" style="text-align:center; padding:26px">لا توجد فواتير مطابقة.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td dir="ltr" style="text-align:right"><strong><?= e($r['invoice_no']) ?></strong></td>
        <td><?= e($r['customer_name']) ?></td>
        <td><?= e($r['issue_date']) ?></td>
        <td><?= e($r['due_date']) ?></td>
        <td style="direction:ltr; text-align:right"><?= money((float)$r['total']) ?></td>
        <td><span class="badge badge--<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span></td>
        <td>
          <div class="row-actions">
            <a class="btn btn--ghost btn--sm" href="invoice-view.php?id=<?= (int)$r['id'] ?>">عرض</a>
            <a class="btn btn--ghost btn--sm" href="invoice-edit.php?id=<?= (int)$r['id'] ?>">تعديل</a>
            <?php if ($r['status'] !== 'paid'): ?>
              <form method="post" action="invoices.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn--ghost btn--sm" type="submit" name="mark_paid" value="1">مدفوعة</button>
              </form>
            <?php endif; ?>
            <form method="post" action="invoices.php" data-confirm="حذف الفاتورة نهائياً؟">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn--danger btn--sm" type="submit" name="delete" value="1">حذف</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($rows): ?>
    <tfoot><tr><th colspan="4" style="text-align:right">إجمالي المعروض</th><th style="direction:ltr; text-align:right"><?= money($sum) ?></th><th colspan="2"></th></tr></tfoot>
    <?php endif; ?>
  </table>
</div>
<?php page_footer(true); ?>
