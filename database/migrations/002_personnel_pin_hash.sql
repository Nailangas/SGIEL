-- MySQL 8+: preserve every legacy value; allow native password hashes for new records.
-- Requires a verified private backup. Rerunning preserves values.
ALTER TABLE personal_voluntario MODIFY COLUMN pin_fichaje VARCHAR(255) NOT NULL;
