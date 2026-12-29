-- Migration 001: Bộ dữ liệu món sáng, tùy biến & Smart Swap (Mốc 1A)
-- Target: MySQL 8.4 LTS+ | Engine: InnoDB | Charset: utf8mb4

CREATE TABLE dataset_meta (
    id              TINYINT UNSIGNED NOT NULL DEFAULT 1,
    dataset_version INT UNSIGNED     NOT NULL DEFAULT 1,
    updated_at      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT chk_dataset_meta_singleton CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO dataset_meta (id, dataset_version) VALUES (1, 1);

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
