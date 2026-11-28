-- =====================================================================
-- Migration 002: "Meet The Angels" team page
-- Safe to run on an existing AngelMotors database (creates the table only
-- if missing, then adds placeholder profiles if the table is empty).
--
-- The names, bios and numbers below are PLACEHOLDERS for development.
-- Replace them with the real team in Admin -> Team before going live.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS team_members (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100) NOT NULL,
    role             VARCHAR(100) NOT NULL COMMENT 'e.g. Founder & CEO, Senior Mechanic',
    bio              VARCHAR(600) NULL,
    specialties      VARCHAR(255) NULL COMMENT 'Comma-separated, shown as tags',
    years_experience TINYINT UNSIGNED NULL,
    photo_path       VARCHAR(255) NULL COMMENT 'Relative to project root, e.g. uploads/team/x.jpg',
    facebook_url     VARCHAR(255) NULL,
    instagram_url    VARCHAR(255) NULL,
    linkedin_url     VARCHAR(255) NULL,
    is_lead          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Shown in the centre when the page opens (e.g. the CEO)',
    sort_order       SMALLINT     NOT NULL DEFAULT 0,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_team_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO team_members (name, role, bio, specialties, years_experience, is_lead, sort_order)
SELECT * FROM (
    SELECT 'Kofi Mensah' AS name, 'Senior Mechanic' AS role,
           'Placeholder bio. Leads engine and gearbox work and trains our junior technicians.' AS bio,
           'Engine repair, Gearbox, Diagnostics' AS specialties, 12 AS years_experience, 0 AS is_lead, 1 AS sort_order
    UNION ALL SELECT 'Yaw Boateng', 'Brake & Suspension Technician',
           'Placeholder bio. Keeps cars stopping safely and riding smoothly on every road.',
           'Brakes, Suspension, Steering', 8, 0, 2
    UNION ALL SELECT 'Angela Owusu', 'Founder & CEO',
           'Placeholder bio. Started AngelMotors to give drivers genuine parts, honest prices and mechanics they can trust.',
           'Customer care, Parts sourcing, Business', 15, 1, 3
    UNION ALL SELECT 'Kwame Asare', 'Auto Electrician',
           'Placeholder bio. Handles batteries, alternators, wiring and computer diagnostics.',
           'Electrical, Batteries, AC systems', 9, 0, 4
    UNION ALL SELECT 'Esi Adjei', 'Service Advisor',
           'Placeholder bio. Your first point of contact for bookings, quotes and updates on your car.',
           'Bookings, Quotes, Customer updates', 5, 0, 5
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM team_members);
