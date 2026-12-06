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

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$invoice = null;
$items = [];
if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM invoices WHERE id = ?');
    $st->execute([$id]);
    $invoice = $st->fetch() ?: null;
    if ($invoice) {
        $st = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id');
        $st->execute([$id]);
        $items = $st->fetchAll();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $customerId = (int)($_POST['customer_id'] ?? 0);
    $issue = (string)($_POST['issue_date'] ?? date('Y-m-d'));
    $due = (string)($_POST['due_date'] ?? date('Y-m-d', strtotime('+15 days')));
    $discount = (float)($_POST['discount'] ?? 0);
    $status = (string)($_POST['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'issued', 'paid', 'overdue'], true)) { $status = 'draft'; }
    $notes = trim((string)($_POST['notes'] ?? ''));

    $clean = [];
    foreach ((array)($_POST['items'] ?? []) as $row) {
        $desc = trim((string)($row['description'] ?? ''));
        $qty = (float)($row['qty'] ?? 0);
        $price = (float)($row['price'] ?? 0);
        if ($desc !== '' && $qty > 0) {
            $clean[] = ['description' => $desc, 'qty' => $qty, 'price' => $price, 'total' => round($qty * $price, 2)];
        }
    }

    $chk = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE id = ?');
    $chk->execute([$customerId]);
    if (!$chk->fetchColumn()) {
        flash('اختر عميلاً صحيحاً.', 'err');
    } elseif (!$clean) {
        flash('أضف بنداً واحداً على الأقل بوصف وكمية.', 'err');
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $issue) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
        flash('تواريخ الفاتورة غير صحيحة.', 'err');
    } else {
        $totals = invoice_totals($clean, $discount);
        try {
            $pdo->beginTransaction();
            if ($invoice) {
                $upd = $pdo->prepare('UPDATE invoices SET customer_id=?, issue_date=?, due_date=?, subtotal=?, discount=?, vat=?, total=?, status=?, notes=? WHERE id=?');
                $upd->execute([$customerId, $issue, $due, $totals['subtotal'], $totals['discount'], $totals['vat'], $totals['total'], $status, $notes, $invoice['id']]);
                $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = ?')->execute([$invoice['id']]);
                $newId = (int)$invoice['id'];
            } else {
                $no = next_invoice_no();
                $token = bin2hex(random_bytes(16));
                $ins = $pdo->prepare('INSERT INTO invoices (invoice_no, customer_id, issue_date, due_date, subtotal, discount, vat, total, status, notes, token, created_at)
                                      VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                $ins->execute([$no, $customerId, $issue, $due, $totals['subtotal'], $totals['discount'], $totals['vat'], $totals['total'], $status, $notes, $token, date('Y-m-d H:i:s')]);
                $newId = (int)$pdo->lastInsertId();
            }
            $insItem = $pdo->prepare('INSERT INTO invoice_items (invoice_id, description, qty, price, total) VALUES (?,?,?,?,?)');
            foreach ($clean as $it) {
                $insItem->execute([$newId, $it['description'], $it['qty'], $it['price'], $it['total']]);
            }
            $pdo->commit();
            flash($invoice ? 'تم تحديث الفاتورة.' : 'تم إنشاء الفاتورة.');
            redirect('invoice-view.php?id=' . $newId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('تعذّر حفظ الفاتورة، حاول مرة أخرى.', 'err');
        }
    }
}

$customers = $pdo->query('SELECT * FROM customers ORDER BY name')->fetchAll();
if (!$items) {
    $items = [['description' => '', 'qty' => 1, 'price' => 0]];
}
$cur = $invoice ?: [
    'customer_id' => $customers[0]['id'] ?? 0,
    'issue_date' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+15 days')),
    'discount' => 0,
    'status' => 'issued',
    'notes' => '',
];
$totals = invoice_totals($items, (float)$cur['discount']);

page_header($invoice ? 'تعديل فاتورة' : 'فاتورة جديدة', true);
?>
<?php flash_box(); ?>
<form method="post" action="invoice-edit.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $invoice ? (int)$invoice['id'] : 0 ?>">

  <div class="card">
    <div class="toolbar">
      <h1 style="font-size:22px; margin:0"><?= $invoice ? 'تعديل الفاتورة ' . e($invoice['invoice_no']) : 'فاتورة جديدة' ?></h1>
      <div style="display:flex; gap:8px">
        <button class="btn btn--primary" type="submit">حفظ</button>
        <a class="btn btn--ghost" href="invoices.php">رجوع</a>
      </div>
    </div>

    <?php if (!$customers): ?>
      <div class="alert alert--warn">لا يوجد عملاء بعد. <a href="customers.php">أضف عميلاً أولاً</a>.</div>
    <?php endif; ?>

    <div class="form-grid">
      <div class="field">
        <label for="customer_id">العميل</label>
        <select id="customer_id" name="customer_id" required>
          <?php foreach ($customers as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)$cur['customer_id'] === (int)$c['id'] ? 'selected' : '' ?>>
              <?= e($c['name']) ?><?= $c['tax_no'] ? ' — ' . e($c['tax_no']) : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="issue_date">تاريخ الإصدار</label>
        <input type="date" id="issue_date" name="issue_date" value="<?= e($cur['issue_date']) ?>" required>
      </div>
      <div class="field">
        <label for="due_date">تاريخ الاستحقاق</label>
        <input type="date" id="due_date" name="due_date" value="<?= e($cur['due_date']) ?>" required>
      </div>
      <div class="field">
        <label for="status">الحالة</label>
        <select id="status" name="status">
          <?php foreach (['draft','issued','paid','overdue'] as $s): ?>
            <option value="<?= $s ?>" <?= $cur['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="section-head" style="margin-top:0">
      <h2 style="font-size:18px">بنود الفاتورة</h2>
      <button class="btn btn--ghost btn--sm" type="button" id="add-item">+ إضافة بند</button>
    </div>
    <div class="table-wrap">
      <table class="items-editor">
        <thead><tr><th>الوصف</th><th style="width:110px">الكمية</th><th style="width:140px">السعر</th><th style="width:130px">الإجمالي</th><th style="width:80px"></th></tr></thead>
        <tbody id="items-body">
        <?php foreach ($items as $i => $it): ?>
          <tr class="item-row">
            <td><input type="text" name="items[<?= $i ?>][description]" value="<?= e($it['description']) ?>" placeholder="وصف البند"></td>
            <td><input type="number" step="0.01" min="0" name="items[<?= $i ?>][qty]" value="<?= e($it['qty']) ?>" class="qty"></td>
            <td><input type="number" step="0.01" min="0" name="items[<?= $i ?>][price]" value="<?= e($it['price']) ?>" class="price"></td>
            <td class="row-total" style="direction:ltr; text-align:left"><?= number_format((float)$it['qty'] * (float)$it['price'], 2, '.', '') ?></td>
            <td><button type="button" class="btn btn--danger btn--sm remove-item">حذف</button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="totals" style="margin-top:16px">
      <div>
        <div class="field">
          <label for="notes">ملاحظات على الفاتورة</label>
          <textarea id="notes" name="notes" placeholder="مثال: أمر توريد رقم ٤٥٢، الدفع بتحويل بنكي."><?= e($cur['notes']) ?></textarea>
        </div>
        <div class="field" style="margin-top:10px; max-width:220px">
          <label for="discount">الخصم (<?= e(setting('currency')) ?>)</label>
          <input type="number" step="0.01" min="0" id="discount" name="discount" value="<?= e($cur['discount']) ?>">
        </div>
      </div>
      <div class="tot-list">
        <div class="row"><span>الإجمالي قبل الضريبة</span><span id="sum-subtotal"><?= number_format($totals['subtotal'], 2, '.', '') ?></span></div>
        <div class="row"><span>ضريبة القيمة المضافة (<?= e(setting('vat_rate')) ?>%)</span><span id="sum-vat"><?= number_format($totals['vat'], 2, '.', '') ?></span></div>
        <div class="row row--grand"><span>الإجمالي</span><span id="sum-total"><?= number_format($totals['total'], 2, '.', '') ?></span></div>
      </div>
    </div>
  </div>
</form>
<?php page_footer(true); ?>
