CREATE DATABASE IF NOT EXISTS kostku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kostku;

CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(160) NOT NULL UNIQUE,
 phone VARCHAR(25) NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('owner','tenant') NOT NULL DEFAULT 'tenant',
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 room_number VARCHAR(20) NOT NULL UNIQUE,
 floor_label VARCHAR(40) DEFAULT NULL,
 monthly_price DECIMAL(12,2) NOT NULL DEFAULT 0,
 description TEXT DEFAULT NULL,
 facilities TEXT DEFAULT NULL,
 status ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available',
 photo VARCHAR(255) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_rooms_status(status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rental_applications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 applicant_name VARCHAR(120) NOT NULL,
 email VARCHAR(160) NOT NULL,
 phone VARCHAR(25) NOT NULL,
 room_id BIGINT UNSIGNED DEFAULT NULL,
 planned_move_in DATE DEFAULT NULL,
 message TEXT DEFAULT NULL,
 status ENUM('new','contacted','approved','rejected') NOT NULL DEFAULT 'new',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_application_room FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE SET NULL,
 INDEX idx_application_status(status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rentals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenant_id BIGINT UNSIGNED NOT NULL,
 room_id BIGINT UNSIGNED NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE DEFAULT NULL,
 monthly_price DECIMAL(12,2) NOT NULL,
 status ENUM('active','ended') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_rental_tenant FOREIGN KEY(tenant_id) REFERENCES users(id),
 CONSTRAINT fk_rental_room FOREIGN KEY(room_id) REFERENCES rooms(id),
 INDEX idx_rental_status(status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 rental_id BIGINT UNSIGNED NOT NULL,
 billing_month DATE NOT NULL COMMENT 'Tanggal awal periode tagihan 6 bulan',
 billing_end DATE DEFAULT NULL COMMENT 'Tanggal akhir periode tagihan',
 amount DECIMAL(12,2) NOT NULL,
 payment_method ENUM('cash','bank_transfer') NOT NULL,
 payment_status ENUM('unpaid','pending','paid','rejected') NOT NULL DEFAULT 'unpaid',
 proof_image VARCHAR(255) DEFAULT NULL,
 paid_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_rental FOREIGN KEY(rental_id) REFERENCES rentals(id),
 UNIQUE KEY uq_rental_month(rental_id,billing_month),
 INDEX idx_payment_status(payment_status)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 message VARCHAR(500) NOT NULL,
 link VARCHAR(255) DEFAULT NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notification_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_notification_user_read(user_id,is_read,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
 setting_key VARCHAR(80) PRIMARY KEY,
 setting_value TEXT DEFAULT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings(setting_key,setting_value) VALUES
('boarding_house_name','KostKu'),
('boarding_house_type','Kost khusus putri'),
('address','Alamat kost dapat ditambahkan oleh pemilik'),
('contact_phone',''),
('description','Hunian nyaman, aman, dan tertata khusus putri.')
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
