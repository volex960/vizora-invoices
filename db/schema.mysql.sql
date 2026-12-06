-- VIZORA Invoices — مخطط قاعدة البيانات (MySQL 5.7+ / MariaDB)
CREATE DATABASE IF NOT EXISTS vizora_invoices CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vizora_invoices;

CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(64) NOT NULL PRIMARY KEY,
  svalue TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(160) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  tax_no VARCHAR(60) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  notes TEXT NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(40) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  vat DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('draft','issued','paid','overdue') NOT NULL DEFAULT 'draft',
  notes TEXT NOT NULL,
  token VARCHAR(64) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  INDEX idx_customer (customer_id),
  INDEX idx_status (status, issue_date),
  CONSTRAINT fk_inv_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  description VARCHAR(255) NOT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  INDEX idx_items_invoice (invoice_id),
  CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (skey, svalue) VALUES
 ('company_name','شركة VIZORA للتجارة'),('company_tax_no','123-456-789'),('company_cr_no','12345'),
 ('company_address','شارع الجيش، كفر الزيات، الغربية، مصر'),('company_phone','0100 000 0000'),
 ('company_email','billing@example.com'),('vat_rate','14'),('invoice_prefix','INV'),('currency','ج.م'),
 ('footer_note','شكراً لتعاملكم معنا. الدفع خلال ١٥ يوماً من تاريخ الفاتورة.');

INSERT IGNORE INTO customers (name,phone,email,tax_no,address,notes,created_at) VALUES
 ('مؤسسة النور للمقاولات','01001234567','noor@example.com','200-111-222','طنطا، الغربية','','2026-12-01 10:00:00'),
 ('مركز الشفاء الطبي','01112223334','shefa@example.com','200-333-444','المحلة الكبرى، الغربية','','2026-12-01 10:00:00');
