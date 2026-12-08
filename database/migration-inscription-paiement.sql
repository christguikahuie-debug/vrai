ALTER TABLE utilisateurs
  ADD COLUMN activation_status ENUM('active','pending_payment') NOT NULL DEFAULT 'active' AFTER role;

CREATE TABLE IF NOT EXISTS paiements_inscription (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  transaction_id VARCHAR(80) NOT NULL UNIQUE,
  amount INT UNSIGNED NOT NULL DEFAULT 1000,
  payment_method VARCHAR(30) NULL,
  signature VARCHAR(255) NULL,
  trans_date VARCHAR(32) NOT NULL,
  payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  product_payload JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at TIMESTAMP NULL,
  CONSTRAINT fk_paiement_inscription_user FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_paiement_inscription_status (payment_status, created_at)
) ENGINE=InnoDB;
