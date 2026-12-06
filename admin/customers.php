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
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $tax = trim((string)($_POST['tax_no'] ?? ''));
        $addr = trim((string)($_POST['address'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if (mb_strlen($name) < 2) {
            flash('اسم العميل مطلوب.', 'err');
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE customers SET name=?, phone=?, email=?, tax_no=?, address=?, notes=? WHERE id=?')
                ->execute([$name, $phone, $email, $tax, $addr, $notes, $id]);
            flash('تم تحديث بيانات العميل.');
        } else {
            $pdo->prepare('INSERT INTO customers (name, phone, email, tax_no, address, notes, created_at) VALUES (?,?,?,?,?,?,?)')
                ->execute([$name, $phone, $email, $tax, $addr, $notes, date('Y-m-d H:i:s')]);
            flash('تمت إضافة العميل.');
        }
        redirect('customers.php');
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $used = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE customer_id = ?');
        $used->execute([$id]);
        if ((int)$used->fetchColumn() > 0) {
            flash('لا يمكن حذف عميل له فواتير.', 'err');
        } else {
            $pdo->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
            flash('تم حذف العميل.', 'warn');
        }
        redirect('customers.php');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$customers = $pdo->query("SELECT c.*,
    (SELECT COUNT(*) FROM invoices i WHERE i.customer_id = c.id) AS invoice_count,
    (SELECT COALESCE(SUM(total),0) FROM invoices i WHERE i.customer_id = c.id AND i.status = 'paid') AS paid_total
    FROM customers c ORDER BY c.name")->fetchAll();

page_header('العملاء', true);
?>
<?php flash_box(); ?>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); align-items:start">
  <div class="card">
    <div class="section-head" style="margin-top:0"><h2>قائمة العملاء</h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>العميل</th><th>الهاتف</th><th>الرقم الضريبي</th><th>فواتير</th><th>محصّل</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><strong><?= e($c['name']) ?></strong><?php if ($c['address']): ?><br><small class="muted"><?= e($c['address']) ?></small><?php endif; ?></td>
            <td dir="ltr" style="text-align:right"><?= e($c['phone']) ?></td>
            <td dir="ltr" style="text-align:right"><?= e($c['tax_no']) ?></td>
            <td><?= (int)$c['invoice_count'] ?></td>
            <td style="direction:ltr; text-align:right"><?= money((float)$c['paid_total']) ?></td>
            <td>
              <div class="row-actions">
                <a class="btn btn--ghost btn--sm" href="customers.php?edit=<?= (int)$c['id'] ?>">تعديل</a>
                <form method="post" action="customers.php" data-confirm="حذف العميل؟">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button class="btn btn--danger btn--sm" type="submit">حذف</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$customers): ?><tr><td colspan="6" class="muted" style="text-align:center; padding:24px">لا يوجد عملاء بعد.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2 style="font-size:18px"><?= $edit ? 'تعديل عميل' : 'إضافة عميل' ?></h2>
    <form method="post" action="customers.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
      <div class="field" style="margin-bottom:10px">
        <label for="name">اسم العميل / الشركة</label>
        <input type="text" id="name" name="name" required value="<?= e($edit['name'] ?? '') ?>">
      </div>
      <div class="form-grid" style="margin-bottom:10px">
        <div class="field">
          <label for="phone">الهاتف</label>
          <input type="text" id="phone" name="phone" dir="ltr" value="<?= e($edit['phone'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="tax_no">الرقم الضريبي</label>
          <input type="text" id="tax_no" name="tax_no" dir="ltr" value="<?= e($edit['tax_no'] ?? '') ?>">
        </div>
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="email">البريد الإلكتروني</label>
        <input type="text" id="email" name="email" dir="ltr" value="<?= e($edit['email'] ?? '') ?>">
      </div>
      <div class="field" style="margin-bottom:10px">
        <label for="address">العنوان</label>
        <input type="text" id="address" name="address" value="<?= e($edit['address'] ?? '') ?>">
      </div>
      <div class="field" style="margin-bottom:14px">
        <label for="notes">ملاحظات</label>
        <textarea id="notes" name="notes"><?= e($edit['notes'] ?? '') ?></textarea>
      </div>
      <div style="display:flex; gap:8px">
        <button class="btn btn--primary" type="submit"><?= $edit ? 'حفظ التعديل' : 'إضافة' ?></button>
        <?php if ($edit): ?><a class="btn btn--ghost" href="customers.php">إلغاء</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php page_footer(true); ?>
