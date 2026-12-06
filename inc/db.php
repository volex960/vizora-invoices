<?php
declare(strict_types=1);

function vz_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = vz_config();
    if ($cfg['db_driver'] === 'mysql') {
        $m = $cfg['mysql'];
        $pdo = new PDO(
            "mysql:host={$m['host']};port={$m['port']};dbname={$m['name']};charset={$m['charset']}",
            $m['user'], $m['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        return $pdo;
    }

    $path = $cfg['db_path'];
    $fresh = !is_file($path);
    if ($fresh && !is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($fresh || !vz_table_exists($pdo, 'invoices')) {
        vz_install_sqlite($pdo);
    }
    return $pdo;
}

function vz_table_exists(PDO $pdo, string $table): bool
{
    try {
        $pdo->query('SELECT 1 FROM ' . $table . ' LIMIT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function vz_install_sqlite(PDO $pdo): void
{
    $pdo->exec(file_get_contents(__DIR__ . '/../db/schema.sqlite.sql'));

    $defaults = [
        'company_name'    => 'شركة VIZORA للتجارة',
        'company_tax_no'  => '123-456-789',
        'company_cr_no'   => '12345',
        'company_address' => 'شارع الجيش، كفر الزيات، الغربية، مصر',
        'company_phone'   => '0100 000 0000',
        'company_email'   => 'billing@example.com',
        'vat_rate'        => '14',
        'invoice_prefix'  => 'INV',
        'currency'        => 'ج.م',
        'footer_note'     => 'شكراً لتعاملكم معنا. الدفع خلال ١٥ يوماً من تاريخ الفاتورة.',
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings (skey, svalue) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $st->execute([$k, $v]);
    }

    $st = $pdo->prepare('INSERT INTO customers (name, phone, email, tax_no, address, created_at) VALUES (?,?,?,?,?,?)');
    $now = date('Y-m-d H:i:s');
    $st->execute(['مؤسسة النور للمقاولات', '01001234567', 'noor@example.com', '200-111-222', 'طنطا، الغربية', $now]);
    $st->execute(['مركز الشفاء الطبي', '01112223334', 'shefa@example.com', '200-333-444', 'المحلة الكبرى، الغربية', $now]);

    $pdo->prepare('INSERT INTO users (username, password_hash, display_name, created_at) VALUES (?,?,?,?)')
        ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'مدير الحسابات', $now]);
}
