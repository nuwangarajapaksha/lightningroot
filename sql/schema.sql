-- LightningRoot database schema (PostgreSQL)
CREATE TABLE IF NOT EXISTS users (
    id            SERIAL PRIMARY KEY,
    name          VARCHAR(161) NOT NULL,
    first_name    VARCHAR(80),
    last_name     VARCHAR(80),
    mobile_number VARCHAR(20),
    email         VARCHAR(180) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20) NOT NULL DEFAULT 'user', -- 'user' | 'admin'
    status        VARCHAR(20) NOT NULL DEFAULT 'active', -- 'active' | 'inactive'
    must_change_password BOOLEAN NOT NULL DEFAULT FALSE,
    created_at    TIMESTAMP NOT NULL DEFAULT NOW(),
    last_login_at TIMESTAMP
);

ALTER TABLE users ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'active';
ALTER TABLE users ADD COLUMN IF NOT EXISTS first_name VARCHAR(80);
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_name VARCHAR(80);
ALTER TABLE users ADD COLUMN IF NOT EXISTS mobile_number VARCHAR(20);
ALTER TABLE users ADD COLUMN IF NOT EXISTS must_change_password BOOLEAN NOT NULL DEFAULT FALSE;
UPDATE users SET status = 'active' WHERE status IS NULL;
ALTER TABLE users ALTER COLUMN name TYPE VARCHAR(161);
UPDATE users
SET first_name = left(COALESCE(NULLIF(trim(first_name), ''), NULLIF(split_part(trim(name), ' ', 1), ''), 'User'), 80),
    last_name = left(COALESCE(NULLIF(trim(last_name), ''), NULLIF(trim(regexp_replace(trim(name), '^\S+\s*', '')), ''), ''), 80)
WHERE first_name IS NULL OR trim(first_name) = ''
   OR last_name IS NULL;
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM users GROUP BY lower(email) HAVING COUNT(*) > 1) THEN
        EXECUTE 'CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email_lower ON users (lower(email))';
    END IF;
END
$$;
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_mobile_number ON users (mobile_number) WHERE mobile_number IS NOT NULL;

CREATE TABLE IF NOT EXISTS uploads (
    id            SERIAL PRIMARY KEY,
    user_id       INTEGER REFERENCES users(id) ON DELETE SET NULL,
    filename      VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    filesize      INTEGER,
    width         INTEGER,
    height        INTEGER,
    mime_type     VARCHAR(100),
    created_at    TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Stores the numeric summary (sharpness, noise, SNR, contrast, dynamic range, etc.)
-- produced client-side for each analyzed image, kept for admin analytics.
CREATE TABLE IF NOT EXISTS analysis_results (
    id            SERIAL PRIMARY KEY,
    upload_id     INTEGER REFERENCES uploads(id) ON DELETE CASCADE,
    gauge_data    JSONB NOT NULL, -- {"sharpness":123.4,"noise":2.1,"snr":34.2,"contrast":0.62,...}
    created_at    TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS activity_log (
    id          SERIAL PRIMARY KEY,
    user_id     INTEGER REFERENCES users(id) ON DELETE SET NULL,
    action      VARCHAR(100) NOT NULL, -- 'register','login','upload','analyze'
    meta        JSONB,
    ip_address  VARCHAR(64),
    created_at  TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS user_ai_credentials (
    user_id           INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    provider          VARCHAR(40) NOT NULL,
    encrypted_api_key TEXT NOT NULL,
    updated_at        TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    user_id    INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    expires_at TIMESTAMP NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_uploads_user ON uploads(user_id);
CREATE INDEX IF NOT EXISTS idx_activity_created ON activity_log(created_at);

