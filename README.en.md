# VIZORA Invoices — Arabic invoicing and receipts

A complete Arabic-first (RTL) tax-invoicing system in plain PHP, no external libraries: itemised invoices with VAT and discounts, Arabic amount-in-words, A4 print or save-as-PDF, and a private public link for each customer.

![Invoice](docs/screens/invoice.png)

## Features

- Sequential invoice numbers (`INV-2026-0001`), issue and due dates, supplier tax number and commercial register, customer tax details.
- Automatic totals: line totals, discount, VAT at a configurable rate (14% default), grand total.
- Arabic amount-in-words (tafqeet) printed on the invoice.
- Print-ready A4 layout with signatures, or save as PDF from the browser.
- Per-invoice secret public link, plus a public lookup page (invoice number plus phone).
- Admin: dashboard with month, collected and outstanding figures, invoice list with filters, search and CSV export, mark as paid, customer management, company settings.
- Arabic RTL, mobile-first, Tajawal font.

## Requirements

PHP 8.0+, `pdo_sqlite` or `pdo_mysql`. No Composer, no Node.

## Install

```bash
php -S 127.0.0.1:8000 -t .
```

Open `install.php` to check requirements, then open `admin/login.php`. The SQLite database is created automatically and the app shows a **first-run setup screen**: choose a username and a password of 8+ characters, and you are signed in. No default user or password ships with the package, and the setup screen disappears once an account exists. Afterwards set your company details in Settings and delete `install.php`.

MySQL: import `db/schema.mysql.sql` and set `db_driver => 'mysql'` in `inc/config.php`.

## Security

Prepared statements, CSRF tokens, escaped output, bcrypt passwords, a 32-byte random public token per invoice, and `.htaccess` rules blocking `inc/`, `db/` and database files.

## License

Commercial single-site license, see [LICENSE](LICENSE).

## Screenshots

| | |
|---|---|
| ![Editor](docs/screens/invoice-edit.png) | ![Dashboard](docs/screens/dashboard.png) |
| ![List](docs/screens/invoices-list.png) | ![Mobile](docs/screens/mobile.png) |
