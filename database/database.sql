-- ============================================================================
-- CƠ SỞ DỮ LIỆU: TRỢ LÝ DINH DƯỠNG & KIỂM SOÁT BỮA SÁNG VIỆT
-- Tài liệu thiết kế: DATABASE_DESIGN.md & PROJECT_SPEC.md
-- Hệ quản trị: MySQL 8.4 LTS+ (tương thích MySQL 9.1.0 local)
-- Charset: utf8mb4 | Collation: utf8mb4_0900_ai_ci | Timezone: +07:00
-- Gồm 2 phần:
--   PHẦN 1: DDL (CREATE DATABASE + 21 CREATE TABLE + PK / FK / UNIQUE / INDEX / CHECK)
--   PHẦN 2: DML (INSERT INTO - Seed Data đầy đủ để kiểm thử ngay)
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET time_zone = '+07:00';
SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE DATABASE IF NOT EXISTS breakfast_nutrition
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE breakfast_nutrition;

-- ============================================================================
-- PHẦN 1: DDL (CREATE TABLE) — 21 BẢNG CHUẨN HÓA (MIGRATION 001 -> 004)
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS contribution_revisions;
DROP TABLE IF EXISTS contributions;
DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS weekly_plans;
DROP TABLE IF EXISTS custom_meal_ingredients;
DROP TABLE IF EXISTS custom_meals;
DROP TABLE IF EXISTS ingredients;
DROP TABLE IF EXISTS dish_daily_stats;
DROP TABLE IF EXISTS dish_stories;
DROP TABLE IF EXISTS meal_presets;
DROP TABLE IF EXISTS admin_audit_logs;
DROP TABLE IF EXISTS daily_logs;
DROP TABLE IF EXISTS rate_limits;
DROP TABLE IF EXISTS auth_tokens;
DROP TABLE IF EXISTS health_profiles;
DROP TABLE IF EXISTS user_consents;
DROP TABLE IF EXISTS smart_swaps;
DROP TABLE IF EXISTS dish_modifiers;
DROP TABLE IF EXISTS dishes;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS dataset_meta;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- NHÓM A (Mốc 1A): dataset_meta, dishes, dish_modifiers, smart_swaps
-- ----------------------------------------------------------------------------

CREATE TABLE dataset_meta (
    id              TINYINT UNSIGNED NOT NULL DEFAULT 1,
    dataset_version INT UNSIGNED     NOT NULL DEFAULT 1,
    updated_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_dataset_meta_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE dishes (
    id                      INT UNSIGNED                                 NOT NULL AUTO_INCREMENT,
    slug                    VARCHAR(140)                                 NOT NULL,
    name_vi                 VARCHAR(150)                                 NOT NULL,
    name_en                 VARCHAR(150)                                     NULL,
    search_text             VARCHAR(255)                                 NOT NULL,
    category                ENUM('noodles','bread-rice','drinks')        NOT NULL,
    dish_type               ENUM('soup','dry','drink')                   NOT NULL,
    region                  ENUM('north','central','south','nationwide') NOT NULL DEFAULT 'nationwide',
    tags_json               JSON                                         NOT NULL DEFAULT (JSON_ARRAY()),
    serving_desc            VARCHAR(255)                                 NOT NULL,
    serving_weight_g        SMALLINT UNSIGNED                            NOT NULL,
    kcal                    DECIMAL(6,1)                                 NOT NULL,
    carb_g                  DECIMAL(6,1)                                 NOT NULL,
    protein_g               DECIMAL(6,1)                                 NOT NULL,
    fat_g                   DECIMAL(6,1)                                 NOT NULL,
    free_sugar_g            DECIMAL(6,1)                                 NOT NULL,
    sodium_mg               SMALLINT UNSIGNED                            NOT NULL,
    gi_level                ENUM('low','medium','high')                  NOT NULL DEFAULT 'medium',
    prep_minutes            TINYINT UNSIGNED                             NOT NULL DEFAULT 10,
    allergens_json          JSON                                         NOT NULL DEFAULT (JSON_ARRAY()),
    allergen_verified       TINYINT(1)                                   NOT NULL DEFAULT 0,
    allergen_verified_at    DATETIME                                         NULL,
    allergen_verified_by    BIGINT UNSIGNED                                  NULL,
    source_verified_at      DATETIME                                         NULL,
    caution_conditions_json JSON                                         NOT NULL DEFAULT (JSON_ARRAY()),
    source_ref              VARCHAR(255)                                 NOT NULL,
    image_url               VARCHAR(255)                                     NULL,
    status                  ENUM('draft','published','archived')         NOT NULL DEFAULT 'draft',
    version                 INT UNSIGNED                                 NOT NULL DEFAULT 1,
    created_at              DATETIME                                     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME                                     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dishes_slug (slug),
    KEY idx_dishes_status_category (status, category),
    KEY idx_dishes_status_type_region (status, dish_type, region),
    KEY idx_dishes_search_text (search_text),
    KEY idx_dishes_verified_by (allergen_verified_by),
    CONSTRAINT chk_dishes_weight_pos         CHECK (serving_weight_g > 0),
    CONSTRAINT chk_dishes_macros_nonneg      CHECK (kcal >= 0 AND carb_g >= 0 AND protein_g >= 0 AND fat_g >= 0 AND free_sugar_g >= 0),
    CONSTRAINT chk_dishes_published_verified CHECK (status <> 'published' OR source_verified_at IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE dish_modifiers (
    id                     INT UNSIGNED                NOT NULL AUTO_INCREMENT,
    dish_id                INT UNSIGNED                NOT NULL,
    code                   VARCHAR(60)                 NOT NULL,
    group_code             VARCHAR(50)                     NULL,
    is_exclusive           TINYINT(1)                  NOT NULL DEFAULT 0,
    label_vi               VARCHAR(120)                NOT NULL,
    label_en               VARCHAR(120)                    NULL,
    pref_key               VARCHAR(60)                     NULL,
    delta_kcal             DECIMAL(6,1)                NOT NULL DEFAULT 0.0,
    delta_carb_g           DECIMAL(6,1)                NOT NULL DEFAULT 0.0,
    delta_protein_g        DECIMAL(6,1)                NOT NULL DEFAULT 0.0,
    delta_fat_g            DECIMAL(6,1)                NOT NULL DEFAULT 0.0,
    delta_free_sugar_g     DECIMAL(6,1)                NOT NULL DEFAULT 0.0,
    delta_sodium_mg        SMALLINT                    NOT NULL DEFAULT 0,
    add_allergens_json     JSON                        NOT NULL DEFAULT (JSON_ARRAY()),
    remove_conditions_json JSON                        NOT NULL DEFAULT (JSON_ARRAY()),
    is_healthy_tip         TINYINT(1)                  NOT NULL DEFAULT 0,
    status                 ENUM('active','archived')   NOT NULL DEFAULT 'active',
    PRIMARY KEY (id),
    UNIQUE KEY uq_dish_modifiers_dish_code (dish_id, code),
    UNIQUE KEY uq_dish_modifiers_dish_id (dish_id, id),
    KEY idx_dish_modifiers_dish_status (dish_id, status),
    CONSTRAINT fk_dish_modifiers_dish
        FOREIGN KEY (dish_id) REFERENCES dishes (id) ON DELETE RESTRICT,
    CONSTRAINT chk_dish_modifiers_exclusive_group
        CHECK (is_exclusive = 0 OR group_code IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE smart_swaps (
    id                 INT UNSIGNED                                                   NOT NULL AUTO_INCREMENT,
    source_dish_id     INT UNSIGNED                                                   NOT NULL,
    trigger_metric     ENUM('sugar','sodium','kcal','protein','condition','allergen') NOT NULL,
    condition_code     ENUM('stomach','prediabetes','hypertension')                       NULL,
    target_dish_id     INT UNSIGNED                                                       NULL,
    target_modifier_id INT UNSIGNED                                                       NULL,
    reason_vi          VARCHAR(255)                                                   NOT NULL,
    priority           TINYINT UNSIGNED                                               NOT NULL DEFAULT 10,
    status             ENUM('active','archived')                                      NOT NULL DEFAULT 'active',
    PRIMARY KEY (id),
    KEY idx_smart_swaps_lookup (source_dish_id, status, trigger_metric, priority),
    CONSTRAINT fk_smart_swaps_source_dish
        FOREIGN KEY (source_dish_id) REFERENCES dishes (id) ON DELETE RESTRICT,
    CONSTRAINT fk_smart_swaps_target_dish
        FOREIGN KEY (target_dish_id) REFERENCES dishes (id) ON DELETE RESTRICT,
    CONSTRAINT fk_smart_swaps_target_modifier_same_dish
        FOREIGN KEY (source_dish_id, target_modifier_id) REFERENCES dish_modifiers (dish_id, id) ON DELETE RESTRICT,
    CONSTRAINT chk_smart_swaps_single_target
        CHECK ((target_dish_id IS NOT NULL) <> (target_modifier_id IS NOT NULL)),
    CONSTRAINT chk_smart_swaps_condition_code
        CHECK (
            (trigger_metric = 'condition' AND condition_code IS NOT NULL)
            OR (trigger_metric <> 'condition' AND condition_code IS NULL)
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ----------------------------------------------------------------------------
-- NHÓM B (Mốc 1B - Auth & Hồ sơ): users, user_consents, health_profiles, auth_tokens, rate_limits
-- ----------------------------------------------------------------------------

CREATE TABLE users (
    id                BIGINT UNSIGNED         NOT NULL AUTO_INCREMENT,
    email             VARCHAR(255)            NOT NULL,
    email_verified_at DATETIME                    NULL,
    password_hash     VARCHAR(255)                NULL,
    auth_provider     ENUM('local','google')  NOT NULL DEFAULT 'local',
    google_id         VARCHAR(100)                NULL,
    full_name         VARCHAR(120)            NOT NULL,
    birth_date        DATE                        NULL,
    role              ENUM('user','admin')    NOT NULL DEFAULT 'user',
    status            ENUM('active','locked') NOT NULL DEFAULT 'active',
    session_version   INT UNSIGNED            NOT NULL DEFAULT 1,
    last_login_at     DATETIME                    NULL,
    created_at        DATETIME                NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_google_id (google_id),
    KEY idx_users_role_status (role, status),
    CONSTRAINT chk_users_auth_credentials CHECK (
        (auth_provider = 'local' AND password_hash IS NOT NULL)
        OR (auth_provider = 'google' AND google_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE dishes
    ADD CONSTRAINT fk_dishes_allergen_verified_by
        FOREIGN KEY (allergen_verified_by) REFERENCES users (id) ON DELETE SET NULL;

CREATE TABLE user_consents (
    id             BIGINT UNSIGNED              NOT NULL AUTO_INCREMENT,
    user_id        BIGINT UNSIGNED              NOT NULL,
    scope          ENUM('health_data')          NOT NULL DEFAULT 'health_data',
    policy_version VARCHAR(20)                  NOT NULL,
    action         ENUM('granted','withdrawn')  NOT NULL,
    created_at     DATETIME                     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_consents_latest (user_id, scope, created_at DESC, id DESC),
    CONSTRAINT fk_user_consents_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE health_profiles (
    user_id            BIGINT UNSIGNED                                    NOT NULL,
    gender             ENUM('male','female')                              NOT NULL,
    height_cm          SMALLINT UNSIGNED                                  NOT NULL,
    weight_kg          DECIMAL(5,1)                                       NOT NULL,
    activity_level     ENUM('sedentary','light','moderate','active')      NOT NULL DEFAULT 'light',
    goal               ENUM('lose_weight','maintain','gain_muscle')       NOT NULL DEFAULT 'maintain',
    conditions_json    JSON                                               NOT NULL DEFAULT (JSON_ARRAY()),
    allergies_json     JSON                                               NOT NULL DEFAULT (JSON_ARRAY()),
    allergen_declared  TINYINT(1)                                         NOT NULL DEFAULT 0,
    default_prefs_json JSON                                               NOT NULL DEFAULT (JSON_ARRAY()),
    rules_version      VARCHAR(16)                                        NOT NULL DEFAULT '1.0',
    target_kcal        SMALLINT UNSIGNED                                  NOT NULL,
    target_carb_g      SMALLINT UNSIGNED                                  NOT NULL,
    target_protein_g   SMALLINT UNSIGNED                                  NOT NULL,
    target_fat_g       SMALLINT UNSIGNED                                  NOT NULL,
    max_free_sugar_g   DECIMAL(4,1)                                       NOT NULL DEFAULT 10.0,
    max_sodium_mg      SMALLINT UNSIGNED                                  NOT NULL DEFAULT 600,
    updated_at         DATETIME                                           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_health_profiles_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_health_profiles_height CHECK (height_cm BETWEEN 100 AND 230),
    CONSTRAINT chk_health_profiles_weight CHECK (weight_kg BETWEEN 30.0 AND 200.0),
    CONSTRAINT chk_health_profiles_targets CHECK (
        target_kcal > 0 AND max_free_sugar_g > 0 AND max_sodium_mg > 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE auth_tokens (
    id         BIGINT UNSIGNED                      NOT NULL AUTO_INCREMENT,
    user_id    BIGINT UNSIGNED                      NOT NULL,
    purpose    ENUM('verify_email','reset_password') NOT NULL,
    email      VARCHAR(255)                         NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expires_at DATETIME                             NOT NULL,
    used_at    DATETIME                                 NULL,
    created_at DATETIME                             NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_auth_tokens_hash (token_hash),
    KEY idx_auth_tokens_user_purpose (user_id, purpose, used_at),
    KEY idx_auth_tokens_expires (expires_at),
    CONSTRAINT fk_auth_tokens_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE rate_limits (
    rate_key     VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_start DATETIME                                           NOT NULL,
    hit_count    INT UNSIGNED                                       NOT NULL DEFAULT 1,
    expires_at   DATETIME                                           NOT NULL,
    PRIMARY KEY (rate_key),
    KEY idx_rate_limits_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ----------------------------------------------------------------------------
-- NHÓM C (Mốc 1B & GĐ 2): daily_logs, admin_audit_logs, meal_presets, dish_stories, dish_daily_stats
-- ----------------------------------------------------------------------------

CREATE TABLE daily_logs (
    id                   BIGINT UNSIGNED                                          NOT NULL AUTO_INCREMENT,
    user_id              BIGINT UNSIGNED                                          NOT NULL,
    log_date             DATE                                                     NOT NULL,
    status               ENUM('logged','skipped')                                 NOT NULL DEFAULT 'logged',
    client_request_id    CHAR(36) CHARACTER SET ascii COLLATE ascii_bin               NULL,
    version              INT UNSIGNED                                             NOT NULL DEFAULT 1,
    items_snapshot_json  JSON                                                     NOT NULL DEFAULT (JSON_ARRAY()),
    target_snapshot_json JSON                                                         NULL,
    total_kcal           DECIMAL(7,1)                                             NOT NULL DEFAULT 0.0,
    total_carb_g         DECIMAL(6,1)                                             NOT NULL DEFAULT 0.0,
    total_protein_g      DECIMAL(6,1)                                             NOT NULL DEFAULT 0.0,
    total_fat_g          DECIMAL(6,1)                                             NOT NULL DEFAULT 0.0,
    total_free_sugar_g   DECIMAL(6,1)                                             NOT NULL DEFAULT 0.0,
    total_sodium_mg      INT UNSIGNED                                             NOT NULL DEFAULT 0,
    balance_score        TINYINT UNSIGNED                                             NULL,
    after_feeling        ENUM('energized','normal','sleepy','bloated','stomach_pain') NULL,
    note                 VARCHAR(300)                                                 NULL,
    created_at           DATETIME                                                 NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME                                                 NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_daily_logs_user_date (user_id, log_date),
    UNIQUE KEY uq_daily_logs_user_req (user_id, client_request_id),
    CONSTRAINT fk_daily_logs_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_daily_logs_nonneg CHECK (
        total_kcal >= 0 AND total_carb_g >= 0 AND total_protein_g >= 0
        AND total_fat_g >= 0 AND total_free_sugar_g >= 0
    ),
    CONSTRAINT chk_daily_logs_score_range   CHECK (balance_score IS NULL OR balance_score <= 100),
    CONSTRAINT chk_daily_logs_consent_score CHECK (target_snapshot_json IS NOT NULL OR balance_score IS NULL),
    CONSTRAINT chk_daily_logs_skipped_score CHECK (status <> 'skipped' OR balance_score IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE admin_audit_logs (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id    BIGINT UNSIGNED     NULL,
    entity_type ENUM('dish','modifier','swap','ingredient','story','article','contribution','user') NOT NULL,
    entity_id   BIGINT UNSIGNED NOT NULL,
    action      ENUM('create','update','publish','archive','unarchive','verify_allergen','emergency_hide','needs_info','approve','reject','lock','unlock') NOT NULL,
    before_json JSON                NULL,
    after_json  JSON                NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_entity (entity_type, entity_id, created_at DESC),
    KEY idx_audit_admin_time (admin_id, created_at DESC),
    CONSTRAINT fk_admin_audit_logs_admin
        FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE meal_presets (
    id                  BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id             BIGINT UNSIGNED  NOT NULL,
    title               VARCHAR(120)     NOT NULL,
    items_snapshot_json JSON             NOT NULL,
    total_kcal          DECIMAL(7,1)     NOT NULL DEFAULT 0.0,
    balance_score       TINYINT UNSIGNED     NULL,
    created_at          DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_meal_presets_user_created (user_id, created_at DESC),
    CONSTRAINT fk_meal_presets_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_meal_presets_nonneg CHECK (total_kcal >= 0),
    CONSTRAINT chk_meal_presets_score  CHECK (balance_score IS NULL OR balance_score <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE dish_stories (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    dish_id    INT UNSIGNED     NOT NULL,
    chapter_no TINYINT UNSIGNED NOT NULL,
    label      VARCHAR(80)      NOT NULL,
    title      VARCHAR(160)     NOT NULL,
    body       TEXT             NOT NULL,
    image_url  VARCHAR(255)         NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dish_stories_dish_chapter (dish_id, chapter_no),
    CONSTRAINT fk_dish_stories_dish
        FOREIGN KEY (dish_id) REFERENCES dishes (id) ON DELETE RESTRICT,
    CONSTRAINT chk_dish_stories_chapter CHECK (chapter_no BETWEEN 1 AND 4)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE dish_daily_stats (
    dish_id        INT UNSIGNED NOT NULL,
    stat_date      DATE         NOT NULL,
    view_count     INT UNSIGNED NOT NULL DEFAULT 0,
    tray_add_count INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (dish_id, stat_date),
    KEY idx_dish_daily_stats_date (stat_date),
    CONSTRAINT fk_dish_daily_stats_dish
        FOREIGN KEY (dish_id) REFERENCES dishes (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ----------------------------------------------------------------------------
-- NHÓM D (GĐ 3): ingredients, custom_meals, custom_meal_ingredients, weekly_plans, articles, contributions, contribution_revisions
-- ----------------------------------------------------------------------------

CREATE TABLE ingredients (
    id                INT UNSIGNED              NOT NULL AUTO_INCREMENT,
    name_vi           VARCHAR(150)              NOT NULL,
    search_text       VARCHAR(255)              NOT NULL,
    unit_label        VARCHAR(60)               NOT NULL,
    unit_weight_g     SMALLINT UNSIGNED         NOT NULL,
    kcal              DECIMAL(6,1)              NOT NULL,
    carb_g            DECIMAL(6,1)              NOT NULL,
    protein_g         DECIMAL(6,1)              NOT NULL,
    fat_g             DECIMAL(6,1)              NOT NULL,
    free_sugar_g      DECIMAL(6,1)              NOT NULL,
    sodium_mg         SMALLINT UNSIGNED         NOT NULL,
    allergens_json    JSON                      NOT NULL DEFAULT (JSON_ARRAY()),
    allergen_verified TINYINT(1)                NOT NULL DEFAULT 0,
    source_ref        VARCHAR(255)              NOT NULL,
    status            ENUM('active','archived') NOT NULL DEFAULT 'active',
    updated_at        DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ingredients_status_search (status, search_text),
    CONSTRAINT chk_ingredients_weight CHECK (unit_weight_g > 0),
    CONSTRAINT chk_ingredients_nonneg CHECK (
        kcal >= 0 AND carb_g >= 0 AND protein_g >= 0 AND fat_g >= 0 AND free_sugar_g >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE custom_meals (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id            BIGINT UNSIGNED NOT NULL,
    name_vi            VARCHAR(150)    NOT NULL,
    total_kcal         DECIMAL(7,1)    NOT NULL DEFAULT 0.0,
    total_carb_g       DECIMAL(6,1)    NOT NULL DEFAULT 0.0,
    total_protein_g    DECIMAL(6,1)    NOT NULL DEFAULT 0.0,
    total_fat_g        DECIMAL(6,1)    NOT NULL DEFAULT 0.0,
    total_free_sugar_g DECIMAL(6,1)    NOT NULL DEFAULT 0.0,
    total_sodium_mg    INT UNSIGNED    NOT NULL DEFAULT 0,
    is_stale           TINYINT(1)      NOT NULL DEFAULT 0,
    created_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_custom_meals_user_created (user_id, created_at DESC),
    CONSTRAINT fk_custom_meals_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_custom_meals_nonneg CHECK (
        total_kcal >= 0 AND total_carb_g >= 0 AND total_protein_g >= 0
        AND total_fat_g >= 0 AND total_free_sugar_g >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE custom_meal_ingredients (
    custom_meal_id BIGINT UNSIGNED NOT NULL,
    ingredient_id  INT UNSIGNED    NOT NULL,
    quantity       DECIMAL(6,2)    NOT NULL,
    PRIMARY KEY (custom_meal_id, ingredient_id),
    KEY idx_cmi_ingredient (ingredient_id),
    CONSTRAINT fk_cmi_custom_meal
        FOREIGN KEY (custom_meal_id) REFERENCES custom_meals (id) ON DELETE CASCADE,
    CONSTRAINT fk_cmi_ingredient
        FOREIGN KEY (ingredient_id) REFERENCES ingredients (id) ON DELETE RESTRICT,
    CONSTRAINT chk_cmi_qty_pos CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE weekly_plans (
    id              BIGINT UNSIGNED                               NOT NULL AUTO_INCREMENT,
    user_id         BIGINT UNSIGNED                               NOT NULL,
    week_start_date DATE                                          NOT NULL,
    goal_snapshot   ENUM('lose_weight','maintain','gain_muscle')      NULL DEFAULT NULL,
    days_json       JSON                                          NOT NULL,
    version         INT UNSIGNED                                  NOT NULL DEFAULT 1,
    updated_at      DATETIME                                      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_weekly_plans_user_week (user_id, week_start_date),
    CONSTRAINT fk_weekly_plans_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE articles (
    id                    INT UNSIGNED              NOT NULL AUTO_INCREMENT,
    author_id             BIGINT UNSIGNED               NULL,
    slug                  VARCHAR(160)              NOT NULL,
    title                 VARCHAR(200)              NOT NULL,
    summary               VARCHAR(400)              NOT NULL,
    content_html          MEDIUMTEXT                NOT NULL,
    source_ref            VARCHAR(255)              NOT NULL,
    related_dish_ids_json JSON                      NOT NULL DEFAULT (JSON_ARRAY()),
    status                ENUM('draft','published') NOT NULL DEFAULT 'draft',
    published_at          DATETIME                      NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_articles_slug (slug),
    KEY idx_articles_status_pub (status, published_at DESC),
    CONSTRAINT fk_articles_author
        FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE contributions (
    id                BIGINT UNSIGNED                                              NOT NULL AUTO_INCREMENT,
    user_id           BIGINT UNSIGNED                                                  NULL,
    type              ENUM('new_dish','correction')                                NOT NULL,
    target_dish_id    INT UNSIGNED                                                     NULL,
    base_dish_version INT UNSIGNED                                                     NULL,
    payload_json      JSON                                                         NOT NULL,
    source_ref        VARCHAR(255)                                                 NOT NULL,
    status            ENUM('pending','needs_info','approved','rejected','withdrawn') NOT NULL DEFAULT 'pending',
    admin_note        VARCHAR(500)                                                     NULL,
    reviewed_by       BIGINT UNSIGNED                                                  NULL,
    created_at        DATETIME                                                     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at       DATETIME                                                         NULL,
    PRIMARY KEY (id),
    KEY idx_contributions_status_created (status, created_at ASC),
    KEY idx_contributions_user_created (user_id, created_at DESC),
    CONSTRAINT fk_contributions_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_contributions_target_dish
        FOREIGN KEY (target_dish_id) REFERENCES dishes (id) ON DELETE RESTRICT,
    CONSTRAINT fk_contributions_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_contributions_target_rule CHECK (
        (type = 'new_dish' AND target_dish_id IS NULL AND base_dish_version IS NULL)
        OR (type = 'correction' AND target_dish_id IS NOT NULL AND base_dish_version IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE contribution_revisions (
    id              BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
    contribution_id BIGINT UNSIGNED   NOT NULL,
    revision_no     SMALLINT UNSIGNED NOT NULL,
    payload_json    JSON              NOT NULL,
    source_ref      VARCHAR(255)      NOT NULL,
    submitted_by    BIGINT UNSIGNED       NULL,
    created_at      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contrib_rev (contribution_id, revision_no),
    CONSTRAINT fk_contrib_rev_contribution
        FOREIGN KEY (contribution_id) REFERENCES contributions (id) ON DELETE CASCADE,
    CONSTRAINT fk_contrib_rev_submitter
        FOREIGN KEY (submitted_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_contrib_rev_pos CHECK (revision_no >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- ============================================================================
-- PHẦN 2: DML (INSERT INTO - SEED DATA) — DỮ LIỆU MẪU KIỂM THỬ NGAY
-- Lưu ý tài khoản mẫu (mật khẩu đã băm bằng PHP 8.4 password_hash bcrypt cost 12):
--   1. Admin (active, verified):             admin@bepsangviet.local      / Admin@123456
--   2. User (active, verified, có consent):  an.nguyen@bepsangviet.local  / User@123456
--   3. User (active, verified, chưa consent):minh.tran@bepsangviet.local  / User@123456
--   4. User (active, chưa xác thực email):   linh.le@bepsangviet.local    / User@123456
--   (Role Guest truy cập công khai không cần dòng trong bảng users)
-- ============================================================================

-- 1. Phiên bản bộ dữ liệu
INSERT INTO dataset_meta (id, dataset_version) VALUES (1, 1);

-- 2. Tài khoản mẫu cho các Role & trạng thái
INSERT INTO users (id, email, email_verified_at, password_hash, auth_provider, google_id, full_name, birth_date, role, status, session_version, last_login_at) VALUES
(1, 'admin@bepsangviet.local',     '2026-12-01 08:00:00', '$2y$12$e0qolKkeuZxeHWACM1hZDO2aJgyuPYWmoWJrm/6BigqfTW0v7CrNW', 'local', NULL, 'Quản trị Bếp Sáng Việt', '1995-05-15', 'admin', 'active', 1, '2026-12-28 07:30:00'),
(2, 'an.nguyen@bepsangviet.local', '2026-12-10 09:00:00', '$2y$12$B0bl49utcxzdk45FkU/HlejrxunOe0TFjl2os5TWsPSWJ8bbLx3.q', 'local', NULL, 'Nguyễn Văn An',          '2000-08-20', 'user',  'active', 1, '2026-12-28 07:15:00'),
(3, 'minh.tran@bepsangviet.local', '2026-12-15 10:00:00', '$2y$12$B0bl49utcxzdk45FkU/HlejrxunOe0TFjl2os5TWsPSWJ8bbLx3.q', 'local', NULL, 'Trần Hoàng Minh',        '1998-03-10', 'user',  'active', 1, '2026-12-27 08:00:00'),
(4, 'linh.le@bepsangviet.local',   NULL,                  '$2y$12$B0bl49utcxzdk45FkU/HlejrxunOe0TFjl2os5TWsPSWJ8bbLx3.q', 'local', NULL, 'Lê Khánh Linh',          '2002-11-05', 'user',  'active', 1, NULL);

-- 3. Lịch sử đồng ý dữ liệu sức khỏe (chỉ User #2 đã đồng ý)
INSERT INTO user_consents (id, user_id, scope, policy_version, action, created_at) VALUES
(1, 2, 'health_data', '1.0', 'granted', '2026-12-10 09:05:00');

-- 4. Hồ sơ sức khỏe cho User #2 (Nam, 26 tuổi, 170cm, 68kg, nhẹ 1.375, giữ dáng 27% TDEE)
-- BMR = 10*68 + 6.25*170 - 5*26 + 5 = 1617.5 -> TDEE = 2224 -> Sáng 27% = 600 kcal
-- Macro 20/55/25: Protein 30g, Carb 83g, Fat 17g
INSERT INTO health_profiles (
    user_id, gender, height_cm, weight_kg, activity_level, goal,
    conditions_json, allergies_json, allergen_declared, default_prefs_json,
    rules_version, target_kcal, target_carb_g, target_protein_g, target_fat_g,
    max_free_sugar_g, max_sodium_mg
) VALUES (
    2, 'male', 170, 68.0, 'light', 'maintain',
    JSON_ARRAY('stomach'), JSON_ARRAY('peanut'), 1, JSON_ARRAY('less_broth', 'no_chili'),
    '1.0', 600, 83, 30, 17,
    10.0, 600
);

-- 5. Kho 8 món sáng Việt chuẩn hóa (sao chiếu từ Bảng thành phần thực phẩm VN - Viện Dinh dưỡng Quốc gia & USDA)
INSERT INTO dishes (
    id, slug, name_vi, name_en, search_text, category, dish_type, region,
    tags_json, serving_desc, serving_weight_g,
    kcal, carb_g, protein_g, fat_g, free_sugar_g, sodium_mg,
    gi_level, prep_minutes, allergens_json, allergen_verified, allergen_verified_at, allergen_verified_by,
    source_verified_at, caution_conditions_json, source_ref, image_url, status, version
) VALUES
(1, 'pho-bo-tai-chin', 'Phở bò tái chín', 'Vietnamese Beef Pho', 'pho bo tai chin',
 'noodles', 'soup', 'north', JSON_ARRAY('high_protein'),
 '1 tô chuẩn ~550g (180g bánh phở, 70g thịt bò tái chín, 300ml nước dùng)', 550,
 450.0, 54.0, 26.0, 14.0, 2.0, 1650,
 'medium', 10, JSON_ARRAY('fish', 'gluten'), 1, '2026-12-20 09:00:00', 1,
 '2026-12-20 09:00:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/pho-bo.png', 'published', 1),

(2, 'bun-bo-hue', 'Bún bò Huế', 'Hue Spicy Beef Noodle Soup', 'bun bo hue',
 'noodles', 'soup', 'central', JSON_ARRAY('high_protein'),
 '1 tô chuẩn ~600g (200g bún tươi, 70g thịt bò/giò, 330ml nước dùng sa tế mắm ruốc)', 600,
 520.0, 58.0, 27.0, 20.0, 3.0, 1850,
 'medium', 12, JSON_ARRAY('fish', 'crustacean_shellfish'), 1, '2026-12-20 09:05:00', 1,
 '2026-12-20 09:05:00', JSON_ARRAY('stomach_spicy', 'hypertension_fermented'),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/bun-bo-hue.png', 'published', 1),

(3, 'banh-mi-op-la-thit', 'Bánh mì trứng ốp la thịt nguội', 'Banh Mi with Fried Egg & Cold Cuts', 'banh mi op la thit trung nguoi',
 'bread-rice', 'dry', 'nationwide', JSON_ARRAY('high_protein'),
 '1 ổ chuẩn ~220g (1 ổ bánh mì 100g, 1 trứng gà, 35g thịt nguội/chả, dưa leo, đồ chua)', 220,
 460.0, 48.0, 21.0, 20.0, 4.0, 780,
 'high', 8, JSON_ARRAY('gluten', 'egg', 'soy'), 1, '2026-12-20 09:10:00', 1,
 '2026-12-20 09:10:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/banh-mi.png', 'published', 1),

(4, 'xoi-xeo-ga-xe', 'Xôi xéo gà xé', 'Sticky Rice with Mung Bean & Shredded Chicken', 'xoi xeo ga xe',
 'bread-rice', 'dry', 'north', JSON_ARRAY('high_protein', 'low_sugar'),
 '1 phần chuẩn ~250g (150g xôi nếp, 40g đậu xanh đồ, 50g thịt ức gà xé, 10g hành phi)', 250,
 490.0, 64.0, 22.0, 16.0, 1.5, 520,
 'high', 5, JSON_ARRAY('soy'), 1, '2026-12-20 09:15:00', 1,
 '2026-12-20 09:15:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/xoi-xeo.png', 'published', 1),

(5, 'mi-quang-tom-thit', 'Mì Quảng tôm thịt', 'Quang Style Noodles with Shrimp & Pork', 'mi quang tom thit',
 'noodles', 'dry', 'central', JSON_ARRAY('high_protein'),
 '1 tô chuẩn ~420g (160g sợi mì Quảng, 40g tôm, 40g thịt heo, 15g đậu phộng rang, nước nhưn)', 420,
 470.0, 52.0, 25.0, 18.0, 2.5, 1120,
 'medium', 12, JSON_ARRAY('fish', 'crustacean_shellfish', 'peanut'), 1, '2026-12-20 09:20:00', 1,
 '2026-12-20 09:20:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/mi-quang.png', 'published', 1),

(6, 'ca-phe-sua-da', 'Cà phê sữa đá phin', 'Vietnamese Iced Coffee with Condensed Milk', 'ca phe sua da phin',
 'drinks', 'drink', 'south', JSON_ARRAY('caffeine'),
 '1 ly chuẩn ~220ml (50ml cà phê phin đậm, 40g sữa đặc có đường, đá viên)', 220,
 195.0, 29.0, 3.5, 7.0, 24.0, 65,
 'high', 5, JSON_ARRAY('dairy_lactose'), 1, '2026-12-20 09:25:00', 1,
 '2026-12-20 09:25:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam & Nhãn dinh dưỡng sữa đặc chuẩn', 'assets/img/ca-phe-sua.png', 'published', 1),

(7, 'sua-dau-nanh-it-duong', 'Sữa đậu nành ít đường', 'Low-Sugar Soy Milk', 'sua dau nanh it duong',
 'drinks', 'drink', 'nationwide', JSON_ARRAY('stomach_friendly', 'light', 'low_sugar'),
 '1 ly chuẩn ~250ml (sữa đậu nành nấu nguyên chất, 5g đường mía)', 250,
 115.0, 11.0, 8.5, 4.0, 5.0, 45,
 'low', 3, JSON_ARRAY('soy'), 1, '2026-12-20 09:30:00', 1,
 '2026-12-20 09:30:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/sua-dau-nanh.png', 'published', 1),

(8, 'chao-thit-bam-trung', 'Cháo thịt bằm trứng', 'Minced Pork & Egg Congee', 'chao thit bam trung',
 'bread-rice', 'soup', 'nationwide', JSON_ARRAY('stomach_friendly', 'light', 'high_protein', 'low_sugar'),
 '1 tô chuẩn ~450g (350g cháo trắng ninh nhừ, 50g thịt nạc bằm, 1 trứng gà, hành ngò)', 450,
 360.0, 42.0, 22.0, 11.0, 1.0, 540,
 'medium', 8, JSON_ARRAY('fish', 'egg'), 1, '2026-12-20 09:35:00', 1,
 '2026-12-20 09:35:00', JSON_ARRAY(),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'assets/img/chao-thit-bam.png', 'published', 1);

-- 6. Bộ tùy biến thực tế (gồm loại trừ nhóm, cộng dị ứng, gỡ nguyên nhân định tính, giảm Natri từ nước dùng)
INSERT INTO dish_modifiers (
    id, dish_id, code, group_code, is_exclusive, label_vi, label_en, pref_key,
    delta_kcal, delta_carb_g, delta_protein_g, delta_fat_g, delta_free_sugar_g, delta_sodium_mg,
    add_allergens_json, remove_conditions_json, is_healthy_tip, status
) VALUES
-- Phở bò (dish_id = 1)
(1,  1, 'less_noodle', 'noodle_portion', 1, 'Ít bánh phở (giảm 1/3)',  'Less noodles',         'less_carb',  -85.0, -18.0, -2.0,  0.0,  0.0,    0, JSON_ARRAY(),      JSON_ARRAY(),                1, 'active'),
(2,  1, 'more_noodle', 'noodle_portion', 1, 'Thêm bánh phở',            'Extra noodles',        NULL,          90.0,  20.0,  2.0,  0.0,  0.0,    0, JSON_ARRAY(),      JSON_ARRAY(),                0, 'active'),
(3,  1, 'no_broth',    NULL,             0, 'Không húp hết nước dùng',  'Leave most broth',     'less_broth', -35.0,  -2.0, -1.0, -2.5, -0.5, -750, JSON_ARRAY(),      JSON_ARRAY(),                1, 'active'),
(4,  1, 'add_egg',     NULL,             0, 'Thêm 1 trứng chần',        'Add poached egg',      NULL,          75.0,   0.5,  6.5,  5.0,  0.0,   70, JSON_ARRAY('egg'), JSON_ARRAY(),                1, 'active'),
-- Bún bò Huế (dish_id = 2)
(5,  2, 'no_chili',    NULL,             0, 'Không sa tế ớt cay',       'No spicy chili oil',   'no_chili',   -45.0,  -1.0,  0.0, -4.5,  0.0,  -90, JSON_ARRAY(),      JSON_ARRAY('stomach_spicy'), 1, 'active'),
(6,  2, 'no_broth',    NULL,             0, 'Không húp hết nước dùng',  'Leave most broth',     'less_broth', -40.0,  -2.0, -1.0, -3.0, -0.5, -820, JSON_ARRAY(),      JSON_ARRAY(),                1, 'active'),
-- Bánh mì (dish_id = 3)
(7,  3, 'no_mayo',     NULL,             0, 'Không bơ/sốt mayonnaise',  'No butter/mayo',       'less_fat',   -80.0,   0.0,  0.0, -9.0,  0.0,  -60, JSON_ARRAY(),      JSON_ARRAY(),                1, 'active'),
(8,  3, 'add_egg',     NULL,             0, 'Thêm 1 trứng ốp la',       'Add 1 fried egg',      NULL,          90.0,   0.5,  6.5,  6.5,  0.0,   90, JSON_ARRAY('egg'), JSON_ARRAY(),                1, 'active'),
-- Xôi xéo (dish_id = 4)
(9,  4, 'less_rice',   'rice_portion',   1, 'Ít xôi (giảm 1/3)',        'Less sticky rice',     'less_carb',  -95.0, -21.0, -2.0,  0.0,  0.0,    0, JSON_ARRAY(),      JSON_ARRAY(),                1, 'active'),
-- Mì Quảng (dish_id = 5)
(10, 5, 'no_peanut',   NULL,             0, 'Yêu cầu bỏ đậu phộng',     'No peanuts (note cross-contact)', NULL, -85.0, -2.5, -3.5, -7.0, 0.0, -10, JSON_ARRAY(),   JSON_ARRAY(),                0, 'active'),
-- Cà phê sữa đá (dish_id = 6)
(11, 6, 'less_milk',   'sweetness',      1, 'Ít sữa đặc (giảm 1/2)',    'Half condensed milk',  'less_sugar', -65.0, -11.0, -1.5, -2.0, -11.0, -25, JSON_ARRAY(),    JSON_ARRAY(),                1, 'active'),
(12, 6, 'no_milk',     'sweetness',      1, 'Đổi sang cà phê đen ít đường', 'Black coffee low sugar', NULL,  -150.0, -23.0, -3.0, -7.0, -19.0, -60, JSON_ARRAY(),    JSON_ARRAY(),                1, 'active');

-- 7. Quy tắc Smart Swap (đủ 6 trigger: sodium, sugar, kcal, protein, condition, allergen; Composite FK hợp lệ)
INSERT INTO smart_swaps (id, source_dish_id, trigger_metric, condition_code, target_dish_id, target_modifier_id, reason_vi, priority, status) VALUES
(1, 1, 'sodium',    NULL,      NULL, 3,  'Để lại phần lớn nước dùng giúp giảm ngay ~750mg Natri mà vẫn giữ trọn đạm thịt bò.', 1, 'active'),
(2, 2, 'sodium',    NULL,      NULL, 6,  'Không húp hết nước dùng giảm ~820mg Natri, an toàn hơn cho huyết áp.',               1, 'active'),
(3, 2, 'condition', 'stomach', NULL, 5,  'Bỏ sa tế ớt cay giúp loại bỏ tác nhân kích ứng dạ dày ngay lập tức.',                 1, 'active'),
(4, 6, 'sugar',     NULL,      NULL, 11, 'Giảm một nửa sữa đặc giúp cắt 11g đường tự do, giảm buồn ngủ giữa buổi.',            1, 'active'),
(5, 6, 'sugar',     NULL,      7,    NULL, 'Đổi sang sữa đậu nành ít đường giúp giảm 19g đường tự do và thêm 5g đạm thực vật.', 2, 'active'),
(6, 8, 'protein',   NULL,      1,    NULL, 'Phở bò tái chín giàu đạm hơn nếu bạn cần bổ sung thêm Protein buổi sáng.',          3, 'active'),
(7, 5, 'allergen',  NULL,      8,    NULL, 'Cháo thịt bằm trứng đã xác minh không chứa đậu phộng hay hải sản giáp xác.',         1, 'active');

-- 8. Câu chuyện 4 bước cho Phở bò (GĐ 2)
INSERT INTO dish_stories (id, dish_id, chapter_no, label, title, body, image_url) VALUES
(1, 1, 1, 'Chương 1: Năng lượng gốc',  '450 kcal vừa vặn cho một buổi sáng', 'Một tô phở bò tái chín tiêu chuẩn cung cấp khoảng 450 kcal với 26g Protein từ thịt bò và 54g Carb từ bánh phở tươi.', 'assets/img/pho-bo.png'),
(2, 1, 2, 'Chương 2: Điểm cần lưu ý',  'Natri ẩn trong nước dùng hầm đậm',   'Phần lớn lượng Natri (~1.650mg) tập trung trong nước dùng nêm nước mắm và gia vị. Nếu uống cạn nước, lượng muối vượt gấp đôi ngưỡng bữa sáng.', 'assets/img/pho-bo.png'),
(3, 1, 3, 'Chương 3: Cách gọi thông minh', '2 mẹo giúp tô phở cân bằng hơn', 'Gọi "ít bánh phở" khi cần kiểm soát đường huyết/giảm cân và "không húp hết nước dùng" để giảm ngay ~750mg Natri thực nạp.', 'assets/img/pho-bo.png'),
(4, 1, 4, 'Chương 4: Ghép đồ uống',    'Ưu tiên trà đá hoặc sữa đậu nành ít đường', 'Tránh ghép thêm cà phê sữa đặc 24g đường tự do sau tô phở để không bị mệt mỏi, buồn ngủ lúc 10 giờ sáng.', 'assets/img/pho-bo.png');

-- 9. Thống kê ẩn danh theo ngày
INSERT INTO dish_daily_stats (dish_id, stat_date, view_count, tray_add_count) VALUES
(1, '2026-12-28', 42, 18),
(3, '2026-12-28', 35, 14),
(6, '2026-12-28', 29, 11);

-- 10. Nhật ký bữa sáng mẫu:
--     - User #2 (có consent): ngày 2026-12-27 đã ghi kèm điểm & cảm giác; ngày 2026-12-26 là Bỏ bữa (skipped)
--     - User #3 (chưa consent): target_snapshot_json = NULL, balance_score = NULL, after_feeling = NULL, note = NULL
INSERT INTO daily_logs (
    id, user_id, log_date, status, client_request_id, version,
    items_snapshot_json, target_snapshot_json,
    total_kcal, total_carb_g, total_protein_g, total_fat_g, total_free_sugar_g, total_sodium_mg,
    balance_score, after_feeling, note
) VALUES
(1, 2, '2026-12-27', 'logged', '11111111-1111-4111-8111-111111111111', 1,
 JSON_ARRAY(
     JSON_OBJECT(
         'source_type','dish','dish_id',1,'dish_version',1,'name_vi','Phở bò tái chín','qty',1,
         'modifier_ids',JSON_ARRAY(3),'modifier_labels',JSON_ARRAY('Không húp hết nước dùng'),
         'kcal',415.0,'carb_g',52.0,'protein_g',25.0,'fat_g',11.5,'free_sugar_g',1.5,'sodium_mg',900
     )
 ),
 JSON_OBJECT('rules_version','1.0','goal','maintain','target_kcal',600,'target_protein_g',30,'target_carb_g',83,'target_fat_g',17,'max_free_sugar_g',10.0,'max_sodium_mg',600),
 415.0, 52.0, 25.0, 11.5, 1.5, 900,
 90, 'energized', 'Ăn ít nước dùng thấy nhẹ bụng, tỉnh táo tới trưa'),

(2, 2, '2026-12-26', 'skipped', '22222222-2222-4222-8222-222222222222', 1,
 JSON_ARRAY(), NULL,
 0.0, 0.0, 0.0, 0.0, 0.0, 0,
 NULL, NULL, 'Họp sớm không kịp ăn sáng'),

(3, 3, '2026-12-27', 'logged', '33333333-3333-4333-8333-333333333333', 1,
 JSON_ARRAY(
     JSON_OBJECT(
         'source_type','dish','dish_id',3,'dish_version',1,'name_vi','Bánh mì trứng ốp la thịt nguội','qty',1,
         'modifier_ids',JSON_ARRAY(7),'modifier_labels',JSON_ARRAY('Không bơ/sốt mayonnaise'),
         'kcal',380.0,'carb_g',48.0,'protein_g',21.0,'fat_g',11.0,'free_sugar_g',4.0,'sodium_mg',720
     )
 ),
 NULL,
 380.0, 48.0, 21.0, 11.0, 4.0, 720,
 NULL, NULL, NULL);

-- 11. Bữa sáng mẫu (Presets - GĐ 2)
INSERT INTO meal_presets (id, user_id, title, items_snapshot_json, total_kcal, balance_score) VALUES
(1, 2, 'Combo Phở sáng ít muối + Sữa đậu nành',
 JSON_OBJECT(
     'dataset_version', 1,
     'items', JSON_ARRAY(
         JSON_OBJECT('source_type','dish','dish_id',1,'qty',1,'modifier_ids',JSON_ARRAY(3),'name_vi','Phở bò tái chín'),
         JSON_OBJECT('source_type','dish','dish_id',7,'qty',1,'modifier_ids',JSON_ARRAY(),'name_vi','Sữa đậu nành ít đường')
     )
 ),
 530.0, 88);

-- 12. Kho nguyên liệu chuẩn (GĐ 3 — hỗ trợ đa dị ứng allergens_json)
INSERT INTO ingredients (id, name_vi, search_text, unit_label, unit_weight_g, kcal, carb_g, protein_g, fat_g, free_sugar_g, sodium_mg, allergens_json, allergen_verified, source_ref, status) VALUES
(1, 'Bánh mì ổ không nhân',      'banh mi o khong nhan',    '1 ổ nhỏ',    80, 210.0, 42.0, 7.0, 1.5, 2.0, 360, JSON_ARRAY('gluten', 'egg', 'dairy_lactose', 'sesame'), 1, 'Bảng thành phần thực phẩm Việt Nam', 'active'),
(2, 'Trứng gà ta ốp la',         'trung ga ta op la',       '1 quả',      55,  90.0,  0.5, 6.5, 6.5, 0.0,  70, JSON_ARRAY('egg'),                                       1, 'Bảng thành phần thực phẩm Việt Nam', 'active'),
(3, 'Ức gà luộc xé',             'uc ga luoc xe',           '100g',      100, 165.0,  0.0, 31.0, 3.6, 0.0, 75, JSON_ARRAY(),                                            1, 'Bảng thành phần thực phẩm Việt Nam', 'active'),
(4, 'Dưa leo + cà chua tươi',    'dua leo ca chua tuoi',    '1 phần',     80,  15.0,  3.2, 0.7, 0.1, 0.0,   5, JSON_ARRAY(),                                            1, 'Bảng thành phần thực phẩm Việt Nam', 'active'),
(5, 'Sữa đặc có đường',          'sua dac co duong',        '1 muỗng canh',20, 65.0, 11.0, 1.6, 1.8, 10.5, 25, JSON_ARRAY('dairy_lactose'),                             1, 'Nhãn dinh dưỡng sữa đặc chuẩn',       'active'),
(6, 'Khoai lang luộc',           'khoai lang luoc',         '1 củ vừa',  150, 130.0, 30.0, 2.4, 0.2, 0.0,  40, JSON_ARRAY(),                                            1, 'Bảng thành phần thực phẩm Việt Nam', 'active');

-- 13. Món tự ghép mẫu (GĐ 3)
INSERT INTO custom_meals (id, user_id, name_vi, total_kcal, total_carb_g, total_protein_g, total_fat_g, total_free_sugar_g, total_sodium_mg, is_stale) VALUES
(1, 2, 'Bánh mì 2 trứng ốp la rau tươi', 405.0, 46.2, 20.7, 14.6, 2.0, 505, 0);

INSERT INTO custom_meal_ingredients (custom_meal_id, ingredient_id, quantity) VALUES
(1, 1, 1.00),
(1, 2, 2.00),
(1, 4, 1.00);

-- 14. Thực đơn 7 ngày mẫu (GĐ 3)
INSERT INTO weekly_plans (id, user_id, week_start_date, goal_snapshot, days_json, version) VALUES
(1, 2, '2026-12-28', 'maintain',
 JSON_ARRAY(
     JSON_OBJECT('day','mon','dish_id',1,'modifier_ids',JSON_ARRAY(3),'locked',true),
     JSON_OBJECT('day','tue','dish_id',8,'modifier_ids',JSON_ARRAY(),'locked',false),
     JSON_OBJECT('day','wed','dish_id',3,'modifier_ids',JSON_ARRAY(7),'locked',false),
     JSON_OBJECT('day','thu','dish_id',4,'modifier_ids',JSON_ARRAY(9),'locked',false),
     JSON_OBJECT('day','fri','dish_id',1,'modifier_ids',JSON_ARRAY(1,3),'locked',false),
     JSON_OBJECT('day','sat','dish_id',8,'modifier_ids',JSON_ARRAY(),'locked',false),
     JSON_OBJECT('day','sun','dish_id',3,'modifier_ids',JSON_ARRAY(7,8),'locked',false)
 ), 1);

-- 15. Bài viết kiến thức mẫu (GĐ 3)
INSERT INTO articles (id, author_id, slug, title, summary, content_html, source_ref, related_dish_ids_json, status, published_at) VALUES
(1, 1, 'duong-an-trong-ca-phe-sua-da-buoi-sang',
 'Đường ẩn trong ly cà phê sữa đá buổi sáng và cảm giác buồn ngủ lúc 10 giờ',
 'Một ly cà phê sữa đá truyền thống có thể chứa tới 24g đường tự do — vượt xa ngưỡng khuyến nghị cho cả bữa sáng.',
 '<p>Nhiều người đi làm có thói quen uống một ly cà phê sữa đá phin kèm bữa sáng nhẹ. Tuy nhiên, 40g sữa đặc có đường đã chứa khoảng 24g đường tự do.</p><p>Bạn có thể chọn tùy biến giảm một nửa sữa đặc hoặc đổi sang sữa đậu nành ít đường để giữ đường huyết ổn định hơn.</p>',
 'WHO Guideline: Sugars intake for adults and children & Viện Dinh dưỡng Quốc gia',
 JSON_ARRAY(6, 7), 'published', '2026-12-25 08:00:00');

-- 16. Đóng góp cộng đồng & lịch sử revision mẫu (GĐ 3)
INSERT INTO contributions (id, user_id, type, target_dish_id, base_dish_version, payload_json, source_ref, status, admin_note, reviewed_by) VALUES
(1, 2, 'correction', 1, 1,
 JSON_OBJECT('sodium_mg', 1600, 'note', 'Đề xuất làm tròn Natri 1 tô phở tiêu chuẩn về 1600mg theo khẩu phần 300ml nước dùng'),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 'pending', NULL, NULL);

INSERT INTO contribution_revisions (id, contribution_id, revision_no, payload_json, source_ref, submitted_by) VALUES
(1, 1, 1,
 JSON_OBJECT('sodium_mg', 1600, 'note', 'Đề xuất làm tròn Natri 1 tô phở tiêu chuẩn về 1600mg theo khẩu phần 300ml nước dùng'),
 'Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)', 2);

-- 17. Nhật ký kiểm toán Admin mẫu (ẩn email người dùng)
INSERT INTO admin_audit_logs (id, admin_id, entity_type, entity_id, action, before_json, after_json) VALUES
(1, 1, 'dish', 1, 'verify_allergen', JSON_OBJECT('allergen_verified', 0), JSON_OBJECT('allergen_verified', 1, 'reason', 'Đối chiếu xong danh mục thành phần Phở bò'));
