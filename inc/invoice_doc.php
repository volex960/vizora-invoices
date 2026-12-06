<?php
declare(strict_types=1);

/**
 * يرسم مستند الفاتورة (يُستخدم في العرض العام وفي لوحة الإدارة).
 * @param array $inv  صف الفاتورة مع customer_name و customer_* 
 * @param array $items بنود الفاتورة
 */
function render_invoice(array $inv, array $items): void
{
    $labels = ['draft' => 'مسودة', 'issued' => 'صادرة', 'paid' => 'مدفوعة', 'overdue' => 'متأخرة'];
    $rate = (float)setting('vat_rate', '14');
    ?>
<div class="invoice-paper">
  <div class="inv-head">
    <div class="inv-brand">
      <div class="inv-brand__mark">V</div>
      <div>
        <h2><?= e(setting('company_name')) ?></h2>
        <p><?= e(setting('company_address')) ?></p>
        <p dir="ltr" style="text-align:right"><?= e(setting('company_phone')) ?> · <?= e(setting('company_email')) ?></p>
      </div>
    </div>
    <div class="inv-title">
      <h1>فاتورة ضريبية</h1>
      <div class="num"><?= e($inv['invoice_no']) ?></div>
      <div style="margin-top:8px">
        <span class="stamp stamp--<?= e($inv['status']) ?>"><?= e($labels[$inv['status']] ?? $inv['status']) ?></span>
      </div>
    </div>
  </div>

  <div class="inv-parties">
    <div class="party">
      <h4>المورّد</h4>
      <p><strong><?= e(setting('company_name')) ?></strong></p>
      <p class="kv">الرقم الضريبي: <?= e(setting('company_tax_no')) ?></p>
      <p class="kv">السجل التجاري: <?= e(setting('company_cr_no')) ?></p>
      <p class="kv"><?= e(setting('company_address')) ?></p>
    </div>
    <div class="party">
      <h4>العميل</h4>
      <p><strong><?= e($inv['customer_name']) ?></strong></p>
      <?php if ($inv['customer_tax_no']): ?><p class="kv">الرقم الضريبي: <?= e($inv['customer_tax_no']) ?></p><?php endif; ?>
      <?php if ($inv['customer_address']): ?><p class="kv"><?= e($inv['customer_address']) ?></p><?php endif; ?>
      <?php if ($inv['customer_phone']): ?><p class="kv" dir="ltr" style="text-align:right"><?= e($inv['customer_phone']) ?></p><?php endif; ?>
    </div>
  </div>

  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); margin-bottom:18px">
    <div class="party"><h4>تاريخ الإصدار</h4><p><?= e(ar_date($inv['issue_date'])) ?></p></div>
    <div class="party"><h4>تاريخ الاستحقاق</h4><p><?= e(ar_date($inv['due_date'])) ?></p></div>
    <div class="party"><h4>نسبة الضريبة</h4><p><?= e(rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.')) ?>%</p></div>
  </div>

  <table class="items-table">
    <thead>
      <tr>
        <th style="width:44px">#</th>
        <th>الوصف</th>
        <th class="num" style="width:90px">الكمية</th>
        <th class="num" style="width:120px">السعر</th>
        <th class="num" style="width:130px">الإجمالي</th>
      </tr>
    </thead>
    <tbody>
      <?php $i = 1; foreach ($items as $it): ?>
        <tr>
          <td><?= $i++ ?></td>
          <td><?= e($it['description']) ?></td>
          <td class="num"><?= e(rtrim(rtrim(number_format((float)$it['qty'], 2, '.', ''), '0'), '.')) ?></td>
          <td class="num"><?= number_format((float)$it['price'], 2, '.', ',') ?></td>
          <td class="num"><?= number_format((float)$it['total'], 2, '.', ',') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="totals">
    <div>
      <div class="tafqeet">
        <span>المبلغ بالحروف</span>
        <?= e(tafqeet((float)$inv['total'])) ?>
      </div>
      <?php if (trim((string)$inv['notes']) !== ''): ?>
        <p class="muted" style="margin-top:12px"><strong>ملاحظات:</strong> <?= e($inv['notes']) ?></p>
      <?php endif; ?>
    </div>
    <div class="tot-list">
      <div class="row"><span>الإجمالي قبل الضريبة</span><span><?= number_format((float)$inv['subtotal'], 2, '.', ',') ?></span></div>
      <?php if ((float)$inv['discount'] > 0): ?>
        <div class="row"><span>الخصم</span><span>-<?= number_format((float)$inv['discount'], 2, '.', ',') ?></span></div>
      <?php endif; ?>
      <div class="row"><span>ضريبة القيمة المضافة (<?= e(rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.')) ?>%)</span><span><?= number_format((float)$inv['vat'], 2, '.', ',') ?></span></div>
      <div class="row row--grand"><span>الإجمالي المستحق</span><span><?= number_format((float)$inv['total'], 2, '.', ',') ?> <?= e(setting('currency', 'ج.م')) ?></span></div>
    </div>
  </div>

  <div class="sign">
    <div>توقيع المورّد</div>
    <div>توقيع العميل</div>
  </div>

  <div class="inv-foot"><?= e(setting('footer_note')) ?></div>
</div>
<?php
}

function load_invoice(string $where, array $args): ?array
{
    $st = db()->prepare("SELECT i.*, c.name AS customer_name, c.phone AS customer_phone,
                                c.email AS customer_email, c.tax_no AS customer_tax_no, c.address AS customer_address
                         FROM invoices i JOIN customers c ON c.id = i.customer_id
                         WHERE $where LIMIT 1");
    $st->execute($args);
    $inv = $st->fetch();
    if (!$inv) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id');
    $st->execute([$inv['id']]);
    $inv['items'] = $st->fetchAll();
    return $inv;
}
