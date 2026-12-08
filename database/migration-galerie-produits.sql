ALTER TABLE produits ADD COLUMN image_url2 VARCHAR(1000) NULL AFTER image_url;
UPDATE produits SET discount = 10 WHERE discount <= 0;
