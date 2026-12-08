CREATE DATABASE IF NOT EXISTS oshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE oshop;

CREATE TABLE IF NOT EXISTS utilisateurs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  contact VARCHAR(190) NOT NULL UNIQUE,
  email VARCHAR(190) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','seller','courier') NOT NULL DEFAULT 'customer',
  activation_status ENUM('active','pending_payment') NOT NULL DEFAULT 'active',
  address VARCHAR(500) NULL,
  delivery_method VARCHAR(100) NULL,
  license_file VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_password_reset_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS paiements_inscription (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  transaction_id VARCHAR(80) NOT NULL UNIQUE,
  provider_session_id VARCHAR(80) NULL UNIQUE,
  provider_checkout_url VARCHAR(500) NULL,
  provider_transaction_id VARCHAR(80) NULL,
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

CREATE TABLE IF NOT EXISTS produits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  discount DECIMAL(5,2) NOT NULL DEFAULT 0,
  address VARCHAR(500) NULL,
  category VARCHAR(80) NOT NULL DEFAULT 'Découverte',
  image_url VARCHAR(1000) NOT NULL,
  image_url2 VARCHAR(1000) NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_produits_vendeur FOREIGN KEY (seller_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  INDEX idx_produits_statut_creation (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  budget DECIMAL(12,2) NOT NULL,
  payment_method ENUM('wave','orange','mtn') NOT NULL,
  payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  delivery_address VARCHAR(500) NOT NULL,
  shopping_list TEXT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  courier_id BIGINT UNSIGNED NULL,
  status ENUM('pending','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_commandes_client FOREIGN KEY (customer_id) REFERENCES utilisateurs(id),
  CONSTRAINT fk_commandes_livreur FOREIGN KEY (courier_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suivi_commandes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(40) NOT NULL,
  note VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_suivi_commande FOREIGN KEY (order_id) REFERENCES commandes(id) ON DELETE CASCADE,
  INDEX idx_suivi_commande_date (order_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lignes_commande (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_lignes_commande FOREIGN KEY (order_id) REFERENCES commandes(id) ON DELETE CASCADE,
  CONSTRAINT fk_lignes_produit FOREIGN KEY (product_id) REFERENCES produits(id)
) ENGINE=InnoDB;
