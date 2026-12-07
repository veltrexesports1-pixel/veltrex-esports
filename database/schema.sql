-- =====================================================================
-- VELTREX ESPORTS — complete MySQL 8 schema
-- ---------------------------------------------------------------------
-- Import order matters. Run with:
--   mysql -u USER -p DBNAME < database/schema.sql
-- Then seed:  mysql -u USER -p DBNAME < database/seed.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- ADMINISTRATION
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(80)  NOT NULL UNIQUE,
    description VARCHAR(500) NULL,
    is_system   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_permissions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id    INT UNSIGNED NOT NULL,
    permission VARCHAR(120) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_perm_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE CASCADE,
    UNIQUE KEY uq_role_perm (role_id, permission),
    KEY idx_perm_permission (permission)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    email          VARCHAR(190) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role_id        INT UNSIGNED NULL,
    status         ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    avatar         VARCHAR(500) NULL,
    last_login_at  TIMESTAMP NULL DEFAULT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_role FOREIGN KEY (role_id) REFERENCES admin_roles(id) ON DELETE SET NULL,
    KEY idx_admin_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    success      TINYINT(1)   NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempt_email (email, attempted_at),
    KEY idx_attempt_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id   INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at    TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reset_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
    KEY idx_reset_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_log (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id   INT UNSIGNED NULL,
    action     VARCHAR(100) NOT NULL,
    entity     VARCHAR(100) NULL,
    entity_id  BIGINT UNSIGNED NULL,
    detail     TEXT NULL,
    ip         VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_admin (admin_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- TEAMS & PLAYERS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teams (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(150) NOT NULL,
    slug              VARCHAR(180) NOT NULL UNIQUE,
    game              VARCHAR(120) NOT NULL,
    logo              VARCHAR(500) NULL,
    banner            VARCHAR(500) NULL,
    description       TEXT NULL,
    competitive_status ENUM('Active','Inactive','In Development','Retired') NOT NULL DEFAULT 'Active',
    team_manager      VARCHAR(150) NULL,
    coach             VARCHAR(150) NULL,
    region            VARCHAR(100) NULL,
    founded_year      SMALLINT UNSIGNED NULL,
    social_instagram  VARCHAR(500) NULL,
    social_twitter    VARCHAR(500) NULL,
    social_tiktok     VARCHAR(500) NULL,
    social_youtube    VARCHAR(500) NULL,
    social_discord    VARCHAR(500) NULL,
    social_facebook   VARCHAR(500) NULL,
    social_kick       VARCHAR(500) NULL,
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    publish_state     ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    is_featured       TINYINT(1) NOT NULL DEFAULT 0,
    sort_order        INT NOT NULL DEFAULT 0,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_team_game (game),
    KEY idx_team_active (is_active, sort_order),
    KEY idx_team_publish (publish_state, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS players (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    team_id       INT UNSIGNED NULL,
    real_name     VARCHAR(150) NOT NULL,
    nickname      VARCHAR(100) NOT NULL,
    slug          VARCHAR(180) NOT NULL UNIQUE,
    photo         VARCHAR(500) NULL,
    game          VARCHAR(120) NOT NULL,
    role          VARCHAR(100) NOT NULL DEFAULT 'Player',
    country       VARCHAR(100) NULL,
    country_code  VARCHAR(8)  NULL,
    biography     TEXT NULL,
    social_instagram VARCHAR(500) NULL,
    social_twitter   VARCHAR(500) NULL,
    social_tiktok    VARCHAR(500) NULL,
    social_youtube   VARCHAR(500) NULL,
    social_kick      VARCHAR(500) NULL,
    social_twitch     VARCHAR(500) NULL,
    social_discord   VARCHAR(500) NULL,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    publish_state ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    is_featured   TINYINT(1) NOT NULL DEFAULT 0,
    sort_order    INT NOT NULL DEFAULT 0,
    joined_at     DATE NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_player_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
    KEY idx_player_team (team_id, status),
    KEY idx_player_game (game),
    KEY idx_player_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CONTENT CREATORS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS creators (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    username       VARCHAR(100) NOT NULL,
    slug           VARCHAR(180) NOT NULL UNIQUE,
    profile_image  VARCHAR(500) NULL,
    main_platform  VARCHAR(60)  NOT NULL DEFAULT 'YouTube',
    main_game      VARCHAR(120) NULL,
    biography      TEXT NULL,
    country        VARCHAR(100) NULL,
    social_instagram VARCHAR(500) NULL,
    social_youtube   VARCHAR(500) NULL,
    social_tiktok    VARCHAR(500) NULL,
    social_kick      VARCHAR(500) NULL,
    social_twitter   VARCHAR(500) NULL,
    social_discord   VARCHAR(500) NULL,
    platform_tiktok  VARCHAR(500) NULL,
    platform_youtube VARCHAR(500) NULL,
    platform_kick    VARCHAR(500) NULL,
    platform_instagram VARCHAR(500) NULL,
    status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    publish_state  ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_creator_status (status),
    KEY idx_creator_publish (publish_state, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS creator_applications (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(40) NOT NULL UNIQUE,
    full_name       VARCHAR(150) NOT NULL,
    gaming_name     VARCHAR(100) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    discord_username VARCHAR(100) NULL,
    age             TINYINT UNSIGNED NULL,
    country         VARCHAR(100) NULL,
    main_game       VARCHAR(120) NULL,
    main_platform   VARCHAR(60)  NULL,
    content_platforms TEXT NULL,             -- comma list / json
    social_links    TEXT NULL,               -- json
    followers       INT UNSIGNED NOT NULL DEFAULT 0,
    average_views   INT UNSIGNED NOT NULL DEFAULT 0,
    content_experience TEXT NULL,
    why_join        TEXT NULL,
    profile_picture VARCHAR(500) NULL,
    portfolio       VARCHAR(500) NULL,       -- uploaded file
    portfolio_url   VARCHAR(500) NULL,
    terms_accepted  TINYINT(1) NOT NULL DEFAULT 0,
    category        VARCHAR(80) NOT NULL DEFAULT 'Content Creators',
    status          ENUM('new','reviewing','shortlisted','accepted','rejected','more_info','archived') NOT NULL DEFAULT 'new',
    internal_notes  TEXT NULL,
    assigned_to     INT UNSIGNED NULL,
    applicant_ip    VARCHAR(45) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_creatorapp_assigned FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL,
    KEY idx_creatorapp_status (status, created_at),
    KEY idx_creatorapp_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- STAFF
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(150) NOT NULL,
    slug          VARCHAR(180) NOT NULL UNIQUE,
    role          VARCHAR(120) NOT NULL,
    photo         VARCHAR(500) NULL,
    biography     TEXT NULL,
    country       VARCHAR(100) NULL,
    social_instagram VARCHAR(500) NULL,
    social_twitter   VARCHAR(500) NULL,
    social_linkedin  VARCHAR(500) NULL,
    social_discord   VARCHAR(500) NULL,
    team_id       INT UNSIGNED NULL,
    status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    publish_state ENUM('draft','published','archived') NOT NULL DEFAULT 'published',
    sort_order    INT NOT NULL DEFAULT 0,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_staff_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
    KEY idx_staff_status (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_positions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    slug        VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NULL,
    is_open     TINYINT(1) NOT NULL DEFAULT 1,
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_applications (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference         VARCHAR(40) NOT NULL UNIQUE,
    -- personal information
    full_name         VARCHAR(150) NOT NULL,
    email             VARCHAR(190) NOT NULL,
    phone             VARCHAR(50)  NULL,
    age               TINYINT UNSIGNED NULL,
    country           VARCHAR(100) NULL,
    discord_username  VARCHAR(100) NULL,
    -- professional information
    position          VARCHAR(150) NOT NULL,
    position_id       INT UNSIGNED NULL,
    previous_experience TEXT NULL,
    skills            TEXT NULL,
    portfolio_url     VARCHAR(500) NULL,
    linkedin_url      VARCHAR(500) NULL,
    previous_organizations TEXT NULL,
    availability      VARCHAR(150) NULL,
    languages         VARCHAR(250) NULL,
    -- additional
    why_join          TEXT NULL,
    what_can_you_bring TEXT NULL,
    cv_file           VARCHAR(500) NULL,     -- uploaded PDF (private, served via auth)
    portfolio_file    VARCHAR(500) NULL,     -- uploaded portfolio (private)
    privacy_accepted  TINYINT(1) NOT NULL DEFAULT 0,
    -- management
    category          VARCHAR(80) NOT NULL DEFAULT 'Staff',
    status            ENUM('new','reviewing','shortlisted','interview','accepted','rejected','archived') NOT NULL DEFAULT 'new',
    internal_notes    TEXT NULL,
    assigned_to       INT UNSIGNED NULL,
    archived          TINYINT(1) NOT NULL DEFAULT 0,
    applicant_ip      VARCHAR(45) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_staffapp_position FOREIGN KEY (position_id) REFERENCES staff_positions(id) ON DELETE SET NULL,
    CONSTRAINT fk_staffapp_assigned FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL,
    KEY idx_staffapp_status (status, created_at),
    KEY idx_staffapp_email (email),
    KEY idx_staffapp_archived (archived)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shared notes on any application (creator or staff).
CREATE TABLE IF NOT EXISTS application_notes (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_type ENUM('creator','staff') NOT NULL,
    application_id BIGINT UNSIGNED NOT NULL,
    admin_id   INT UNSIGNED NULL,
    note       TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_note_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    KEY idx_notes_app (application_type, application_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- NEWS, TOURNAMENTS, ACHIEVEMENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS news (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(250) NOT NULL,
    slug          VARCHAR(280) NOT NULL UNIQUE,
    excerpt       VARCHAR(500) NULL,
    body          LONGTEXT NOT NULL,
    image         VARCHAR(500) NULL,
    author        VARCHAR(150) NULL,
    category      VARCHAR(100) NULL,
    game          VARCHAR(120) NULL,
    is_featured   TINYINT(1) NOT NULL DEFAULT 0,
    status        ENUM('draft','published') NOT NULL DEFAULT 'draft',
    published_at  TIMESTAMP NULL DEFAULT NULL,
    scheduled_at  TIMESTAMP NULL DEFAULT NULL,
    meta_title    VARCHAR(250) NULL,
    meta_description VARCHAR(500) NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_news_status (status, published_at),
    KEY idx_news_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tournaments (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(200) NOT NULL,
    slug           VARCHAR(240) NOT NULL UNIQUE,
    game           VARCHAR(120) NOT NULL,
    description    TEXT NULL,
    image          VARCHAR(500) NULL,
    team_id        INT UNSIGNED NULL,
    location       VARCHAR(200) NULL,
    is_online      TINYINT(1) NOT NULL DEFAULT 1,
    start_date     DATETIME NULL,
    end_date       DATETIME NULL,
    registration_deadline DATETIME NULL,
    prize_pool     VARCHAR(150) NULL,
    status         ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
    result         VARCHAR(200) NULL,
    external_url   VARCHAR(500) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tournament_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
    KEY idx_tournament_status (status, start_date),
    KEY idx_tournament_game (game)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS achievements (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(250) NOT NULL,
    slug           VARCHAR(280) NOT NULL UNIQUE,
    game           VARCHAR(120) NULL,
    team_id        INT UNSIGNED NULL,
    tournament     VARCHAR(200) NULL,
    tournament_id  INT UNSIGNED NULL,
    placement      VARCHAR(100) NULL,
    description    TEXT NULL,
    image          VARCHAR(500) NULL,
    achieved_on    DATE NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_achievement_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
    CONSTRAINT fk_achievement_tournament FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE SET NULL,
    KEY idx_achievement_date (achieved_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- PARTNERS & GALLERY
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS partners (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    slug        VARCHAR(180) NOT NULL UNIQUE,
    logo        VARCHAR(500) NULL,
    website     VARCHAR(500) NULL,
    description TEXT NULL,
    tier        ENUM('title','sponsor','partner','community') NOT NULL DEFAULT 'partner',
    sort_order  INT NOT NULL DEFAULT 0,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_partner_status (status, tier, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(250) NULL,
    slug        VARCHAR(280) NULL,
    image       VARCHAR(500) NOT NULL,
    caption     VARCHAR(500) NULL,
    category    VARCHAR(100) NULL,
    game        VARCHAR(120) NULL,
    taken_on    DATE NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    status      ENUM('active','hidden') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_gallery_status (status, sort_order, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- STORE
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(160) NOT NULL UNIQUE,
    description VARCHAR(500) NULL,
    image       VARCHAR(500) NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    status      ENUM('active','hidden') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_category_status (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id    INT UNSIGNED NULL,
    name           VARCHAR(200) NOT NULL,
    slug           VARCHAR(240) NOT NULL UNIQUE,
    description    LONGTEXT NULL,
    short_description VARCHAR(500) NULL,
    sku            VARCHAR(100) NULL UNIQUE,
    price          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_price DECIMAL(12,2) NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    status         ENUM('active','draft','out_of_stock','archived') NOT NULL DEFAULT 'draft',
    is_featured    TINYINT(1) NOT NULL DEFAULT 0,
    currency       VARCHAR(8) NOT NULL DEFAULT 'USD',
    weight_grams   INT UNSIGNED NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    KEY idx_product_status (status, is_featured),
    KEY idx_product_category (category_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    image       VARCHAR(500) NOT NULL,
    alt         VARCHAR(250) NULL,
    kind        ENUM('front','back','gallery') NOT NULL DEFAULT 'gallery',
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_image_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    KEY idx_image_product (product_id, kind, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_sizes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    size       VARCHAR(40) NOT NULL,
    stock     INT NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_size_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uq_product_size (product_id, size),
    KEY idx_size_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_colors (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    color      VARCHAR(60) NOT NULL,
    color_code VARCHAR(16) NULL,
    stock      INT NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_color_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uq_product_color (product_id, color),
    KEY idx_color_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inventory ledger + per-variant stock snapshot.
CREATE TABLE IF NOT EXISTS inventory (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id   INT UNSIGNED NOT NULL,
    size         VARCHAR(40) NULL,
    color        VARCHAR(60) NULL,
    quantity     INT NOT NULL DEFAULT 0,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_inventory_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uq_inventory_variant (product_id, size, color),
    KEY idx_inventory_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CUSTOMERS & ORDERS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name    VARCHAR(150) NOT NULL,
    email        VARCHAR(190) NOT NULL UNIQUE,
    phone        VARCHAR(50) NULL,
    city         VARCHAR(120) NULL,
    address      VARCHAR(300) NULL,
    postal_code  VARCHAR(30) NULL,
    country      VARCHAR(100) NULL,
    total_orders INT UNSIGNED NOT NULL DEFAULT 0,
    total_spent  DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    notes        TEXT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_customer_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number   VARCHAR(40) NOT NULL UNIQUE,
    customer_id    INT UNSIGNED NULL,
    full_name      VARCHAR(150) NOT NULL,
    email          VARCHAR(190) NOT NULL,
    phone          VARCHAR(50) NULL,
    city           VARCHAR(120) NULL,
    address        VARCHAR(300) NULL,
    postal_code    VARCHAR(30) NULL,
    country        VARCHAR(100) NULL,
    payment_method ENUM('Cash on Delivery','Bank Transfer') NOT NULL DEFAULT 'Cash on Delivery',
    payment_status ENUM('Unpaid','Paid','Partially Paid','Refunded','Failed') NOT NULL DEFAULT 'Unpaid',
    status         ENUM('Pending','Confirmed','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    subtotal       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    shipping       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency       VARCHAR(8) NOT NULL DEFAULT 'USD',
    notes          TEXT NULL,
    admin_notes    TEXT NULL,
    tracking_number VARCHAR(120) NULL,
    bank_details   TEXT NULL,                -- snapshot for Bank Transfer orders
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    KEY idx_order_status (status, created_at),
    KEY idx_order_payment (payment_status),
    KEY idx_order_email (email),
    KEY idx_order_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     BIGINT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NULL,
    product_name VARCHAR(200) NOT NULL,
    product_sku  VARCHAR(100) NULL,
    product_image VARCHAR(500) NULL,
    size         VARCHAR(40) NULL,
    color        VARCHAR(60) NULL,
    quantity     INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_item_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    KEY idx_item_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CONTACT
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name  VARCHAR(150) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    subject    VARCHAR(250) NOT NULL,
    message    TEXT NOT NULL,
    ip         VARCHAR(45) NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    admin_reply TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_contact_read (is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- EMAIL LOGS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event        VARCHAR(100) NOT NULL,
    recipient    VARCHAR(500) NOT NULL,
    subject      VARCHAR(500) NULL,
    body_excerpt TEXT NULL,
    status       ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
    error        TEXT NULL,
    context      TEXT NULL,                  -- json
    sent_at      TIMESTAMP NULL DEFAULT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_email_status (status, created_at),
    KEY idx_email_event (event)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- SITE SETTINGS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS site_settings (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`      VARCHAR(150) NOT NULL UNIQUE,
    `value`    LONGTEXT NULL,
    `group`    VARCHAR(100) NOT NULL DEFAULT 'general',
    label      VARCHAR(200) NULL,
    type       ENUM('text','textarea','number','boolean','url','email','color','json') NOT NULL DEFAULT 'text',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_settings_group (`group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- RATE LIMITING
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rate_limits (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket       VARCHAR(190) NOT NULL,
    hits         INT UNSIGNED NOT NULL DEFAULT 1,
    window_start BIGINT NOT NULL,
    KEY idx_rate_bucket (bucket),
    KEY idx_rate_window (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- CMS extensions: activity logs + editable email templates (non-secret)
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

SET FOREIGN_KEY_CHECKS = 1;

