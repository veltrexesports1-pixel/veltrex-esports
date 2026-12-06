-- =====================================================================
-- VELTREX ESPORTS — safe additive migration: complete admin CMS extensions
-- Safe: does NOT drop data; uses IF NOT EXISTS / additive ALTERs guarded.
-- MySQL 8 supports `ADD COLUMN IF NOT EXISTS`. Idempotent where possible.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Admin roles (add required roles; keep existing super_admin/admin/etc.)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO admin_roles (name, slug, description, is_system) VALUES
    ('Super Admin',         'super_admin',         'Full access to every module and setting.', 1),
    ('Administrator',       'administrator',       'Day-to-day administration.', 1),
    ('Recruitment Manager', 'recruitment_manager', 'Recruitment & applications.', 1),
    ('Team Manager',        'team_manager',        'Teams, roster, players, staff.', 1),
    ('Store Manager',       'store_manager',       'Store, products, orders, customers.', 1),
    ('Content Manager',     'content_manager',     'News, creators, gallery, partners, homepage.', 1);

-- keep legacy aliases for backwards compatibility (no removals)
INSERT IGNORE INTO admin_roles (name, slug, description, is_system) VALUES
    ('Admin', 'admin', 'Alias for Administrator.', 1),
    ('Editor', 'editor', 'Content editor.', 1),
    ('Recruiter', 'recruiter', 'Alias for Recruitment Manager.', 1),
    ('Moderator', 'moderator', 'Read-only + contact.', 1);

-- Grant sensible permissions for new roles (wildcard super_admin already has '*').
INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'applications.*' UNION ALL SELECT 'recruitment.*' UNION ALL SELECT 'staff.*' UNION ALL SELECT 'creators.view' UNION ALL SELECT 'emails.view') p
WHERE r.slug = 'recruitment_manager';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'teams.*' UNION ALL SELECT 'players.*' UNION ALL SELECT 'staff.*') p
WHERE r.slug = 'team_manager';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'store.*' UNION ALL SELECT 'categories.*' UNION ALL SELECT 'orders.*' UNION ALL SELECT 'customers.*' UNION ALL SELECT 'emails.view') p
WHERE r.slug = 'store_manager';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'news.*' UNION ALL SELECT 'creators.*' UNION ALL SELECT 'gallery.*' UNION ALL SELECT 'partners.*' UNION ALL SELECT 'tournaments.*' UNION ALL SELECT 'achievements.*' UNION ALL SELECT 'settings.view') p
WHERE r.slug = 'content_manager';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT id, '*' FROM admin_roles WHERE slug IN ('administrator','admin','super_admin');

-- ---------------------------------------------------------------------
-- 2. Player roster extensions
-- ---------------------------------------------------------------------
ALTER TABLE players ADD COLUMN IF NOT EXISTS social_twitch VARCHAR(500) NULL;
ALTER TABLE players ADD COLUMN IF NOT EXISTS social_twitter VARCHAR(500) NULL; -- exists; no-op safe
ALTER TABLE players ADD COLUMN IF NOT EXISTS publish_state ENUM('draft','published','archived') NOT NULL DEFAULT 'published';
ALTER TABLE players ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE players ADD COLUMN IF NOT EXISTS sort_order INT NOT NULL DEFAULT 0;
CREATE INDEX idx_player_publish ON players (publish_state, status);
CREATE INDEX idx_player_featured ON players (is_featured);
CREATE INDEX idx_player_sort ON players (sort_order);

-- backfill: active players published
UPDATE players SET publish_state = 'published' WHERE publish_state IS NULL OR publish_state = '';
UPDATE players SET sort_order = id WHERE sort_order = 0;

-- ---------------------------------------------------------------------
-- 3. Team extensions
-- ---------------------------------------------------------------------
ALTER TABLE teams ADD COLUMN IF NOT EXISTS publish_state ENUM('draft','published','archived') NOT NULL DEFAULT 'published';
ALTER TABLE teams ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) NOT NULL DEFAULT 0;
CREATE INDEX idx_team_publish ON teams (publish_state, is_active);
UPDATE teams SET publish_state = 'published' WHERE publish_state IS NULL OR publish_state = '';

-- ---------------------------------------------------------------------
-- 4. Creators / staff publishing
-- ---------------------------------------------------------------------
ALTER TABLE creators ADD COLUMN IF NOT EXISTS publish_state ENUM('draft','published','archived') NOT NULL DEFAULT 'published';
CREATE INDEX idx_creator_publish ON creators (publish_state, status);
UPDATE creators SET publish_state = 'published' WHERE publish_state IS NULL OR publish_state = '';

ALTER TABLE staff ADD COLUMN IF NOT EXISTS publish_state ENUM('draft','published','archived') NOT NULL DEFAULT 'published';
CREATE INDEX idx_staff_publish ON staff (publish_state, status);
UPDATE staff SET publish_state = 'published' WHERE publish_state IS NULL OR publish_state = '';

-- ---------------------------------------------------------------------
-- 5. Recruitment application category
-- ---------------------------------------------------------------------
ALTER TABLE staff_applications ADD COLUMN IF NOT EXISTS category VARCHAR(80) NOT NULL DEFAULT 'Staff';
ALTER TABLE creator_applications ADD COLUMN IF NOT EXISTS category VARCHAR(80) NOT NULL DEFAULT 'Content Creators';
CREATE INDEX idx_staffapp_category ON staff_applications (category);
CREATE INDEX idx_creatorapp_category ON creator_applications (category);
-- sensible defaults
UPDATE staff_applications SET category = 'Staff' WHERE category = '' OR category IS NULL;
UPDATE creator_applications SET category = 'Content Creators' WHERE category = '' OR category IS NULL;

-- ---------------------------------------------------------------------
-- 6. News scheduling
-- ---------------------------------------------------------------------
ALTER TABLE news ADD COLUMN IF NOT EXISTS scheduled_at TIMESTAMP NULL DEFAULT NULL;
CREATE INDEX idx_news_scheduled ON news (scheduled_at);

-- ---------------------------------------------------------------------
-- 7. Activity log (audit trail for admin + site activity)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id   INT UNSIGNED NULL,
    actor      VARCHAR(190) NULL,
    action     VARCHAR(100) NOT NULL,
    entity     VARCHAR(100) NULL,
    entity_id  BIGINT UNSIGNED NULL,
    detail     TEXT NULL,
    ip         VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_admin (admin_id, created_at),
    KEY idx_activity_entity (entity, entity_id),
    KEY idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Email templates (editable; secrets NEVER stored here)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_templates (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`      VARCHAR(100) NOT NULL UNIQUE,
    name       VARCHAR(200) NOT NULL,
    subject    VARCHAR(500) NOT NULL,
    body_html  LONGTEXT NOT NULL,
    body_text  LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO email_templates (`key`, name, subject, body_html) VALUES
    ('creator_new_admin',   'New creator application (admin)', 'New creator application - {{reference}}', '<p>A new creator application was submitted.</p>'),
    ('creator_confirmation','Creator confirmation',            'We received your application - {{reference}}', '<p>Thank you, {{name}}. Reference: {{reference}}.</p>'),
    ('creator_accepted',    'Creator accepted',                'Your application was accepted', '<p>Hi {{name}}, welcome!</p>'),
    ('creator_rejected',    'Creator rejected',                'Update on your application', '<p>Hi {{name}}, thank you.</p>'),
    ('staff_new_admin',     'New staff application (admin)',   'New staff application - {{reference}}', '<p>A new staff application was submitted.</p>'),
    ('staff_confirmation',  'Staff confirmation',              'We received your application - {{reference}}', '<p>Thank you, {{name}}.</p>'),
    ('staff_shortlisted',   'Staff shortlisted',               'You have been shortlisted', '<p>Hi {{name}}.</p>'),
    ('staff_interview',     'Staff interview',                 'Interview invitation', '<p>Hi {{name}}, you are invited.</p>'),
    ('staff_accepted',      'Staff accepted',                  'Your application was accepted', '<p>Hi {{name}}.</p>'),
    ('staff_rejected',      'Staff rejected',                  'Update on your application', '<p>Hi {{name}}.</p>'),
    ('order_new_admin',     'New order (admin)',               'New order - {{order_number}}', '<p>New order received.</p>'),
    ('order_confirmation',  'Order confirmation',              'Order confirmation - {{order_number}}', '<p>Thank you, {{name}}.</p>'),
    ('order_status',        'Order status update',             'Order {{order_number}} update', '<p>Your order status changed.</p>'),
    ('contact_new_admin',   'New contact (admin)',             'New contact message', '<p>New contact message.</p>'),
    ('contact_confirmation','Contact confirmation',            'We received your message', '<p>Thank you.</p>');

-- ---------------------------------------------------------------------
-- 9. Safe SMTP NON-SECRET settings (password stays in env; never exposed)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO site_settings (`key`, `value`, `group`, `label`, `type`) VALUES
    ('mail_from_name', 'VELTREX ESPORTS', 'email', 'From name', 'text'),
    ('mail_from_address', '', 'email', 'From address', 'email'),
    ('mail_admin_address', '', 'email', 'Admin notification address', 'email');
