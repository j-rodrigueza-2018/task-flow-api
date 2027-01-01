-- Fails without changing anything if two users have the same email with different case.
UPDATE users SET email = LOWER(TRIM(email)) WHERE email <> LOWER(TRIM(email));

-- With every email in lowercase, the existing UNIQUE constraint also rejects the ones that only differ in case.
ALTER TABLE users ADD CONSTRAINT chk_users_email_lowercase CHECK (email = LOWER(email));
