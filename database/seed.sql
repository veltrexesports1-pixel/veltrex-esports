-- =====================================================================
-- VELTREX ESPORTS — seed data
-- ---------------------------------------------------------------------
-- NOTE: No players, creators, staff members, achievements, sponsors or
-- statistics are invented. Teams created below are the VeltRex-owned
-- team shells for the games VeltRex competes in (editable in admin).
-- Merchandise rows are clearly marked DEMO and are editable/deletable.
-- Create your admin account with database/create-admin.php.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Admin roles + permissions
-- ---------------------------------------------------------------------
INSERT INTO admin_roles (name, slug, description, is_system) VALUES
    ('Super Admin', 'super_admin', 'Full access to every module and setting.', 1),
    ('Admin',       'admin',       'Day-to-day administration; cannot manage admin users.', 1),
    ('Editor',      'editor',      'Content: news, teams, players, gallery, achievements.', 1),
    ('Recruiter',   'recruiter',   'Recruitment: applications, staff, creators.', 1),
    ('Store Manager','store_manager','Store: products, categories, orders, customers.', 1),
    ('Moderator',   'moderator',   'Read-only view + contact messages.', 1),
    ('Administrator','administrator','Day-to-day administration.', 1),
    ('Recruitment Manager','recruitment_manager','Recruitment & applications.', 1),
    ('Team Manager','team_manager','Teams, roster, players, staff.', 1),
    ('Content Manager','content_manager','News, creators, gallery, partners, homepage.', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

-- Permissions: super_admin gets '*'; others get explicit grants.
INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT id, '*' FROM admin_roles WHERE slug = 'super_admin';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (
    SELECT 'dashboard.view' permission UNION ALL SELECT 'teams.*' UNION ALL SELECT 'players.*'
    UNION ALL SELECT 'creators.*' UNION ALL SELECT 'staff.*' UNION ALL SELECT 'applications.*'
    UNION ALL SELECT 'recruitment.*' UNION ALL SELECT 'news.*' UNION ALL SELECT 'tournaments.*'
    UNION ALL SELECT 'achievements.*' UNION ALL SELECT 'partners.*' UNION ALL SELECT 'gallery.*'
    UNION ALL SELECT 'store.*' UNION ALL SELECT 'categories.*' UNION ALL SELECT 'orders.*'
    UNION ALL SELECT 'customers.*' UNION ALL SELECT 'emails.view' UNION ALL SELECT 'settings.*'
) p WHERE r.slug = 'admin';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (
    SELECT 'dashboard.view' permission UNION ALL SELECT 'teams.*' UNION ALL SELECT 'players.*'
    UNION ALL SELECT 'creators.*' UNION ALL SELECT 'news.*' UNION ALL SELECT 'tournaments.*'
    UNION ALL SELECT 'achievements.*' UNION ALL SELECT 'partners.*' UNION ALL SELECT 'gallery.*'
) p WHERE r.slug = 'editor';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (
    SELECT 'dashboard.view' permission UNION ALL SELECT 'applications.*' UNION ALL SELECT 'recruitment.*'
    UNION ALL SELECT 'staff.*' UNION ALL SELECT 'creators.view' UNION ALL SELECT 'emails.view'
) p WHERE r.slug = 'recruiter';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (
    SELECT 'dashboard.view' permission UNION ALL SELECT 'store.*' UNION ALL SELECT 'categories.*'
    UNION ALL SELECT 'orders.*' UNION ALL SELECT 'customers.*' UNION ALL SELECT 'emails.view'
) p WHERE r.slug = 'store_manager';

INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r
JOIN (
    SELECT 'dashboard.view' permission UNION ALL SELECT 'applications.view' UNION ALL SELECT 'orders.view'
    UNION ALL SELECT 'teams.view' UNION ALL SELECT 'news.view' UNION ALL SELECT 'staff.view'
) p WHERE r.slug = 'moderator';


INSERT IGNORE INTO admin_permissions (role_id, permission) SELECT id, '*' FROM admin_roles WHERE slug IN ('administrator','super_admin');
INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'applications.*' UNION ALL SELECT 'recruitment.*' UNION ALL SELECT 'staff.*' UNION ALL SELECT 'creators.view' UNION ALL SELECT 'emails.view') p WHERE r.slug='recruitment_manager';
INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'teams.*' UNION ALL SELECT 'players.*' UNION ALL SELECT 'staff.*') p WHERE r.slug='team_manager';
INSERT IGNORE INTO admin_permissions (role_id, permission)
SELECT r.id, p.permission FROM admin_roles r JOIN (SELECT 'dashboard.view' permission UNION ALL SELECT 'news.*' UNION ALL SELECT 'creators.*' UNION ALL SELECT 'gallery.*' UNION ALL SELECT 'partners.*' UNION ALL SELECT 'tournaments.*' UNION ALL SELECT 'achievements.*' UNION ALL SELECT 'settings.view') p WHERE r.slug='content_manager';

-- ---------------------------------------------------------------------
-- Teams — VeltRex-owned shells for competitive games (editable).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO teams (name, slug, game, description, competitive_status, team_manager, coach, is_active, sort_order) VALUES
    ('VELTREX FREE FIRE',   'veltrex-free-fire',   'Free Fire',   'VeltRex Free Fire squad. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 1),
    ('VELTREX VALORANT',    'veltrex-valorant',    'VALORANT',    'VeltRex VALORANT roster. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 2),
    ('VELTREX FC 26',       'veltrex-fc-26',       'FC 26',       'VeltRex FC 26 lineup. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 3),
    ('VELTREX PUBG MOBILE', 'veltrex-pubg-mobile', 'PUBG Mobile', 'VeltRex PUBG Mobile squad. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 4),
    ('VELTREX FC MOBILE',   'veltrex-fc-mobile',   'FC Mobile',   'VeltRex FC Mobile squad. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 5),
    ('VELTREX EFOOTBALL',   'veltrex-efootball',   'eFootball',   'VeltRex eFootball lineup. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 6),
    ('VELTREX BLOOD STRIKE','veltrex-blood-strike','Blood Strike','VeltRex Blood Strike squad. Editable demo team — update roster and details in admin.', 'Active', NULL, NULL, 1, 7);

-- ---------------------------------------------------------------------
-- Staff positions (recruitment)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO staff_positions (title, slug, description, is_open, sort_order) VALUES
    ('Esports Manager',       'esports-manager',       'Oversee competitive operations across titles.', 1, 1),
    ('Team Manager',          'team-manager',          'Manage a competitive roster day to day.', 1, 2),
    ('General Manager',       'general-manager',       'Lead team strategy, operations and organization.', 1, 3),
    ('Coach',                 'coach',                 'Develop and coach a competitive roster.', 1, 4),
    ('Assistant Coach',       'assistant-coach',       'Support head coach with scrims, VOD review and player development.', 1, 5),
    ('Graphic Designer',      'graphic-designer',      'Create branding, social assets and event visuals.', 1, 6),
    ('Video Editor',          'video-editor',          'Edit match footage, highlights and promotional content.', 1, 7),
    ('Social Media Manager',  'social-media-manager',  'Run social channels and community engagement.', 1, 8),
    ('Community Manager',     'community-manager',     'Grow and moderate the VeltRex community.', 1, 9),
    ('Tournament Organizer',  'tournament-organizer',  'Organize and run competitive events.', 1, 10),
    ('Content Manager',       'content-manager',       'Plan and produce content across platforms.', 1, 11),
    ('Creative Director',     'creative-director',     'Lead brand creative direction.', 1, 12),
    ('Marketing Manager',     'marketing-manager',     'Drive marketing campaigns and partnerships.', 1, 13),
    ('Partnership Manager',   'partnership-manager',   'Develop sponsor and partner relationships.', 1, 14);

-- ---------------------------------------------------------------------
-- Store categories
-- ---------------------------------------------------------------------
INSERT IGNORE INTO categories (name, slug, description, sort_order, status) VALUES
    ('Jerseys',            'jerseys',            'Official competitive and fan jerseys.', 1, 'active'),
    ('T-Shirts',           't-shirts',           'Everyday VeltRex tees.', 2, 'active'),
    ('Hoodies',            'hoodies',            'Premium hoodies and sweatshirts.', 3, 'active'),
    ('Pants',              'pants',              'Training and street pants.', 4, 'active'),
    ('Caps',               'caps',               'Caps and headwear.', 5, 'active'),
    ('Accessories',        'accessories',        'Keychains, pins and extras.', 6, 'active'),
    ('Gaming Merchandise', 'gaming-merchandise', 'Gaming-themed merchandise.', 7, 'active');

-- ---------------------------------------------------------------------
-- DEMO store products (clearly marked; edit or delete in admin).
-- Images fall back to the VeltRex logo; replace in admin.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO products (category_id, name, slug, short_description, description, sku, price, discount_price, stock_quantity, status, is_featured, currency) VALUES
    ((SELECT id FROM categories WHERE slug='jerseys'),   'VeltRex Home Jersey [DEMO]',        'veltrex-home-jersey-demo',   'Demo jersey — edit in admin.', 'Editable demo product. Update details, images, price and stock in the admin store.', 'VTX-JER-DEMO', 49.99, NULL, 25, 'active', 1, 'USD'),
    ((SELECT id FROM categories WHERE slug='t-shirts'),  'VeltRex Logo T-Shirt [DEMO]',       'veltrex-logo-tshirt-demo',   'Demo tee — edit in admin.', 'Editable demo product. Update details, images, price and stock in the admin store.', 'VTX-TEE-DEMO', 24.99, NULL, 50, 'active', 1, 'USD'),
    ((SELECT id FROM categories WHERE slug='hoodies'),   'VeltRex Pullover Hoodie [DEMO]',    'veltrex-pullover-hoodie-demo','Demo hoodie — edit in admin.', 'Editable demo product. Update details, images, price and stock in the admin store.', 'VTX-HOOD-DEMO', 59.99, 49.99, 30, 'active', 1, 'USD'),
    ((SELECT id FROM categories WHERE slug='caps'),      'VeltRex Embroidered Cap [DEMO]',    'veltrex-embroidered-cap-demo','Demo cap — edit in admin.', 'Editable demo product. Update details, images, price and stock in the admin store.', 'VTX-CAP-DEMO', 19.99, NULL, 40, 'active', 0, 'USD'),
    ((SELECT id FROM categories WHERE slug='accessories'),'VeltRex Keychain [DEMO]',           'veltrex-keychain-demo',      'Demo accessory — edit in admin.', 'Editable demo product. Update details, images, price and stock in the admin store.', 'VTX-KEY-DEMO', 9.99, NULL, 100, 'active', 0, 'USD');

-- Per-product sizes (apparel) for demo apparel products.
INSERT IGNORE INTO product_sizes (product_id, size, stock, sort_order)
SELECT p.id, s.size, s.stock, s.ord FROM products p
JOIN (SELECT 'XS' size, 5 stock, 1 ord UNION ALL SELECT 'S',8,2 UNION ALL SELECT 'M',10,3 UNION ALL SELECT 'L',8,4 UNION ALL SELECT 'XL',5,5 UNION ALL SELECT 'XXL',4,6) s
WHERE p.slug IN ('veltrex-home-jersey-demo','veltrex-logo-tshirt-demo','veltrex-pullover-hoodie-demo');

INSERT IGNORE INTO product_sizes (product_id, size, stock, sort_order)
SELECT p.id, 'One Size', p.stock_quantity, 1 FROM products p WHERE p.slug IN ('veltrex-embroidered-cap-demo','veltrex-keychain-demo');

-- Colors.
INSERT IGNORE INTO product_colors (product_id, color, color_code, stock, sort_order)
SELECT p.id, c.color, c.code, c.stock, c.ord FROM products p
JOIN (SELECT 'Black' color,'#000000' code, 20 stock, 1 ord UNION ALL SELECT 'Purple','#8B35FF',10,2) c
WHERE p.slug IN ('veltrex-home-jersey-demo','veltrex-logo-tshirt-demo','veltrex-pullover-hoodie-demo','veltrex-embroidered-cap-demo');

-- Front images fall back to logo; admin can replace.
INSERT IGNORE INTO product_images (product_id, image, alt, kind, sort_order)
SELECT id, 'public/logo.png', name, 'front', 0 FROM products WHERE slug LIKE '%demo';

-- ---------------------------------------------------------------------
-- Site settings
-- ---------------------------------------------------------------------
INSERT IGNORE INTO site_settings (`key`, `value`, `group`, `label`, `type`) VALUES
    ('site_name', 'VELTREX ESPORTS', 'general', 'Site name', 'text'),
    ('site_short_name', 'VeltRex', 'general', 'Short name', 'text'),
    ('tagline', 'ONE TEAM. ONE VISION. ONE GOAL.', 'branding', 'Tagline', 'text'),
    ('brand_phrase_1', 'ONE TEAM. ONE VISION. ONE GOAL.', 'branding', 'Brand phrase 1', 'text'),
    ('brand_phrase_2', 'THE NEXT GENERATION STARTS HERE.', 'branding', 'Brand phrase 2', 'text'),
    ('brand_phrase_3', 'YOUR TALENT. YOUR AMBITION. OUR LEGACY.', 'branding', 'Brand phrase 3', 'text'),
    ('brand_phrase_4', 'JOIN THE FAMILY. COMPETE FOR GLORY.', 'branding', 'Brand phrase 4', 'text'),
    ('contact_email', 'contact@veltrex.esports', 'contact', 'Contact email', 'email'),
    ('contact_phone', '', 'contact', 'Contact phone', 'text'),
    ('contact_address', '', 'contact', 'Address', 'text'),
    ('instagram_url', 'https://www.instagram.com/veltrex_esports/', 'social', 'Instagram URL', 'url'),
    ('discord_url', 'https://discord.gg/hcPXGVucka', 'social', 'Discord invite URL', 'url'),
    ('twitter_url', '', 'social', 'X / Twitter URL', 'url'),
    ('tiktok_url', '', 'social', 'TikTok URL', 'url'),
    ('youtube_url', '', 'social', 'YouTube URL', 'url'),
    ('kick_url', '', 'social', 'Kick URL', 'url'),
    ('facebook_url', '', 'social', 'Facebook URL', 'url'),
    ('admin_notification_email', '', 'email', 'Admin notification email (falls back to contact email)', 'email'),
    ('currency', 'USD', 'store', 'Currency', 'text'),
    ('currency_symbol', '$', 'store', 'Currency symbol', 'text'),
    ('shipping_fee', '0.00', 'store', 'Shipping fee', 'number'),
    ('bank_transfer_details', '', 'store', 'Bank transfer instructions shown at checkout', 'textarea'),
    ('meta_description', 'VELTREX ESPORTS — premium esports organization. One Team. One Vision. One Goal.', 'seo', 'Default meta description', 'textarea'),
    ('og_image', 'public/logo.png', 'seo', 'Default Open Graph image', 'text'),
    ('community_members', '0', 'stats', 'Community members (displayed statistic; admin-managed)', 'number'),
    ('stat_players', '0', 'stats', 'Players stat override (0 = computed from DB)', 'number'),
    ('stat_creators', '0', 'stats', 'Creators stat override (0 = computed from DB)', 'number'),
    ('stat_staff', '0', 'stats', 'Staff stat override (0 = computed from DB)', 'number'),
    ('stat_achievements', '0', 'stats', 'Tournament achievements stat override (0 = computed from DB)', 'number'),
    ('analytics_id', '', 'seo', 'Analytics ID (optional)', 'text'),
    ('maintenance_mode', '0', 'general', 'Maintenance mode', 'boolean'),
    ('locale', 'en', 'general', 'Default locale', 'text');
