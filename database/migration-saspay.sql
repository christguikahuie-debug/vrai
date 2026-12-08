-- Run once on installations where paiements_inscription already exists.
ALTER TABLE paiements_inscription
  ADD COLUMN provider_session_id VARCHAR(80) NULL UNIQUE AFTER transaction_id,
  ADD COLUMN provider_checkout_url VARCHAR(500) NULL AFTER provider_session_id,
  ADD COLUMN provider_transaction_id VARCHAR(80) NULL AFTER provider_checkout_url;
