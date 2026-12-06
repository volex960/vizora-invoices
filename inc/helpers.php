<?php
declare(strict_types=1);

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT skey, svalue FROM settings') as $row) {
            $cache[$row['skey']] = $row['svalue'];
        }
    }
    return $cache[$key] ?? $default;
}

function setting_set(string $key, string $value): void
{
    $st = db()->prepare('UPDATE settings SET svalue = ? WHERE skey = ?');
    $st->execute([$value, $key]);
    if ($st->rowCount() === 0) {
        db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?)')->execute([$key, $value]);
    }
}

function money(float $v): string
{
    return number_format($v, 2, '.', ',') . ' ' . setting('currency', 'ج.م');
}

function ar_date(string $ymd): string
{
    $months = [1=>'يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
    $ts = strtotime($ymd);
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? 'x')) {
        http_response_code(419);
        exit('انتهت صلاحية الجلسة، أعد تحميل الصفحة.');
    }
}

function status_label(string $s): string
{
    return [
        'draft'   => 'مسودة',
        'issued'  => 'صادرة',
        'paid'    => 'مدفوعة',
        'overdue' => 'متأخرة',
    ][$s] ?? $s;
}

function next_invoice_no(): string
{
    $prefix = setting('invoice_prefix', 'INV') . '-' . date('Y') . '-';
    $st = db()->prepare('SELECT invoice_no FROM invoices WHERE invoice_no LIKE ? ORDER BY id DESC LIMIT 1');
    $st->execute([$prefix . '%']);
    $last = $st->fetchColumn();
    $n = $last ? ((int)substr((string)$last, strlen($prefix))) + 1 : 1;
    return $prefix . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

/** يقرأ كلمة عربية للعدد (تفقيط) */
function ar_words(int $n): string
{
    $ones = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة',
             'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر',
             'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    $tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    $hundreds = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

    if ($n === 0) {
        return 'صفر';
    }

    $groupWords = function (int $v) use ($ones, $tens, $hundreds): string {
        $parts = [];
        $h = intdiv($v, 100);
        $r = $v % 100;
        if ($h > 0) {
            $parts[] = $hundreds[$h];
        }
        if ($r > 0) {
            if ($r < 20) {
                $parts[] = $ones[$r];
            } else {
                $u = $r % 10;
                $t = intdiv($r, 10);
                $parts[] = ($u > 0 ? $ones[$u] . ' و' : '') . $tens[$t];
            }
        }
        return implode(' و', $parts);
    };

    $scales = [
        ['', '', ''],
        ['ألف', 'ألفان', 'آلاف'],
        ['مليون', 'مليونان', 'ملايين'],
        ['مليار', 'ملياران', 'مليارات'],
    ];

    $groups = [];
    $scale = 0;
    while ($n > 0 && $scale < count($scales)) {
        $v = $n % 1000;
        if ($v > 0) {
            if ($scale === 0) {
                $groups[] = $groupWords($v);
            } elseif ($v === 1) {
                $groups[] = $scales[$scale][0];
            } elseif ($v === 2) {
                $groups[] = $scales[$scale][1];
            } elseif ($v <= 10) {
                $groups[] = $groupWords($v) . ' ' . $scales[$scale][2];
            } else {
                $groups[] = $groupWords($v) . ' ' . $scales[$scale][0];
            }
        }
        $n = intdiv($n, 1000);
        $scale++;
    }
    return implode(' و', array_reverse($groups));
}

/** التفقيط: مبلغ بالحروف العربية */
function tafqeet(float $amount): string
{
    $pounds = (int)floor($amount + 0.00001);
    $piastres = (int)round(($amount - $pounds) * 100);
    $out = 'فقط ' . ar_words($pounds) . ' جنيهاً مصرياً';
    if ($piastres > 0) {
        $out .= ' و' . ar_words($piastres) . ' قرشاً';
    }
    return $out . ' لا غير';
}

/** يحسب مجاميع الفاتورة من بنودها */
function invoice_totals(array $items, float $discount): array
{
    $subtotal = 0.0;
    foreach ($items as $it) {
        $subtotal += (float)$it['qty'] * (float)$it['price'];
    }
    $discount = max(0, min($discount, $subtotal));
    $taxable = $subtotal - $discount;
    $rate = (float)setting('vat_rate', '14');
    $vat = round($taxable * $rate / 100, 2);
    return [
        'subtotal' => round($subtotal, 2),
        'discount' => round($discount, 2),
        'vat'      => $vat,
        'total'    => round($taxable + $vat, 2),
        'rate'     => $rate,
    ];
}
