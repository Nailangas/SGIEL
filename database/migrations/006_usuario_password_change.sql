-- Apply only after a validated backup and administrative privilege review.
ALTER TABLE usuario ADD COLUMN debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0;
