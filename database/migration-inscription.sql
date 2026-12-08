-- À exécuter une seule fois sur une base O’Shop créée avec l’ancien database.sql.
USE oshop;

ALTER TABLE utilisateurs MODIFY email VARCHAR(190) NULL;
ALTER TABLE utilisateurs ADD COLUMN contact VARCHAR(190) NULL AFTER name;
UPDATE utilisateurs SET contact = COALESCE(email, CONCAT('ancien-', id)) WHERE contact IS NULL;
ALTER TABLE utilisateurs MODIFY contact VARCHAR(190) NOT NULL;
ALTER TABLE utilisateurs ADD UNIQUE KEY uq_utilisateurs_contact (contact);
ALTER TABLE utilisateurs ADD COLUMN address VARCHAR(500) NULL;
ALTER TABLE utilisateurs ADD COLUMN delivery_method VARCHAR(100) NULL;
ALTER TABLE utilisateurs ADD COLUMN license_file VARCHAR(500) NULL;

ALTER TABLE produits ADD COLUMN discount DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE produits ADD COLUMN address VARCHAR(500) NULL;
