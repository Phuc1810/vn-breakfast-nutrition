# THIẾT KẾ CƠ SỞ DỮ LIỆU VẬT LÝ (DATABASE DESIGN)
# Dự án: Trợ Lý Dinh Dưỡng & Kiểm Soát Bữa Sáng Việt

> **Tài liệu gốc:** [PROJECT_SPEC.md](file:///d:/Lap_trinh_web/Nhap_mon_web/Thực%20hành/Doan_Bootstrap/PROJECT_SPEC.md)  
> **Hệ quản trị CSDL:** **MySQL 8.4 LTS** (Engine `InnoDB`, Charset `utf8mb4`, Collation `utf8mb4_0900_ai_ci`)  
> **Quy mô:** **21 bảng chuẩn hóa**, tổ chức thành **4 file Migration đánh số phiên bản** khớp lộ trình **Mốc 1A → Mốc 1B → Giai đoạn 2 → Giai đoạn 3**.  
> **Múi giờ chuẩn:** Cố định `Asia/Ho_Chi_Minh` (`+07:00`) cho cả PHP 8.4 và kết nối PDO MySQL.

---

## Mục lục
1. [Quy ước thiết kế & Cấu hình MySQL 8.4 LTS](#1-quy-ước-thiết-kế--cấu-hình-mysql-84-lts)
2. [Sơ đồ thực thể liên kết (ERD) & Bản đồ phân bổ 4 Migration](#2-sơ-đồ-thực-thể-liên-kết-erd--bản-đồ-phân-bổ-4-migration)
3. [Từ điển dữ liệu chi tiết 21 bảng (Physical Data Dictionary)](#3-từ-điển-dữ-liệu-chi-tiết-21-bảng-physical-data-dictionary)
4. [Chuẩn cấu trúc JSON (JSON Payload Contracts)](#4-chuẩn-cấu-trúc-json-json-payload-contracts)
5. [Mã SQL Migration chuẩn MySQL 8.4 LTS (`001` → `004`)](#5-mã-sql-migration-chuẩn-mysql-84-lts-001--004)
6. [Chiến lược Index, Truy vấn trọng yếu & Chống Race Condition](#6-chiến-lược-index-truy-vấn-trọng-yếu--chống-race-condition)
7. [Quy trình Xóa tài khoản, Sao lưu & Khôi phục an toàn](#7-quy-trình-xóa-tài-khoản-sao-lưu--khôi-phục-an-toàn)

---

## 1. Quy ước thiết kế & Cấu hình MySQL 8.4 LTS

### 1.1. Cấu hình bắt buộc tại kết nối PDO (`config/database.php`)
```sql
SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET time_zone = '+07:00';
SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
```
- **PDO Options bắt buộc:** `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, `PDO::ATTR_EMULATE_PREPARES => false`.
- **Quy tắc bắt buộc khi dùng PDO MySQL (`EMULATE_PREPARES = false`):**
  1. **Không lặp tên named placeholder** trong cùng 1 câu SQL (VD dùng `:window_sec_1`, `:window_sec_2` thay vì lặp `:window_sec`, tránh lỗi `SQLSTATE[HY093]`).
  2. **Ép kiểu số tường minh tại Model:** PDO MySQL trả các cột `DECIMAL` dưới dạng chuỗi (`string`). Mọi Model (`Dish`, `DailyLog`, `HealthProfile`, `Ingredient`...) bắt buộc ép `(float)` cho cột `DECIMAL` và `(int)` cho cột `INT`/`TINYINT` trước khi xuất JSON sang JS (tránh lỗi cộng nối chuỗi trong `nutrition-engine.js`).

### 1.2. Quy ước kiểu dữ liệu & Ràng buộc
| Hạng mục | Quy ước chuẩn | Lý do kỹ thuật |
|---|---|---|
| **Tên bảng & cột** | `snake_case`, tên bảng số nhiều (`users`, `dishes`...) | Đồng bộ 1:1 giữa MySQL, PHP Model, JSON API và Alpine.js. |
| **Khóa chính (`id`)** | `BIGINT UNSIGNED AUTO_INCREMENT` (trừ bảng nhỏ dùng `INT UNSIGNED` / `TINYINT UNSIGNED`) | Tránh tràn số dài hạn cho bảng log/audit/token; `dataset_meta` dùng `TINYINT UNSIGNED` cố định `= 1`. |
| **Chỉ số dinh dưỡng gốc** | `DECIMAL(6,1)` (`kcal`, `carb_g`, `protein_g`, `fat_g`, `free_sugar_g`) và `SMALLINT UNSIGNED` (`sodium_mg`); tổng bữa dùng `DECIMAL(7,1)` & `INT UNSIGNED` | Không bị sai số dấu phẩy động (`FLOAT/DOUBLE`), hỗ trợ số lẻ 1 chữ số thập phân (VD `461.8 kcal`, `6.5 g`) khớp giữa PHP & JS. |
| **Biến động tùy biến (`delta_*`)** | `DECIMAL(6,1)` **có dấu** và `SMALLINT` **có dấu** (`delta_sodium_mg`) | Cho phép giá trị âm (VD *"Không húp nước dùng"* `-750 mg`, *"Ít sữa đặc"* `-8.0 g`). |
| **Thời gian** | `DATETIME` (không dùng `TIMESTAMP`); ngày lịch dùng `DATE` | Tránh giới hạn năm 2038 và tránh chuyển đổi múi giờ ngầm của `TIMESTAMP`. |
| **Collation riêng** | `email` dùng `utf8mb4_0900_ai_ci` (không phân biệt hoa/thường); `token_hash`, `client_request_id` dùng `ascii_bin` | Chặn đăng ký trùng `User@a.com` và `user@a.com`; tối ưu tốc độ so khớp hash & UUID. |
| **Giá trị mặc định JSON** | Dùng cú pháp biểu thức MySQL 8.4: `DEFAULT (JSON_ARRAY())` / `DEFAULT (JSON_OBJECT())` | Hợp lệ chuẩn MySQL 8.0.13+ / 8.4 LTS (cú pháp literal `DEFAULT '[]'` bị lỗi trong MySQL). |
| **Tương thích `CHECK` + `FK`** | Mọi cột FK có mặt trong `CHECK` (`smart_swaps.target_*`, `contributions.target_dish_id`) đều dùng `ON DELETE RESTRICT` | MySQL 8.4 cấm `CHECK` trên cột FK có hành động `SET NULL`/`CASCADE`. Vì `dishes` và `dish_modifiers` chỉ xóa mềm (`archived`), `ON DELETE RESTRICT` là hoàn toàn khớp nghiệp vụ. |
| **Xóa mềm vs Xóa cứng** | `dishes`, `dish_modifiers`, `ingredients` **chỉ xóa mềm (`archived`)**; dữ liệu riêng của `User` dùng `ON DELETE CASCADE`; tham chiếu cộng đồng/quản trị dùng `NULLABLE` + **`ON DELETE SET NULL`** | Đảm bảo không hỏng lịch sử `daily_logs` và xóa tài khoản `User` không bao giờ vướng lỗi khóa ngoại. |

---

## 2. Sơ đồ thực thể liên kết (ERD) & Bản đồ phân bổ 4 Migration

### 2.1. Sơ đồ ERD tổng thể (21 bảng)
```mermaid
erDiagram
    dataset_meta {
        tinyint id PK
        int dataset_version
        datetime updated_at
    }
    rate_limits {
        varchar rate_key PK
        datetime window_start
        int hit_count
        datetime expires_at
    }

    users ||--o| health_profiles : "1-1 profile"
    users ||--o{ user_consents : "1-N consent_history"
    users ||--o{ auth_tokens : "1-N tokens"
    users ||--o{ daily_logs : "1-N logs"
    users ||--o{ meal_presets : "1-N presets"
    users ||--o{ custom_meals : "1-N custom_meals"
    users ||--o{ weekly_plans : "1-N weekly_plans"
    users ||--o{ articles : "1-N author (SET NULL)"
    users ||--o{ contributions : "1-N submitter/reviewer (SET NULL)"
    users ||--o{ contribution_revisions : "1-N reviser (SET NULL)"
    users ||--o{ admin_audit_logs : "1-N actor (SET NULL)"

    dishes ||--o{ dish_modifiers : "1-N modifiers"
    dishes ||--o{ smart_swaps : "1-N source_dish"
    dishes ||--o{ smart_swaps : "0-N target_dish"
    dish_modifiers ||--o{ smart_swaps : "0-N target_modifier"
    dishes ||--o{ dish_stories : "1-4 chapters"
    dishes ||--o{ dish_daily_stats : "1-N daily_stats"
    dishes ||--o{ contributions : "0-N correction_target"

    contributions ||--o{ contribution_revisions : "1-N revisions"

    custom_meals ||--o{ custom_meal_ingredients : "1-N lines"
    ingredients ||--o{ custom_meal_ingredients : "1-N used_in (RESTRICT)"
```

### 2.2. Bản đồ phân bổ 21 bảng vào 4 file Migration
*(Mọi khóa ngoại chỉ trỏ tới bảng cùng file hoặc file có số thứ tự nhỏ hơn — đảm bảo chạy tuần tự từ `001` → `004` không lỗi phụ thuộc.)*

| File Migration | Mốc áp dụng | Số bảng | Danh sách bảng |
|---|---|---:|---|
| **`001_create_dataset_and_dishes.sql`** | **Mốc 1A** *(chạy độc lập chưa cần tài khoản)* | **4** | `dataset_meta`, `dishes`, `dish_modifiers`, `smart_swaps` |
| **`002_create_users_auth_consents.sql`** | **Mốc 1B** *(Tài khoản, Phiên, Đồng ý & Rate Limit)* | **5** | `users`, `user_consents`, `health_profiles`, `auth_tokens`, `rate_limits` |
| **`003_create_logs_stats_audit.sql`** | **Mốc 1B & GĐ 2** *(Nhật ký, Audit, Preset, Story, Thống kê)* | **5** | `daily_logs`, `admin_audit_logs`, `meal_presets`, `dish_stories`, `dish_daily_stats` |
| **`004_create_community_and_plans.sql`** | **GĐ 3** *(Nguyên liệu, Tự ghép, Lịch 7 ngày, Kiến thức, Đóng góp)* | **7** | `ingredients`, `custom_meals`, `custom_meal_ingredients`, `weekly_plans`, `articles`, `contributions`, `contribution_revisions` |
| **Tổng cộng** | | **21** | **Khớp 100% `PROJECT_SPEC.md` §7** |

---

## 3. Từ điển dữ liệu chi tiết 21 bảng (Physical Data Dictionary)

### Nhóm A — Migration `001_create_dataset_and_dishes.sql` (Mốc 1A)

#### Bảng 1: `dataset_meta` (Phiên bản bộ dữ liệu công khai)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `TINYINT UNSIGNED` | NO | `1` | `PRIMARY KEY`, `CHECK (id = 1)` — bảng đơn dòng (singleton) |
| `dataset_version` | `INT UNSIGNED` | NO | `1` | Tăng `+1` mỗi khi Admin sửa `dishes`, `dish_modifiers`, `smart_swaps`; Client kiểm tra mỗi lần tải trang |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` |

#### Bảng 2: `dishes` (Kho món sáng chuẩn hóa)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `slug` | `VARCHAR(140)` | NO | — | `UNIQUE` — URL SEO `/menus/{slug}` |
| `name_vi` | `VARCHAR(150)` | NO | — | Tên hiển thị tiếng Việt |
| `name_en` | `VARCHAR(150)` | YES | `NULL` | Tên tiếng Anh tham khảo |
| `search_text` | `VARCHAR(255)` | NO | — | Tên bỏ dấu + `đ -> d` viết thường để tìm không dấu & chống trùng đóng góp; `INDEX` |
| `category` | `ENUM('noodles','bread-rice','drinks')` | NO | — | Nhóm danh mục tầng 1 |
| `dish_type` | `ENUM('soup','dry','drink')` | NO | — | Phân loại món nước / món khô / đồ uống (dùng cho quy tắc `caffeine` bụng rỗng & Thực đơn 7 ngày) |
| `region` | `ENUM('north','central','south','nationwide')` | NO | `'nationwide'` | Vùng miền |
| `tags_json` | `JSON` | NO | `(JSON_ARRAY())` | Tag lọc nhanh (`stomach_friendly`, `light`, `high_protein`, `low_sugar`, **`caffeine`**...) |
| `serving_desc` | `VARCHAR(255)` | NO | — | Mô tả khẩu phần chuẩn *(sửa cột này tự hạ `allergen_verified = 0`)* |
| `serving_weight_g` | `SMALLINT UNSIGNED` | NO | — | `CHECK (serving_weight_g > 0)` *(sửa cột này tự hạ `allergen_verified = 0`)* |
| `kcal` | `DECIMAL(6,1)` | NO | — | `CHECK (kcal >= 0)` |
| `carb_g` | `DECIMAL(6,1)` | NO | — | `CHECK (carb_g >= 0)` |
| `protein_g` | `DECIMAL(6,1)` | NO | — | `CHECK (protein_g >= 0)` |
| `fat_g` | `DECIMAL(6,1)` | NO | — | `CHECK (fat_g >= 0)` |
| `free_sugar_g` | `DECIMAL(6,1)` | NO | — | Đường tự do (`CHECK (free_sugar_g >= 0)`) |
| `sodium_mg` | `SMALLINT UNSIGNED` | NO | — | Natri (mg) |
| `gi_level` | `ENUM('low','medium','high')` | NO | `'medium'` | Chỉ số đường huyết ở cấp món (**nguồn duy nhất** suy cảnh báo Vàng `prediabetes` GI cao; không lưu trùng trong `caution_conditions_json`) |
| `prep_minutes` | `TINYINT UNSIGNED` | NO | `10` | Thời gian chuẩn bị/ăn ước tính |
| `allergens_json` | `JSON` | NO | `(JSON_ARRAY())` | Danh sách mã trong bộ **11 mã Dị ứng & Không dung nạp chuẩn** *(sửa cột này tự hạ `allergen_verified = 0`)* |
| `allergen_verified` | `TINYINT(1)` | NO | `0` | Chỉ Admin bật `1` qua thao tác xác nhận riêng có ghi audit |
| `allergen_verified_at` | `DATETIME` | YES | `NULL` | Thời điểm xác minh dị ứng gần nhất (tự đặt `NULL` khi hạ `allergen_verified = 0`) |
| `allergen_verified_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK → users.id ON DELETE SET NULL` *(gắn FK tại Migration `002` sau khi tạo bảng `users`)* |
| `source_verified_at` | `DATETIME` | YES | `NULL` | Thời điểm đối chiếu xong số liệu món với *Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)* trong `database/dish_recipes_ref.csv`; có `CHECK (status <> 'published' OR source_verified_at IS NOT NULL)` *(form sửa món đang `published` có ô tick xác nhận đối chiếu lại trong cùng lệnh lưu; nếu không tick thì tự chuyển về `draft`)* |
| `caution_conditions_json` | `JSON` | NO | `(JSON_ARRAY())` | **Chỉ chứa 4 mã nguyên nhân rủi ro định tính** (`stomach_spicy`, `stomach_acidic`, `stomach_fried_fat`, `hypertension_fermented`) — không gắn theo `free_sugar_g > 6`, `sodium_mg > 500`, không gắn cứng `caffeine` và không lưu trùng `gi_level='high'` |
| `source_ref` | `VARCHAR(255)` | NO | — | Nguồn tham chiếu (*Viện Dinh dưỡng Quốc gia / USDA*) |
| `image_url` | `VARCHAR(255)` | YES | `NULL` | Đường dẫn ảnh tương đối dưới `public/` |
| `status` | `ENUM('draft','published','archived')` | NO | `'draft'` | Chỉ xóa mềm (`archived`), không xóa cứng |
| `version` | `INT UNSIGNED` | NO | `1` | Khóa lạc quan; tự tăng khi sửa món hoặc sửa `dish_modifiers` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm tạo món |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` |

#### Bảng 3: `dish_modifiers` (Bộ tùy biến khẩu vị `+/-` theo từng món)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `dish_id` | `INT UNSIGNED` | NO | — | `FK → dishes.id ON DELETE RESTRICT` |
| `code` | `VARCHAR(60)` | NO | — | `UNIQUE (dish_id, code)` (VD: `less_noodle`, `no_broth`, `no_chili`, `add_egg`) |
| `group_code` | `VARCHAR(50)` | YES | `NULL` | Nhóm tùy biến (VD: `noodle_portion`, `sweetness`) |
| `is_exclusive` | `TINYINT(1)` | NO | `0` | `CHECK (is_exclusive = 0 OR group_code IS NOT NULL)` — chặn chọn mâu thuẫn trong cùng `group_code` |
| `label_vi` | `VARCHAR(120)` | NO | — | Nhãn tiếng Việt |
| `label_en` | `VARCHAR(120)` | YES | `NULL` | Nhãn tiếng Anh |
| `pref_key` | `VARCHAR(60)` | YES | `NULL` | Ánh xạ với `health_profiles.default_prefs_json` |
| `delta_kcal` | `DECIMAL(6,1)` | NO | `0.0` | Có dấu (`+/-`) |
| `delta_carb_g` | `DECIMAL(6,1)` | NO | `0.0` | Có dấu (`+/-`) |
| `delta_protein_g` | `DECIMAL(6,1)` | NO | `0.0` | Có dấu (`+/-`) |
| `delta_fat_g` | `DECIMAL(6,1)` | NO | `0.0` | Có dấu (`+/-`) |
| `delta_free_sugar_g` | `DECIMAL(6,1)` | NO | `0.0` | Có dấu (`+/-`) |
| `delta_sodium_mg` | `SMALLINT` | NO | `0` | Có dấu (`+/-`) — dùng trực tiếp để ước tính Natri sau *"Không húp hết nước dùng"* |
| `add_allergens_json` | `JSON` | NO | `(JSON_ARRAY())` | Mã dị ứng phát sinh (VD `["egg"]`) *(thêm/sửa tự hạ `dishes.allergen_verified = 0`)* |
| `remove_conditions_json` | `JSON` | NO | `(JSON_ARRAY())` | Mã nguyên nhân rủi ro định tính được gỡ (VD `["stomach_spicy"]` khi *"bỏ ớt"* — không xóa nhầm `stomach_acidic`); **không bao giờ chứa hay gỡ mã dị ứng** |
| `is_healthy_tip` | `TINYINT(1)` | NO | `0` | Đánh dấu mẹo lành mạnh gợi ý nổi bật |
| `status` | `ENUM('active','archived')` | NO | `'active'` | Chỉ xóa mềm (`archived`); tự gỡ khỏi Khay cũ khi nạp lại; có **`UNIQUE (dish_id, id)`** phục vụ khóa ngoại ghép từ `smart_swaps` |

#### Bảng 4: `smart_swaps` (Quy tắc gợi ý tối ưu 1 chạm)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `source_dish_id` | `INT UNSIGNED` | NO | — | `FK → dishes.id ON DELETE RESTRICT` |
| `trigger_metric` | `ENUM('sugar','sodium','kcal','protein','condition','allergen')` | NO | — | 6 trigger chuẩn theo §4.1d |
| `condition_code` | `ENUM('stomach','prediabetes','hypertension')` | YES | `NULL` | Bắt buộc có giá trị khi `trigger_metric = 'condition'`, ngược lại `NULL` |
| `target_dish_id` | `INT UNSIGNED` | YES | `NULL` | `FK → dishes.id ON DELETE RESTRICT` |
| `target_modifier_id` | `INT UNSIGNED` | YES | `NULL` | **Khóa ngoại ghép `FK (source_dish_id, target_modifier_id) → dish_modifiers (dish_id, id) ON DELETE RESTRICT`** — ép tùy biến đích luôn thuộc đúng món nguồn |
| `reason_vi` | `VARCHAR(255)` | NO | — | Giải thích ngắn gọn lợi ích khi đổi |
| `priority` | `TINYINT UNSIGNED` | NO | `10` | Số nhỏ ưu tiên hiển thị trước |
| `status` | `ENUM('active','archived')` | NO | `'active'` | Bật / ẩn mềm quy tắc swap |
| *Table CHECK* | — | — | — | `CHECK ((target_dish_id IS NOT NULL) <> (target_modifier_id IS NOT NULL))` (XOR đúng 1 đích) và `CHECK ((trigger_metric = 'condition' AND condition_code IS NOT NULL) OR (trigger_metric <> 'condition' AND condition_code IS NULL))` |

---

### Nhóm B — Migration `002_create_users_auth_consents.sql` (Mốc 1B — Auth & Hồ sơ)

#### Bảng 5: `users` (Tài khoản người dùng miễn phí & Quản trị viên)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `email` | `VARCHAR(255)` | NO | — | `UNIQUE` (`utf8mb4_0900_ai_ci`) |
| `email_verified_at` | `DATETIME` | YES | `NULL` | `NULL` vẫn cho lưu nhật ký, chỉ khóa đóng góp `M7` |
| `password_hash` | `VARCHAR(255)` | YES | `NULL` | `password_hash(..., PASSWORD_DEFAULT)`; `NULL` với tài khoản thuần Google |
| `auth_provider` | `ENUM('local','google')` | NO | `'local'` | Nguồn đăng ký chính |
| `google_id` | `VARCHAR(100)` | YES | `NULL` | `UNIQUE` — Google `sub` ID (GĐ 2) |
| `full_name` | `VARCHAR(120)` | NO | — | Tên hiển thị |
| `birth_date` | `DATE` | YES | `NULL` | Kiểm tra chính xác `≥ 18` tuổi; `NULL` tạm nếu thoát giữa chừng sau Google OAuth (bị `AuthMiddleware` chặn ghi DB) |
| `role` | `ENUM('user','admin')` | NO | `'user'` | Không cho tự nâng quyền |
| `status` | `ENUM('active','locked')` | NO | `'active'` | Kiểm tra ở mỗi request; cấm Admin tự khóa mình / khóa Admin `active` cuối cùng |
| `session_version` | `INT UNSIGNED` | NO | `1` | Tăng `+1` khi đổi/đặt lại mật khẩu, liên kết Google (xóa mật khẩu cũ) hoặc Admin khóa tài khoản |
| `last_login_at` | `DATETIME` | YES | `NULL` | Lần đăng nhập gần nhất |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm tạo tài khoản |
| *Table CHECK* | — | — | — | `CHECK ((auth_provider = 'local' AND password_hash IS NOT NULL) OR (auth_provider = 'google' AND google_id IS NOT NULL))` *(lưu ý khi liên kết Google chiếm lại email chưa xác thực: câu `UPDATE` phải đổi `auth_provider = 'google'` cùng lúc đặt `password_hash = NULL`)* |

#### Bảng 6: `user_consents` (Nhật ký đồng ý / rút đồng ý dữ liệu sức khỏe — Luật 91/2025 & NĐ 356/2025)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | NO | — | `FK → users.id ON DELETE CASCADE` |
| `scope` | `ENUM('health_data')` | NO | `'health_data'` | Phạm vi dữ liệu nhạy cảm |
| `policy_version` | `VARCHAR(20)` | NO | — | Phiên bản chính sách tại thời điểm xác nhận (VD `'1.0'`) |
| `action` | `ENUM('granted','withdrawn')` | NO | — | Trạng thái hiện hành lấy theo dòng mới nhất `(user_id, scope, created_at DESC, id DESC)` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Bất biến (append-only, không UPDATE) |

#### Bảng 7: `health_profiles` (Hồ sơ sức khỏe & ngưỡng cá nhân `1–1`)
*(Chỉ tồn tại bản ghi khi trạng thái mới nhất trong `user_consents` là `granted`; khi `withdrawn` thì **DELETE ngay** bản ghi này. Không lưu cột `age` và không lưu trạng thái mang thai/cho con bú.)*

| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `user_id` | `BIGINT UNSIGNED` | NO | — | `PRIMARY KEY`, `FK → users.id ON DELETE CASCADE` |
| `gender` | `ENUM('male','female')` | NO | — | Dùng cho công thức Mifflin-St Jeor & sàn Calo `1200/1500` |
| `height_cm` | `SMALLINT UNSIGNED` | NO | — | `CHECK (height_cm BETWEEN 100 AND 230)` |
| `weight_kg` | `DECIMAL(5,1)` | NO | — | `CHECK (weight_kg BETWEEN 30.0 AND 200.0)` |
| `activity_level` | `ENUM('sedentary','light','moderate','active')` | NO | `'light'` | Hệ số `1.2 / 1.375 / 1.55 / 1.725` |
| `goal` | `ENUM('lose_weight','maintain','gain_muscle')` | NO | `'maintain'` | Tầng Service khóa `lose_weight` khi `BMI < 18.5` |
| `conditions_json` | `JSON` | NO | `(JSON_ARRAY())` | Tập con của `["stomach","prediabetes","hypertension"]` |
| `allergies_json` | `JSON` | NO | `(JSON_ARRAY())` | Tập con của **11 mã Dị ứng & Không dung nạp chuẩn** |
| `allergen_declared` | `TINYINT(1)` | NO | `0` | `1` khi người dùng đã xác nhận tình trạng dị ứng (kể cả *"Không có"*) |
| `default_prefs_json` | `JSON` | NO | `(JSON_ARRAY())` | Danh sách `pref_key` tùy biến mặc định |
| `rules_version` | `VARCHAR(16)` | NO | `'1.0'` | Phiên bản `NutritionRules.php` dùng để tính `target_*`; tự tính lại khi đổi tuổi hoặc đổi `rules_version` |
| `target_kcal` | `SMALLINT UNSIGNED` | NO | — | Ngưỡng Calo bữa sáng |
| `target_carb_g` | `SMALLINT UNSIGNED` | NO | — | `round((target_kcal × 0.55) / 4)` |
| `target_protein_g` | `SMALLINT UNSIGNED` | NO | — | `round((target_kcal × 0.20) / 4)` |
| `target_fat_g` | `SMALLINT UNSIGNED` | NO | — | `round((target_kcal × 0.25) / 9)` |
| `max_free_sugar_g` | `DECIMAL(4,1)` | NO | `10.0` | `10.0` mặc định hoặc `6.0` (`prediabetes`) |
| `max_sodium_mg` | `SMALLINT UNSIGNED` | NO | `600` | `600` mặc định hoặc `500` (`hypertension`) |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` |

#### Bảng 8: `auth_tokens` (Token xác thực Email & Đặt lại mật khẩu)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | NO | — | `FK → users.id ON DELETE CASCADE` |
| `purpose` | `ENUM('verify_email','reset_password')` | NO | — | Tách rõ mục đích token |
| `email` | `VARCHAR(255)` | NO | — | **Chống chiếm tài khoản:** chỉ chấp nhận khi khớp `users.email`; đổi email hủy toàn bộ token cũ (`used_at = NOW()` hoặc `DELETE`) |
| `token_hash` | `CHAR(64)` | NO | — | `UNIQUE`, `CHARACTER SET ascii COLLATE ascii_bin` (SHA-256 của token gửi qua thư) |
| `expires_at` | `DATETIME` | NO | — | Xác thực email: `+24h`; Đặt lại mật khẩu: `+30 phút` |
| `used_at` | `DATETIME` | YES | `NULL` | Đánh dấu đã dùng 1 lần (single-use) |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm phát hành |

#### Bảng 9: `rate_limits` (Giới hạn tốc độ nguyên tử chống Brute-force & Spam)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `rate_key` | `VARCHAR(120)` | NO | — | `PRIMARY KEY`, `CHARACTER SET ascii COLLATE ascii_bin` — dùng **2 tầng** cho đăng nhập: trần chặt theo cặp `login:pair:<sha256(email|ip)>`, `admin_login:pair:<sha256(email|ip)>` kết hợp trần lỏng riêng theo `login:email:<sha256>` (chống xoay IP) và `login:ip:<ip>` (chống dò nhiều email); thêm `forgot:email:<sha256>`, `stats:session:<sid>` |
| `window_start` | `DATETIME` | NO | — | Mốc đầu cửa sổ đếm |
| `hit_count` | `INT UNSIGNED` | NO | `1` | Cập nhật nguyên tử qua `INSERT ... ON DUPLICATE KEY UPDATE` |
| `expires_at` | `DATETIME` | NO | — | `INDEX` để dọn bản ghi hết hạn định kỳ |

---

### Nhóm C — Migration `003_create_logs_stats_audit.sql` (Mốc 1B & GĐ 2)

#### Bảng 10: `daily_logs` (Nhật ký bữa sáng hằng ngày — Mốc 1B, đầy đủ GĐ 2)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | NO | — | `FK → users.id ON DELETE CASCADE` |
| `log_date` | `DATE` | NO | — | `UNIQUE (user_id, log_date)` theo giờ `Asia/Ho_Chi_Minh` |
| `status` | `ENUM('logged','skipped')` | NO | `'logged'` | `skipped` (*Bỏ bữa*) không tính vào trung bình tuần/tháng |
| `client_request_id` | `CHAR(36)` | YES | `NULL` | `UNIQUE (user_id, client_request_id)` (`ascii_bin`) — chống bấm đúp khi tạo mới (trả `200 OK` idempotent) |
| `version` | `INT UNSIGNED` | NO | `1` | Khóa lạc quan bắt buộc cho cả **Thay thế** và **`DELETE`** (`WHERE id = :id AND version = :expected`) |
| `items_snapshot_json` | `JSON` | NO | `(JSON_ARRAY())` | Snapshot món + tùy biến bất biến |
| `target_snapshot_json` | `JSON` | YES | `NULL` | `NULL` khi User chưa đồng ý / đã rút đồng ý dữ liệu sức khỏe |
| `total_kcal` | `DECIMAL(7,1)` | NO | `0.0` | `CHECK (total_kcal >= 0)` |
| `total_carb_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_carb_g >= 0)` |
| `total_protein_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_protein_g >= 0)` |
| `total_fat_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_fat_g >= 0)` |
| `total_free_sugar_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_free_sugar_g >= 0)` |
| `total_sodium_mg` | `INT UNSIGNED` | NO | `0` | Tổng Natri bữa sáng (mg) |
| `balance_score` | `TINYINT UNSIGNED` | YES | `NULL` | `NULL` khi `target_snapshot_json IS NULL` hoặc `status = 'skipped'`; `CHECK (balance_score IS NULL OR balance_score <= 100)` |
| `after_feeling` | `ENUM('energized','normal','sleepy','bloated','stomach_pain')` | YES | `NULL` | Cảm giác ~2h sau ăn, nhập trong 48h từ cuối ngày `log_date`; **cấm ghi khi chưa đồng ý dữ liệu sức khỏe** (chặn tại `DailyLogService` bằng `FOR UPDATE` trên `users` & kiểm tra `user_consents` — không đặt `CHECK` phụ thuộc `target_snapshot_json` để tránh chặn nhầm ngày Bỏ bữa hoặc người đồng ý sau khi đã ghi nhật ký); đặt `NULL` khi rút đồng ý hoặc Thay thế bản ghi |
| `note` | `VARCHAR(300)` | YES | `NULL` | Ghi chú cá nhân; **cấm ghi khi chưa đồng ý dữ liệu sức khỏe** (chặn tại `DailyLogService` qua `user_consents`) |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm tạo bản ghi |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` |
| *Table CHECK* | — | — | — | `CHECK (target_snapshot_json IS NOT NULL OR balance_score IS NULL)` và `CHECK (status <> 'skipped' OR balance_score IS NULL)` |

#### Bảng 11: `admin_audit_logs` (Nhật ký kiểm toán quản trị — Mốc 1B, UI xem đầy đủ GĐ 2)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `admin_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK → users.id ON DELETE SET NULL` (an toàn xóa tài khoản) |
| `entity_type` | `ENUM('dish','modifier','swap','ingredient','story','article','contribution','user')` | NO | — | Đối tượng bị tác động |
| `entity_id` | `BIGINT UNSIGNED` | NO | — | ID bản ghi bị tác động |
| `action` | `ENUM('create','update','publish','archive','unarchive','verify_allergen','emergency_hide','needs_info','approve','reject','lock','unlock')` | NO | — | Đủ mọi chuyển trạng thái dưới Strict Mode (gồm `verify_allergen`, `emergency_hide`, `publish`, `unarchive`, `needs_info`) |
| `before_json` | `JSON` | YES | `NULL` | **Bắt buộc ẩn/loại bỏ `email` và `password_hash`** trước khi ghi |
| `after_json` | `JSON` | YES | `NULL` | **Bắt buộc ẩn/loại bỏ `email` và `password_hash`** trước khi ghi; lưu kèm `"reason"` cho các hành động `lock`, `reject`, `emergency_hide` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Bất biến (append-only) |

#### Bảng 12: `meal_presets` (Bữa sáng mẫu cá nhân — GĐ 2)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | NO | — | `FK → users.id ON DELETE CASCADE` |
| `title` | `VARCHAR(120)` | NO | — | Tên combo mẫu (VD *"Sáng tập gym ít đường"*) |
| `items_snapshot_json` | `JSON` | NO | — | Danh sách `dish_id` + `modifier_ids` + snapshot hiển thị |
| `total_kcal` | `DECIMAL(7,1)` | NO | `0.0` | `CHECK (total_kcal >= 0)` |
| `balance_score` | `TINYINT UNSIGNED` | YES | `NULL` | `CHECK (balance_score IS NULL OR balance_score <= 100)` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm lưu |

#### Bảng 13: `dish_stories` (Câu chuyện phân tích dinh dưỡng 4 chương — GĐ 2)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `dish_id` | `INT UNSIGNED` | NO | — | `FK → dishes.id ON DELETE RESTRICT` |
| `chapter_no` | `TINYINT UNSIGNED` | NO | — | `UNIQUE (dish_id, chapter_no)`, `CHECK (chapter_no BETWEEN 1 AND 4)` |
| `label` | `VARCHAR(80)` | NO | — | Nhãn chương (VD *"Bước 1: Năng lượng gốc"*) |
| `title` | `VARCHAR(160)` | NO | — | Tiêu đề chương |
| `body` | `TEXT` | NO | — | Nội dung phân tích (plain text / escape qua `e()`) |
| `image_url` | `VARCHAR(255)` | YES | `NULL` | Ảnh minh họa chương |

#### Bảng 14: `dish_daily_stats` (Thống kê lượt xem & thêm Khay ẩn danh theo ngày — GĐ 2)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `dish_id` | `INT UNSIGNED` | NO | — | `PRIMARY KEY (dish_id, stat_date)`, `FK → dishes.id ON DELETE RESTRICT` |
| `stat_date` | `DATE` | NO | — | Ngày thống kê (`Asia/Ho_Chi_Minh`) |
| `view_count` | `INT UNSIGNED` | NO | `0` | Tăng nguyên tử qua `POST /api/stats/event` (`ON DUPLICATE KEY UPDATE`) |
| `tray_add_count` | `INT UNSIGNED` | NO | `0` | Tăng nguyên tử khi thêm món vào Khay |

---

### Nhóm D — Migration `004_create_community_and_plans.sql` (GĐ 3)

#### Bảng 15: `ingredients` (Kho nguyên liệu chuẩn cho Tự ghép món)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `name_vi` | `VARCHAR(150)` | NO | — | Tên nguyên liệu (VD *"Trứng gà ốp la (1 quả)"*) |
| `search_text` | `VARCHAR(255)` | NO | — | Bỏ dấu + `đ -> d`; `INDEX` |
| `unit_label` | `VARCHAR(60)` | NO | — | Đơn vị đời thực (*quả, lát, chén, muỗng canh...*) |
| `unit_weight_g` | `SMALLINT UNSIGNED` | NO | — | `CHECK (unit_weight_g > 0)` |
| `kcal` | `DECIMAL(6,1)` | NO | — | `CHECK (kcal >= 0)` |
| `carb_g` | `DECIMAL(6,1)` | NO | — | `CHECK (carb_g >= 0)` |
| `protein_g` | `DECIMAL(6,1)` | NO | — | `CHECK (protein_g >= 0)` |
| `fat_g` | `DECIMAL(6,1)` | NO | — | `CHECK (fat_g >= 0)` |
| `free_sugar_g` | `DECIMAL(6,1)` | NO | — | `CHECK (free_sugar_g >= 0)` |
| `sodium_mg` | `SMALLINT UNSIGNED` | NO | — | Natri trên 1 đơn vị |
| `allergens_json` | `JSON` | NO | `(JSON_ARRAY())` | Tập con **11 mã Dị ứng & Không dung nạp chuẩn** (hỗ trợ nguyên liệu đa dị ứng như bánh mì: `gluten`, `egg`, `dairy_lactose`, `sesame`) |
| `allergen_verified` | `TINYINT(1)` | NO | `0` | Trạng thái xác minh dị ứng của nguyên liệu |
| `source_ref` | `VARCHAR(255)` | NO | — | Nguồn tham chiếu |
| `status` | `ENUM('active','archived')` | NO | `'active'` | Chỉ xóa mềm (`archived`); sửa số liệu bật `custom_meals.is_stale = 1` |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` |

#### Bảng 16: `custom_meals` (Món tự ghép cá nhân)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | NO | — | `FK → users.id ON DELETE CASCADE` |
| `name_vi` | `VARCHAR(150)` | NO | — | Tên món tự đặt |
| `total_kcal` | `DECIMAL(7,1)` | NO | `0.0` | `CHECK (total_kcal >= 0)` |
| `total_carb_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_carb_g >= 0)` |
| `total_protein_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_protein_g >= 0)` |
| `total_fat_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_fat_g >= 0)` |
| `total_free_sugar_g` | `DECIMAL(6,1)` | NO | `0.0` | `CHECK (total_free_sugar_g >= 0)` |
| `total_sodium_mg` | `INT UNSIGNED` | NO | `0` | Tổng Natri |
| `is_stale` | `TINYINT(1)` | NO | `0` | Bật `1` khi Admin sửa nguyên liệu liên kết |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm tạo |

#### Bảng 17: `custom_meal_ingredients` (Trung gian `N–N` Món tự ghép ↔ Nguyên liệu)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `custom_meal_id` | `BIGINT UNSIGNED` | NO | — | `PRIMARY KEY (custom_meal_id, ingredient_id)`, `FK → custom_meals.id ON DELETE CASCADE` |
| `ingredient_id` | `INT UNSIGNED` | NO | — | `FK → ingredients.id ON DELETE RESTRICT` (cấm xóa cứng nguyên liệu đang dùng) |
| `quantity` | `DECIMAL(6,2)` | NO | — | `CHECK (quantity > 0)` |

#### Bảng 18: `weekly_plans` (Thực đơn sáng 7 ngày)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | NO | — | `FK → users.id ON DELETE CASCADE` |
| `week_start_date` | `DATE` | NO | — | Ngày Thứ 2 đầu tuần; `UNIQUE (user_id, week_start_date)` |
| `goal_snapshot` | `ENUM('lose_weight','maintain','gain_muscle')` | YES | `NULL` | Mục tiêu lúc sinh lịch (**đặt `NULL` khi User rút đồng ý dữ liệu sức khỏe**) |
| `days_json` | `JSON` | NO | — | Mảng 7 ngày (`mon`..`sun`) gồm `dish_id`, `modifier_ids`, `locked` |
| `version` | `INT UNSIGNED` | NO | `1` | Khóa lạc quan (`WHERE id = :id AND version = :expected`) |
| `updated_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` |

#### Bảng 19: `articles` (Bài viết Kiến thức Dinh dưỡng)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `author_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK → users.id ON DELETE SET NULL` |
| `slug` | `VARCHAR(160)` | NO | — | `UNIQUE` — URL `/knowledge/{slug}` |
| `title` | `VARCHAR(200)` | NO | — | Tiêu đề bài viết |
| `summary` | `VARCHAR(400)` | NO | — | Tóm tắt hiển thị thẻ bài |
| `content_html` | `MEDIUMTEXT` | NO | — | Bắt buộc làm sạch bằng **HTML Purifier** trước khi lưu |
| `source_ref` | `VARCHAR(255)` | NO | — | Trích dẫn nguồn khoa học |
| `related_dish_ids_json` | `JSON` | NO | `(JSON_ARRAY())` | Danh sách `dishes.id` liên kết chéo sang `/menus/{slug}` |
| `status` | `ENUM('draft','published')` | NO | `'draft'` | Trạng thái xuất bản |
| `published_at` | `DATETIME` | YES | `NULL` | Thời điểm công khai |

#### Bảng 20: `contributions` (Đóng góp món mới & Báo sai số cộng đồng)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `BIGINT UNSIGNED` | YES | `NULL` | `FK → users.id ON DELETE SET NULL` |
| `type` | `ENUM('new_dish','correction')` | NO | — | Loại đóng góp |
| `target_dish_id` | `INT UNSIGNED` | YES | `NULL` | `FK → dishes.id ON DELETE RESTRICT` |
| `base_dish_version` | `INT UNSIGNED` | YES | `NULL` | Phiên bản `dishes.version` User nhìn thấy lúc gửi |
| `payload_json` | `JSON` | NO | — | Dữ liệu đề xuất mới nhất |
| `source_ref` | `VARCHAR(255)` | NO | — | Nguồn tham chiếu |
| `status` | `ENUM('pending','needs_info','approved','rejected','withdrawn')` | NO | `'pending'` | Chuyển trạng thái nguyên tử `WHERE status = :expected` |
| `admin_note` | `VARCHAR(500)` | YES | `NULL` | Ghi chú yêu cầu bổ sung / lý do từ chối |
| `reviewed_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK → users.id ON DELETE SET NULL` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm gửi |
| `reviewed_at` | `DATETIME` | YES | `NULL` | Thời điểm duyệt |
| *Table CHECK* | — | — | — | `CHECK ((type = 'new_dish' AND target_dish_id IS NULL AND base_dish_version IS NULL) OR (type = 'correction' AND target_dish_id IS NOT NULL AND base_dish_version IS NOT NULL))` |

#### Bảng 21: `contribution_revisions` (Lịch sử chỉnh sửa / bổ sung đóng góp)
| Cột | Kiểu dữ liệu | Null | Mặc định | Khóa / Ràng buộc & Ghi chú |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `contribution_id` | `BIGINT UNSIGNED` | NO | — | `FK → contributions.id ON DELETE CASCADE` |
| `revision_no` | `SMALLINT UNSIGNED` | NO | — | `UNIQUE (contribution_id, revision_no)`, `CHECK (revision_no >= 1)` |
| `payload_json` | `JSON` | NO | — | Bản chụp dữ liệu ở lần gửi này |
| `source_ref` | `VARCHAR(255)` | NO | — | Nguồn ở lần gửi này |
| `submitted_by` | `BIGINT UNSIGNED` | YES | `NULL` | `FK → users.id ON DELETE SET NULL` |
| `created_at` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | Thời điểm gửi bản chỉnh sửa |

---

## 4. Chuẩn cấu trúc JSON (JSON Payload Contracts)

Thống nhất cấu trúc mọi cột `*_json` giữa MySQL, PHP 8.4 và Alpine.js để không lệch tên khóa khi code:

```json
// 1. dishes.allergens_json & dish_modifiers.add_allergens_json & health_profiles.allergies_json
// Chỉ dùng 11 mã Dị ứng & Không dung nạp cố định trong config/app.php (yếu tố cay tách sang stomach_spicy):
["fish", "crustacean_shellfish", "mollusk", "peanut", "tree_nut", "egg", "dairy_lactose", "gluten", "soy", "sesame", "other"]

// 2a. health_profiles.conditions_json (3 nhóm bệnh nền người dùng khai báo):
["stomach", "prediabetes", "hypertension"]

// 2b. dishes.caution_conditions_json & dish_modifiers.remove_conditions_json (4 mã nguyên nhân rủi ro định tính cụ thể; prediabetes GI cao suy trực tiếp từ dishes.gi_level = 'high'):
["stomach_spicy", "stomach_acidic", "stomach_fried_fat", "hypertension_fermented"]

// 3. dishes.tags_json (gồm tag 'caffeine' để đánh giá bụng rỗng ở cấp Khay)
["stomach_friendly", "high_protein", "light", "low_sugar", "caffeine"]

// 4. daily_logs.items_snapshot_json (hỗ trợ cả món hệ thống 'dish' và món tự ghép 'custom_meal')
[
  {
    "source_type": "dish",
    "dish_id": 1,
    "dish_version": 2,
    "name_vi": "Phở bò tái chín",
    "qty": 1,
    "modifier_ids": [3, 5],
    "modifier_labels": ["Ít bánh phở", "Không húp hết nước dùng"],
    "kcal": 365.0,
    "carb_g": 38.0,
    "protein_g": 26.5,
    "fat_g": 10.5,
    "free_sugar_g": 1.5,
    "sodium_mg": 820
  },
  {
    "source_type": "custom_meal",
    "custom_meal_id": 12,
    "name_vi": "Bánh mì trứng ốp la tự ghép",
    "qty": 1,
    "modifier_ids": [],
    "modifier_labels": [],
    "kcal": 340.0,
    "carb_g": 34.0,
    "protein_g": 15.0,
    "fat_g": 14.5,
    "free_sugar_g": 2.0,
    "sodium_mg": 420
  }
]

// 5. meal_presets.items_snapshot_json (cùng định dạng dòng món + lưu dataset_version để phát hiện stale)
{
  "dataset_version": 4,
  "items": [
    { "source_type": "dish", "dish_id": 1, "qty": 1, "modifier_ids": [3, 5], "name_vi": "Phở bò tái chín" }
  ]
}

// 6. daily_logs.target_snapshot_json (kèm rules_version; NULL nếu chưa đồng ý / đã rút đồng ý dữ liệu sức khỏe)
{
  "rules_version": "1.0",
  "goal": "maintain",
  "target_kcal": 500,
  "target_protein_g": 25,
  "target_carb_g": 69,
  "target_fat_g": 14,
  "max_free_sugar_g": 10.0,
  "max_sodium_mg": 600
}

// 7. weekly_plans.days_json
[
  { "day": "mon", "dish_id": 1, "modifier_ids": [3], "locked": true },
  { "day": "tue", "dish_id": null, "modifier_ids": [], "locked": false }
]
```

---

## 5. Mã SQL Migration chuẩn MySQL 8.4 LTS (`001` → `004`)

### 5.1. `database/migrations/001_create_dataset_and_dishes.sql` *(Mốc 1A — 4 bảng)*
```sql
-- Migration 001: Bộ dữ liệu món sáng, tùy biến & Smart Swap (Mốc 1A)
-- Target: MySQL 8.4 LTS | Engine: InnoDB | Charset: utf8mb4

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
    id                 INT UNSIGNED                                                         NOT NULL AUTO_INCREMENT,
    source_dish_id     INT UNSIGNED                                                         NOT NULL,
    trigger_metric     ENUM('sugar','sodium','kcal','protein','condition','allergen')       NOT NULL,
    condition_code     ENUM('stomach','prediabetes','hypertension')                             NULL,
    target_dish_id     INT UNSIGNED                                                             NULL,
    target_modifier_id INT UNSIGNED                                                             NULL,
    reason_vi          VARCHAR(255)                                                         NOT NULL,
    priority           TINYINT UNSIGNED                                                     NOT NULL DEFAULT 10,
    status             ENUM('active','archived')                                            NOT NULL DEFAULT 'active',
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
```

---

### 5.2. `database/migrations/002_create_users_auth_consents.sql` *(Mốc 1B — 5 bảng)*
```sql
-- Migration 002: Tài khoản, Đồng ý dữ liệu sức khỏe, Hồ sơ, Token & Rate Limit (Mốc 1B)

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

-- Gắn khóa ngoại người xác minh dị ứng trên dishes sau khi bảng users đã tồn tại (giữ 001 chạy độc lập ở Mốc 1A)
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
```

---

### 5.3. `database/migrations/003_create_logs_stats_audit.sql` *(Mốc 1B & GĐ 2 — 5 bảng)*
```sql
-- Migration 003: Nhật ký bữa sáng, Audit Admin, Preset, Story 4 bước & Thống kê (Mốc 1B + GĐ 2)

CREATE TABLE daily_logs (
    id                   BIGINT UNSIGNED                         NOT NULL AUTO_INCREMENT,
    user_id              BIGINT UNSIGNED                         NOT NULL,
    log_date             DATE                                    NOT NULL,
    status               ENUM('logged','skipped')                NOT NULL DEFAULT 'logged',
    client_request_id    CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    version              INT UNSIGNED                            NOT NULL DEFAULT 1,
    items_snapshot_json  JSON                                    NOT NULL DEFAULT (JSON_ARRAY()),
    target_snapshot_json JSON                                        NULL,
    total_kcal           DECIMAL(7,1)                            NOT NULL DEFAULT 0.0,
    total_carb_g         DECIMAL(6,1)                            NOT NULL DEFAULT 0.0,
    total_protein_g      DECIMAL(6,1)                            NOT NULL DEFAULT 0.0,
    total_fat_g          DECIMAL(6,1)                            NOT NULL DEFAULT 0.0,
    total_free_sugar_g   DECIMAL(6,1)                            NOT NULL DEFAULT 0.0,
    total_sodium_mg      INT UNSIGNED                            NOT NULL DEFAULT 0,
    balance_score        TINYINT UNSIGNED                            NULL,
    after_feeling        ENUM('energized','normal','sleepy','bloated','stomach_pain') NULL,
    note                 VARCHAR(300)                                NULL,
    created_at           DATETIME                                NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME                                NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_daily_logs_user_date (user_id, log_date),
    UNIQUE KEY uq_daily_logs_user_req (user_id, client_request_id),
    CONSTRAINT fk_daily_logs_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_daily_logs_nonneg CHECK (
        total_kcal >= 0 AND total_carb_g >= 0 AND total_protein_g >= 0
        AND total_fat_g >= 0 AND total_free_sugar_g >= 0
    ),
    CONSTRAINT chk_daily_logs_score_range    CHECK (balance_score IS NULL OR balance_score <= 100),
    CONSTRAINT chk_daily_logs_consent_score  CHECK (target_snapshot_json IS NOT NULL OR balance_score IS NULL),
    CONSTRAINT chk_daily_logs_skipped_score  CHECK (status <> 'skipped' OR balance_score IS NULL)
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
```

---

### 5.4. `database/migrations/004_create_community_and_plans.sql` *(GĐ 3 — 7 bảng)*
```sql
-- Migration 004: Nguyên liệu, Tự ghép món, Thực đơn 7 ngày, Kiến thức & Đóng góp (GĐ 3)

CREATE TABLE ingredients (
    id            INT UNSIGNED              NOT NULL AUTO_INCREMENT,
    name_vi       VARCHAR(150)              NOT NULL,
    search_text   VARCHAR(255)              NOT NULL,
    unit_label    VARCHAR(60)               NOT NULL,
    unit_weight_g SMALLINT UNSIGNED         NOT NULL,
    kcal          DECIMAL(6,1)              NOT NULL,
    carb_g        DECIMAL(6,1)              NOT NULL,
    protein_g     DECIMAL(6,1)              NOT NULL,
    fat_g         DECIMAL(6,1)              NOT NULL,
    free_sugar_g  DECIMAL(6,1)              NOT NULL,
    sodium_mg     SMALLINT UNSIGNED         NOT NULL,
    allergens_json    JSON                      NOT NULL DEFAULT (JSON_ARRAY()),
    allergen_verified TINYINT(1)                NOT NULL DEFAULT 0,
    source_ref    VARCHAR(255)              NOT NULL,
    status        ENUM('active','archived') NOT NULL DEFAULT 'active',
    updated_at    DATETIME                  NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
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
```

---

## 6. Chiến lược Index, Truy vấn trọng yếu & Chống Race Condition

### 6.1. Truy vấn chuẩn chống Race Condition (Bắt buộc áp dụng tại tầng Model/Service)

1. **Tăng `rate_limits` nguyên tử (tách `:window_sec_1`, `:window_sec_2` tương thích `EMULATE_PREPARES = false`):**
```sql
INSERT INTO rate_limits (rate_key, window_start, hit_count, expires_at)
VALUES (:key, NOW(), 1, DATE_ADD(NOW(), INTERVAL :window_sec_1 SECOND))
ON DUPLICATE KEY UPDATE
    hit_count    = IF(expires_at <= NOW(), 1, hit_count + 1),
    window_start = IF(expires_at <= NOW(), NOW(), window_start),
    expires_at   = IF(expires_at <= NOW(), DATE_ADD(NOW(), INTERVAL :window_sec_2 SECOND), expires_at);
```

2. **Thống kê lượt xem / thêm khay nguyên tử (`dish_daily_stats`, chuẩn cú pháp alias MySQL 8.4 không dùng `VALUES()` đã lỗi thời):**
```sql
INSERT INTO dish_daily_stats (dish_id, stat_date, view_count, tray_add_count)
VALUES (:dish_id, CURRENT_DATE(), :inc_view, :inc_tray) AS new_row
ON DUPLICATE KEY UPDATE
    view_count     = dish_daily_stats.view_count + new_row.view_count,
    tray_add_count = dish_daily_stats.tray_add_count + new_row.tray_add_count;
```

3. **Quy tắc khóa tuần tự theo User (`FOR UPDATE`) & Lưu / Thay thế / Xóa `daily_logs`:**
   - **Quy tắc chung chống đua với Rút đồng ý:** **Mọi** transaction ghi dữ liệu phụ thuộc trạng thái consent — bao gồm lưu `health_profiles`, lưu/sửa `daily_logs`, lưu `meal_presets` (có `balance_score`), lưu `weekly_plans` (có `goal_snapshot`), và rút đồng ý trên `user_consents` — đều bắt buộc chạy **`SELECT id FROM users WHERE id = :uid FOR UPDATE`** ở đầu transaction rồi mới kiểm tra dòng mới nhất trong `user_consents`. Riêng `DailyLogService` chặn ghi `after_feeling` và `note` khi `user_consents` không ở trạng thái `granted`.
   - **Bước 1 (Idempotency khi tạo mới):** `SELECT * FROM daily_logs WHERE user_id = :uid AND client_request_id = :req_id LIMIT 1`. Nếu thấy bản ghi → **trả ngay `200 OK`**.
   - **Bước 2 (Tạo mới & xử lý lỗi `1062` đúng thứ tự):** Client gửi kèm `log_date` dự định (Server xác thực nằm trong cửa sổ `7 ngày` gần nhất theo `Asia/Ho_Chi_Minh`, không tương lai). Chạy `INSERT INTO daily_logs (...) VALUES (...)`. Nếu gặp lỗi duplicate key `1062`:
     1. **Tra lại theo `(user_id, client_request_id)` TRƯỚC** → nếu thấy (trường hợp 2 request bấm đúp cùng lọt qua Bước 1) thì **trả `200 OK` (idempotent)**.
     2. Nếu không thấy → truy vấn bản hiện có theo `(user_id, log_date)` và trả **`409 Conflict` (`errors.code = 'DUPLICATE_DATE'`)** kèm bản ghi cũ & `version` (không bao giờ trả `500`).
   - **Bước 3 (Thay thế có khóa lạc quan — xóa sạch `after_feeling` & `note` cũ):**
     ```sql
     UPDATE daily_logs
     SET status = :next_status,
         items_snapshot_json = :new_items_json,
         target_snapshot_json = :target_json,
         total_kcal = :kcal, total_carb_g = :carb, total_protein_g = :pro,
         total_fat_g = :fat, total_free_sugar_g = :sugar, total_sodium_mg = :sodium,
         balance_score = :score,
         after_feeling = NULL,
         note = NULL,
         version = version + 1
     WHERE id = :id AND user_id = :uid AND version = :expected_version;
     ```
     Nếu `rowCount() === 0` → trả **`409 Conflict` (`errors.code = 'VERSION_CONFLICT'`)**.
   - **Bước 4 (Xóa bản ghi có khóa lạc quan):** `DELETE FROM daily_logs WHERE id = :id AND user_id = :uid AND version = :expected_version;` → nếu `rowCount() === 0`, trả `409 VERSION_CONFLICT`.

4. **Duyệt đóng góp + cập nhật `dishes` + tăng `dataset_version` (1 SQL Transaction):**
   - `BEGIN`
   - `UPDATE contributions SET status = 'approved', reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :cid AND status = 'pending'` → kiểm `rowCount() === 1`.
   - Trong form duyệt đóng góp sửa số liệu món, Admin có ô tick xác nhận *"Đã đối chiếu lại bảng Viện Dinh dưỡng"* (nếu tick thì cập nhật `source_verified_at = NOW()` và giữ trạng thái món; nếu không tick thì đặt `source_verified_at = NULL, status = 'draft'` để khớp `chk_dishes_published_verified`).
   - `UPDATE dishes SET ..., source_verified_at = :verified_at, status = :next_status, allergen_verified = 0, allergen_verified_at = NULL, allergen_verified_by = NULL, version = version + 1 WHERE id = :did AND version = :expected_dish_version` → kiểm `rowCount() === 1` (nếu `0` thì `ROLLBACK` báo xung đột phiên bản).
   - `UPDATE dataset_meta SET dataset_version = dataset_version + 1 WHERE id = 1`.
   - Ghi `admin_audit_logs` → `COMMIT`.

5. **Khóa tài khoản Admin an toàn (Chặn khóa Admin `active` cuối cùng):**
   - Trong `BEGIN` Transaction: khóa hàng các Admin đang hoạt động bằng `SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE`.
   - Từ chối ngay nếu `:target_id === :current_admin_id` **hoặc** số Admin `active` còn lại `≤ 1` khi mục tiêu là Admin.
   - `UPDATE users SET status = 'locked', session_version = session_version + 1 WHERE id = :target_id`.
   - Ghi `admin_audit_logs` (không ghi email) → `COMMIT`.

6. **Tăng `dataset_version` đồng bộ khi Admin sửa `dishes` / `dish_modifiers` / `smart_swaps`:**
   - Mọi thao tác ghi trên 3 bảng này đều chạy trong Transaction, tự tăng `dishes.version = version + 1` (khi sửa món hoặc tùy biến) và `UPDATE dataset_meta SET dataset_version = dataset_version + 1 WHERE id = 1`.

### 6.2. Quy tắc phòng chống IDOR & Hiệu năng lọc JSON
- **Chống IDOR & Giới hạn quyền Admin bắt buộc:** Mọi `SELECT / UPDATE / DELETE` trên 6 bảng sở hữu bởi `User` (`user_consents`, `health_profiles`, `daily_logs`, `meal_presets`, `custom_meals`, `weekly_plans`) **bắt buộc** gắn `WHERE user_id = :session_user_id`. **Admin không có API/giao diện đọc `health_profiles`, `daily_logs`, `after_feeling`, `note` của người dùng** (Dashboard chỉ truy vấn số liệu tổng hợp ẩn danh).
- **Không dùng `JSON_CONTAINS` cho API công khai + `ETag` + `session_write_close()`:** Vì quy mô kho món sáng là `25–100+` món (tổng JSON tải về ~`40–120 KB` gzip), `GET /api/dishes` trả danh sách món đã xuất bản kèm `dataset_version`, `rules_version` và header **`ETag`** (trả `304 Not Modified` khi không đổi); toàn bộ lọc theo `allergens_json`, `tags_json`, `caution_conditions_json` và preview Thực đơn 7 ngày cho Guest thực hiện tức thì phía Client (`Alpine.js`). Các endpoint chỉ đọc gọi **`session_write_close()` sớm** để không khóa file session.

---

## 7. Quy trình Xóa tài khoản, Sao lưu & Khôi phục an toàn

### 7.1. Rút đồng ý dữ liệu sức khỏe vs Xóa vĩnh viễn tài khoản
*(Lưu ý cấu hình vận hành không cần thêm bảng DB: banner đính chính sự cố dị ứng `E1` lưu trong file cấu hình `storage/notices.json`; hỗ trợ xuất/xóa dữ liệu cho tài khoản bị `locked` thực hiện qua CLI `bin/user-privacy-cli.php`.)*

| Hành động | Trình tự Transaction & Ghi Tombstone an toàn |
|---|---|
| **Rút đồng ý dữ liệu sức khỏe** | **Trong 1 SQL Transaction:**<br>1. `SELECT id FROM users WHERE id = :uid FOR UPDATE` *(khóa tuần tự chống đua với lưu Hồ sơ / lưu Nhật ký)*<br>2. `INSERT INTO user_consents (user_id, scope, policy_version, action) VALUES (:uid, 'health_data', :ver, 'withdrawn')`<br>3. `DELETE FROM health_profiles WHERE user_id = :uid`<br>4. `UPDATE meal_presets SET balance_score = NULL WHERE user_id = :uid`<br>5. `UPDATE weekly_plans SET goal_snapshot = NULL WHERE user_id = :uid`<br>6. Nếu User chọn **giữ nhật ký món ăn**: `UPDATE daily_logs SET target_snapshot_json = NULL, balance_score = NULL, after_feeling = NULL, note = NULL WHERE user_id = :uid` *(xóa sạch cả 4 trường nhạy cảm)*; nếu chọn **xóa nhật ký**: `DELETE FROM daily_logs WHERE user_id = :uid`<br>7. **`COMMIT`**<br>**Sau `COMMIT`:** Ghi 1 dòng kèm mốc thời gian & phiên bản chính sách (`{"event":"withdrawn","user_id":123,"policy_version":"1.0","keep_logs":true,"event_at":"2026-12-28T11:30:00+07:00"}`) vào tệp `tombstone_events.log` (đồng bộ ra kho **off-site** bằng **`cron` chạy `rclone`/`rsync` mỗi 15 phút**, không chờ tới lịch backup ngày). |
| **Xóa vĩnh viễn tài khoản** *(sau khi xác thực lại mật khẩu / Google)* | **Trong 1 SQL Transaction:**<br>1. `SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE` — **từ chối nếu đây là Admin `active` cuối cùng**<br>2. `DELETE FROM users WHERE id = :uid` *(tự `CASCADE` xóa `user_consents`, `health_profiles`, `auth_tokens`, `daily_logs`, `meal_presets`, `custom_meals`, `custom_meal_ingredients`, `weekly_plans`; tự `SET NULL` trên `dishes.allergen_verified_by`, `articles`, `contributions`, `contribution_revisions`, `admin_audit_logs` — **0 lỗi khóa ngoại**)*<br>3. **`COMMIT`**<br>**Sau `COMMIT`:**<br>4. Ghi 1 dòng kèm mốc thời gian (`{"event":"delete_user","user_id":123,"event_at":"2026-12-28T11:30:00+07:00"}`) vào `tombstone_events.log` (không lưu email; đồng bộ ra kho off-site mỗi 15 phút qua `cron`)<br>5. Xóa các job thư chờ gửi liên quan trong `storage/mail-queue/` (worker `send-mail-queue.php` cũng kiểm tra lại `users` & `auth_tokens` trước khi gửi) và hủy session hiện tại. |

### 7.2. Chiến lược sao lưu & khôi phục (`bin/backup-db.sh`)
1. **Sao lưu nhất quán không khóa bảng:** Dùng `mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4`.
2. **Mã hóa & lưu trữ ngoài máy chủ (off-site):** Nén `.sql.gz`, mã hóa bằng GPG/OpenSSL trước khi đồng bộ sang kho lưu trữ riêng ngoài máy chủ web; đặt thời hạn lưu trữ tối đa (VD `30 ngày`). Riêng tệp `tombstone_events.log` được mã hóa & đồng bộ ra kho off-site **mỗi 15 phút bằng 1 dòng `cron` (`rsync`/`rclone`)** (không cần code hàng đợi đẩy mạng bằng PHP).
3. **Chống tài khoản/hồ sơ đã xóa "sống lại" & tránh xóa nhầm người mới khi khôi phục:** Ngay sau khi nạp bản sao lưu vào MySQL, script khôi phục đọc tệp `tombstone_events.log` từ kho off-site:
   - Với từng sự kiện `delete_user`: chỉ chạy `DELETE FROM users WHERE id = :uid AND created_at <= :event_at`.
   - Với từng sự kiện `withdrawn`: kiểm tra nếu **không có bản ghi `granted` mới hơn `:event_at`** trong `user_consents` thì **bắt buộc chèn lại dòng rút đồng ý** `INSERT INTO user_consents (user_id, scope, policy_version, action, created_at) VALUES (:uid, 'health_data', :policy_version, 'withdrawn', :event_at)` (tránh trạng thái consent quay về `granted`), rồi xóa `health_profiles` và làm sạch `daily_logs`/`meal_presets`/`weekly_plans` tương ứng.
   - Cuối cùng, **script tính trước số nguyên `$next_id = max(current_max_id, max_tombstone_user_id) + 1`** rồi mới thực thi `ALTER TABLE users AUTO_INCREMENT = $next_id;` (MySQL không nhận biểu thức trực tiếp trong `ALTER TABLE`) để không bao giờ cấp lại ID của tài khoản đã xóa trước khi mở lại traffic web.
