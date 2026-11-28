-- =====================================================================
-- Migration 005: "Forgot password" reset links.
-- Run ONCE on an existing database (after 004).
-- Only a SHA-256 hash of each token is stored, so a database leak
-- does not expose working reset links. Links expire after 60 minutes
-- and can be used once.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL,
    expires_at  DATETIME     NOT NULL,
    used_at     DATETIME     NULL,
    ip_hash     CHAR(64)     NULL COMMENT 'SHA-256 of requester IP, for rate limiting only',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_resets_token (token_hash),
    KEY idx_resets_user (user_id, created_at),
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE faqs
   SET answer = 'Click "Forgot password?" on the login page and enter your email. We will send you a link to choose a new password. The link works once and expires after 60 minutes. If you no longer have access to that email, contact us on {phone} or {email}.'
 WHERE question = 'I forgot my password. What should I do?';
