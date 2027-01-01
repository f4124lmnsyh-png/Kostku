CREATE TABLE IF NOT EXISTS tenant_account_activations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 application_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_activation_application (application_id),
 KEY idx_activation_expiry (expires_at),
 CONSTRAINT fk_activation_application FOREIGN KEY (application_id) REFERENCES rental_applications(id) ON DELETE CASCADE,
 CONSTRAINT fk_activation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
