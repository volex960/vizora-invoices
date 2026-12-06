/* VIZORA Invoices — تحرير بنود الفاتورة وحساب المجاميع لحظياً */
document.addEventListener('DOMContentLoaded', function () {
  var body = document.getElementById('items-body');
  if (!body) { return; }
  var vatRate = parseFloat(document.body.getAttribute('data-vat') || '14');
  var addBtn = document.getElementById('add-item');
  var counter = body.querySelectorAll('tr.item-row').length;

  function rowTpl(i) {
    return '<tr class="item-row">' +
      '<td><input type="text" name="items[' + i + '][description]" placeholder="وصف البند"></td>' +
      '<td><input type="number" step="0.01" min="0" name="items[' + i + '][qty]" value="1" class="qty"></td>' +
      '<td><input type="number" step="0.01" min="0" name="items[' + i + '][price]" value="0" class="price"></td>' +
      '<td class="row-total" style="direction:ltr; text-align:left">0.00</td>' +
      '<td><button type="button" class="btn btn--danger btn--sm remove-item">حذف</button></td>' +
      '</tr>';
  }

  function recalc() {
    var subtotal = 0;
    body.querySelectorAll('tr.item-row').forEach(function (row) {
      var q = parseFloat(row.querySelector('.qty').value) || 0;
      var p = parseFloat(row.querySelector('.price').value) || 0;
      var line = q * p;
      subtotal += line;
      row.querySelector('.row-total').textContent = line.toFixed(2);
    });
    var discEl = document.getElementById('discount');
    var discount = discEl ? (parseFloat(discEl.value) || 0) : 0;
    discount = Math.min(Math.max(discount, 0), subtotal);
    var taxable = subtotal - discount;
    var vat = taxable * vatRate / 100;
    var total = taxable + vat;
    var set = function (id, v) { var el = document.getElementById(id); if (el) { el.textContent = v.toFixed(2); } };
    set('sum-subtotal', subtotal);
    set('sum-vat', vat);
    set('sum-total', total);
  }

  if (addBtn) {
    addBtn.addEventListener('click', function () {
      body.insertAdjacentHTML('beforeend', rowTpl(counter++));
      recalc();
    });
  }
  body.addEventListener('input', recalc);
  body.addEventListener('click', function (ev) {
    if (ev.target.classList.contains('remove-item')) {
      if (body.querySelectorAll('tr.item-row').length > 1) {
        ev.target.closest('tr').remove();
        recalc();
      }
    }
  });
  var d = document.getElementById('discount');
  if (d) { d.addEventListener('input', recalc); }
  recalc();
});
