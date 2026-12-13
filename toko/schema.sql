-- Skema toko. Impor sekali ke database kosong (phpMyAdmin > Impor).
SET NAMES utf8mb4;

CREATE TABLE settings (
  k VARCHAR(64) PRIMARY KEY,
  v MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(90) NOT NULL UNIQUE,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NULL,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  description TEXT NOT NULL,
  image VARCHAR(255) NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  sold_count INT NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  INDEX (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE variants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  type_label VARCHAR(40) NOT NULL DEFAULT '',
  duration_days INT NOT NULL DEFAULT 30,
  warranty_days INT NOT NULL DEFAULT 0,
  price INT NOT NULL,
  compare_price INT NULL,
  delivery_mode ENUM('auto','manual') NOT NULL DEFAULT 'auto',
  note_label VARCHAR(120) NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  INDEX (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Satu baris = satu unit yang dikirim ke pembeli.
CREATE TABLE stock_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  variant_id INT NOT NULL,
  content TEXT NOT NULL,
  status ENUM('available','reserved','sold','replaced','retired') NOT NULL DEFAULT 'available',
  order_id INT NULL,
  created_at DATETIME NOT NULL,
  INDEX (variant_id, status),
  INDEX (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(40) NOT NULL UNIQUE,
  pin_hash VARCHAR(255) NOT NULL,
  pin_fails INT NOT NULL DEFAULT 0,
  pin_locked_until DATETIME NULL,
  variant_id INT NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(120) NOT NULL,
  variant_name VARCHAR(120) NOT NULL,
  duration_days INT NOT NULL,
  warranty_days INT NOT NULL,
  delivery_mode ENUM('auto','manual') NOT NULL,
  unit_price INT NOT NULL,
  qty INT NOT NULL,
  fee INT NOT NULL DEFAULT 0,
  unique_code INT NOT NULL DEFAULT 0,
  total INT NOT NULL,
  whatsapp VARCHAR(20) NOT NULL,
  email VARCHAR(190) NULL,
  buyer_note VARCHAR(255) NULL,
  -- pending: menunggu bayar; paid: lunas, menunggu kiriman manual; review: perlu ditinjau admin
  status ENUM('pending','paid','delivered','expired','refunded','review') NOT NULL DEFAULT 'pending',
  payment_ref VARCHAR(190) NULL,
  payment_qr TEXT NULL,
  expires_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  delivered_at DATETIME NULL,
  refund_amount INT NULL,
  admin_note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  INDEX (status, expires_at),
  INDEX (whatsapp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL UNIQUE,
  product_id INT NOT NULL,
  product_name VARCHAR(120) NOT NULL,
  name_masked VARCHAR(20) NOT NULL,
  rating TINYINT NOT NULL,
  comment VARCHAR(500) NOT NULL DEFAULT '',
  is_approved TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  INDEX (product_id, is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  excerpt VARCHAR(300) NOT NULL DEFAULT '',
  body MEDIUMTEXT NOT NULL,
  is_published TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE faqs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Catatan percobaan untuk pembatasan (login admin, PIN, checkout).
CREATE TABLE throttle (
  k VARCHAR(190) NOT NULL,
  hit_at DATETIME NOT NULL,
  INDEX (k, hit_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
