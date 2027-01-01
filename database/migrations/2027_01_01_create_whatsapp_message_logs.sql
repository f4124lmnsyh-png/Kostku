CREATE TABLE IF NOT EXISTS whatsapp_message_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 event_key VARCHAR(80) NOT NULL,
 recipient VARCHAR(25) NOT NULL,
 template_name VARCHAR(100) NOT NULL,
 status ENUM('sending','accepted','failed') NOT NULL DEFAULT 'sending',
 http_code SMALLINT UNSIGNED DEFAULT NULL,
 response_body TEXT DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_whatsapp_logs_created(created_at),
 INDEX idx_whatsapp_logs_status(status)
) ENGINE=InnoDB;
