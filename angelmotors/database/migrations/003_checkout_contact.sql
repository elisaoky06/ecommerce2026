-- =====================================================================
-- Migration 003: checkout delivery pin, contact form inbox,
-- placeholder team photos.
-- Run ONCE on an existing database (after 002).
-- =====================================================================

SET NAMES utf8mb4;

-- Where the customer dropped the delivery pin on the checkout map.
ALTER TABLE orders
    ADD COLUMN delivery_lat DECIMAL(9,6) NULL AFTER delivery_region,
    ADD COLUMN delivery_lng DECIMAL(9,6) NULL AFTER delivery_lat,
    ADD COLUMN delivery_landmark VARCHAR(160) NULL COMMENT 'e.g. opposite the Shell station' AFTER delivery_lng;

-- Messages sent through the Contact page form.
CREATE TABLE IF NOT EXISTS contact_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    phone       VARCHAR(20)  NULL,
    message     TEXT         NOT NULL,
    user_id     INT UNSIGNED NULL COMMENT 'Set if the sender was logged in',
    ip_hash     CHAR(64)     NULL COMMENT 'SHA-256 of IP, for spam limiting only',
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_read (is_read, created_at),
    CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stock portraits for the placeholder team (replace in Admin -> Team).
UPDATE team_members SET photo_path = 'assets/img/team/placeholder-ceo.jpg'        WHERE name = 'Angela Owusu' AND photo_path IS NULL;
UPDATE team_members SET photo_path = 'assets/img/team/placeholder-mechanic-1.jpg' WHERE name = 'Kofi Mensah'  AND photo_path IS NULL;
UPDATE team_members SET photo_path = 'assets/img/team/placeholder-mechanic-2.jpg' WHERE name = 'Yaw Boateng'  AND photo_path IS NULL;
UPDATE team_members SET photo_path = 'assets/img/team/placeholder-mechanic-3.jpg' WHERE name = 'Kwame Asare'  AND photo_path IS NULL;
UPDATE team_members SET photo_path = 'assets/img/team/placeholder-advisor.jpg'    WHERE name = 'Esi Adjei'    AND photo_path IS NULL;
