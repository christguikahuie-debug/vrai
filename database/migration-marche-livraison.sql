ALTER TABLE commandes
  ADD COLUMN budget DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total,
  ADD COLUMN payment_method ENUM('wave','orange','mtn') NULL AFTER budget,
  ADD COLUMN payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending' AFTER payment_method,
  ADD COLUMN delivery_address VARCHAR(500) NOT NULL DEFAULT '' AFTER payment_status,
  ADD COLUMN shopping_list TEXT NULL AFTER delivery_address,
  ADD COLUMN latitude DECIMAL(10,7) NULL AFTER delivery_address,
  ADD COLUMN longitude DECIMAL(10,7) NULL AFTER latitude,
  ADD COLUMN courier_id BIGINT UNSIGNED NULL AFTER longitude,
  ADD CONSTRAINT fk_commandes_livreur FOREIGN KEY (courier_id) REFERENCES utilisateurs(id);

UPDATE commandes SET budget = total WHERE budget = 0;

CREATE TABLE IF NOT EXISTS suivi_commandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(40) NOT NULL,
  note VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_suivi_commande FOREIGN KEY (order_id) REFERENCES commandes(id) ON DELETE CASCADE,
  INDEX idx_suivi_commande_date (order_id, created_at)
) ENGINE=InnoDB;
