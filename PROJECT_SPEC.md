# ĐẶC TẢ DỰ ÁN: TRỢ LÝ DINH DƯỠNG & KIỂM SOÁT BỮA SÁNG VIỆT

> **Tình trạng tài liệu:** Đặc tả sơ bộ hoàn chỉnh (SRS + SDD nền tảng)  
> **Định vị sản phẩm:** Nền tảng web cộng đồng phi lợi nhuận hỗ trợ phân tích dinh dưỡng, cá nhân hóa tùy biến và kiểm soát thói quen ăn sáng của người Việt — **100% không thanh toán online, 0đ giao dịch**.  
> **Nền tảng giao diện kế thừa:** Tận dụng hệ thống thiết kế (*Design System*) hiện có của dự án (*Food Lover — Bếp Sáng Việt*) làm mẫu, mở rộng tự do sang các trang và module mới theo nhu cầu thực tế.

---

## Mục lục
1. [Phạm vi và ràng buộc của dự án](#1-phạm-vi-và-ràng-buộc-của-dự-án)
2. [Các ràng buộc cốt lõi](#2-các-ràng-buộc-cốt-lõi)
3. [Các Role trong dự án](#3-các-role-trong-dự-án)
4. [Module và chức năng của từng Module](#4-module-và-chức-năng-của-từng-module)
   - [4.1. Quy tắc tính toán chuẩn (Nutrition Calculation & Scoring Rules)](#41-quy-tắc-tính-toán-chuẩn-nutrition-calculation--scoring-rules)
5. [Mô tả chi tiết chức năng từng Role](#5-mô-tả-chi-tiết-chức-năng-từng-role)
6. [Kiến trúc giao diện và danh sách màn hình](#6-kiến-trúc-giao-diện-và-danh-sách-màn-hình)
7. [Mô hình dữ liệu sơ bộ (Database Schema)](#7-mô-hình-dữ-liệu-sơ-bộ-database-schema)
8. [Luồng trạng thái và xử lý ngoại lệ](#8-luồng-trạng-thái-và-xử-lý-ngoại-lệ)
9. [Định hướng công nghệ và quy chuẩn thiết kế](#9-định-hướng-công-nghệ-và-quy-chuẩn-thiết-kế)
10. [Cấu trúc thư mục PHP chuẩn MVC](#10-cấu-trúc-thư-mục-php-chuẩn-mvc)

---

## 1. Phạm vi và ràng buộc của dự án

### 1.1. Bối cảnh & Lý do chọn đề tài
1. **Khoảng trống dữ liệu thực tế tại Việt Nam:** Đa số người Việt đi học, đi làm ăn sáng ngoài quán (*phở, bún, bánh mì, xôi, cơm tấm, cà phê phin...*) trong khoảng `15–20 phút`. Các ứng dụng tính calo quốc tế (MyFitnessPal, Yazio...) chủ yếu xoay quanh thực phẩm phương Tây, thiếu dữ liệu món Việt và **không tính được sự thay đổi dinh dưỡng khi người dùng tùy biến khẩu vị thực tế** (*ít bánh phở, bỏ nước béo, để riêng nước mắm, giảm sữa đặc, thêm trứng...*).
2. **Rủi ro âm thầm cho nhóm dạ dày, bệnh nền nhẹ và dị ứng:**
   - **Đau dạ dày / trào ngược:** Dễ chọn nhầm món quá chua, cay, nhiều dầu chiên hoặc uống cà phê đen khi bụng rỗng.
   - **Tiểu đường / tiền tiểu đường / buồn ngủ sớm sau ăn (*sugar crash*):** Bún, phở nhiều bánh, xôi nếp, cà phê sữa đặc có tải đường huyết và đường ẩn rất cao.
   - **Cao huyết áp:** Nước dùng hầm đậm, mắm tôm, nước mắm pha chứa lượng Natri (muối) cao bất ngờ. *(Lưu ý: nhóm **mỡ máu** và **gout** hiện **chưa hỗ trợ** do thiếu dữ liệu chuẩn hóa về chất béo bão hòa và purin trong bữa sáng Việt.)*
   - **Dị ứng thực phẩm ẩn:** Cá/nước mắm (phổ biến hầu hết món nước), tôm/cua giáp xác (bún riêu), nghêu/sò/ốc nhuyễn thể, đậu phộng (mì Quảng), hạt cây, lactose/sữa đặc (bạc xỉu, cà phê sữa), gluten (bánh mì).
3. **Giá trị kỹ thuật & khả năng triển khai (deploy) thật:**
   - Giải quyết bài toán thật bằng lập trình: tính ngưỡng cá nhân (`BMR/TDEE`), tính real-time tổ hợp `món gốc + tùy biến (+/-)`, chấm điểm cân bằng bữa ăn (`0–100`), đề xuất thay thế lành mạnh 1 chạm (*Smart Swap*) và phân tích phản hồi cơ thể sau ăn.
   - **Tự chủ 100% dữ liệu từ ngày đầu** (chuẩn hóa từ *Bảng thành phần thực phẩm Việt Nam — Viện Dinh dưỡng Quốc gia* và *USDA*), không phụ thuộc vào việc thuyết phục chủ quán cài phần mềm hay tích hợp POS.
   - **Không phát sinh rủi ro pháp lý thanh toán:** 100% phi thương mại, 0đ giao dịch online, không trung gian thu/giữ tiền *(riêng nghĩa vụ bảo vệ dữ liệu cá nhân theo Luật 91/2025 & NĐ 356/2025 cần người am hiểu pháp lý rà soát độc lập trước khi công bố rộng rãi)*.

### 1.2. Đối tượng người dùng mục tiêu
> **Phạm vi đối tượng áp dụng:** Chỉ phục vụ **người trưởng thành từ 18 tuổi trở lên** (mỗi tài khoản 1 hồ sơ cá nhân). **Không phục vụ** người dưới 18 tuổi, phụ nữ đang mang thai / cho con bú, và người có **bệnh thận, bệnh lý nặng cần phác đồ lâm sàng hoặc rối loạn ăn uống**.

| Nhóm người dùng | Bối cảnh sử dụng | Nhu cầu thực tế được giải quyết |
|---|---|---|
| **Sinh viên & Dân văn phòng (18–35 tuổi)** *(Nhóm chính)* | Ăn sáng ngoài quán 4–6 ngày/tuần, thời gian gấp (`10–15 phút`), thường kèm cà phê/đồ uống sáng, quan tâm vóc dáng và sự tỉnh táo. | Chọn nhanh combo *món ăn + đồ uống* đạt chuẩn calo/đạm, tránh nạp quá nhiều đường gây buồn ngủ lúc 10h sáng. |
| **Người đau dạ dày, tiền tiểu đường, cao huyết áp mức nhẹ (≥ 18 tuổi)** *(Nhóm chính)* | Buộc phải ăn ngoài do bận rộn, biết cần kiêng nhưng khó ước lượng đường/muối/dầu mỡ trong món sáng Việt. | Nhận cảnh báo trực quan (*Xanh / Vàng / Đỏ*) và thấy ngay mức giảm Calo/Đường/Natri khi chọn các tùy biến lành mạnh. |
| **Người có dị ứng / không dung nạp thực phẩm (≥ 18 tuổi)** *(Nhóm mở rộng)* | Lo ngại thành phần ẩn (cá/nước mắm, tôm/cua, nhuyễn thể, đậu phộng, sữa đặc/lactose, gluten). | Lưu danh sách dị ứng & không dung nạp vào hồ sơ để hệ thống tự động lọc, gắn nhãn chưa xác minh và cảnh báo đỏ mọi món xung đột. |

### 1.3. Trong phạm vi thực hiện (In-Scope)
- **Kho dữ liệu dinh dưỡng bữa sáng Việt chuẩn hóa:** Mốc 1A khởi chạy với **25–30 món** được đối chiếu trực tiếp từ *Bảng thành phần thực phẩm Việt Nam — Viện Dinh dưỡng Quốc gia* (kèm *USDA* bổ trợ và bảng định lượng `database/dish_recipes_ref.csv`), sau đó mở rộng lên `50–100+` món 3 miền (Bắc – Trung – Nam) và kho nguyên liệu cơ bản; đầy đủ 6 chỉ số cốt lõi (`Calo`, `Carb`, `Protein`, `Fat`, **`Đường tự do — free_sugar_g`**, `Natri`), chỉ số đường huyết (`GI`), khẩu phần chuẩn (`gram/ml`), từ điển 11 mã dị ứng/không dung nạp, trạng thái xác minh dị ứng và nguồn trích dẫn.
- **Tính ngưỡng cá nhân & tùy biến theo thời gian thực:** Tính `BMR / TDEE / Ngưỡng bữa sáng` (đầy đủ 6 chỉ số `Calo / Protein / Carb / Fat / Đường tự do / Natri`) theo thể trạng + mục tiêu + tình trạng sức khỏe nhẹ + dị ứng (áp dụng từ 18 tuổi trở lên, hỏi tình trạng mang thai/cho con bú); tùy biến món (*ít bánh, bỏ nước béo, ít sữa đặc, thêm trứng...*) tự động cộng cả biến động dị ứng (`add_allergens_json`) và cập nhật 6 chỉ số ngay tức thì.
- **So sánh 2 món, tự ghép nguyên liệu & tối ưu bữa sáng:** So sánh song song 2 món (mỗi món kèm tùy biến riêng), tự ghép món từ kho nguyên liệu chuẩn theo đơn vị đời thực, chấm điểm cân bằng (`0–100`), cảnh báo nhiều tầng và đề xuất **Smart Swap 1 chạm**.
- **Kiểm soát thói quen dài hạn:** Ghi nhật ký bữa sáng hằng ngày (1 bản ghi/ngày, hỗ trợ trạng thái *Bỏ bữa*, xóa bản ghi, không ghi đè im lặng khi trùng ngày), gắn nhãn cảm giác sau ăn trong vòng `48 giờ` tính từ cuối ngày ăn, xem biểu đồ xu hướng `7 / 30 ngày` và tự sinh lịch bữa sáng `7 ngày` **không lặp liên tiếp**.
- **Giáo dục dinh dưỡng & dữ liệu sống từ cộng đồng:** Thư viện phân tích 4 chương (*Story Modal*), trung tâm bài viết kiến thức, cổng đóng góp món mới/báo sai số và khu vực quản trị kiểm duyệt (kèm quản lý người dùng & nhật ký thao tác `admin_audit_logs`).

### 1.4. Ngoài phạm vi thực hiện (Out-of-Scope)
- **Không** có bất kỳ luồng thanh toán, đặt cọc, ví điện tử, gói hội viên trả phí hay dòng tiền nào trên website.
- **Không** bán hàng, không đặt bàn theo khung 15 phút, không xuất thẻ gọi món đưa chủ quán hay chia sẻ người mua hộ, không mô phỏng 2 quầy Bếp–Barista kiểu POS quán ăn.
- **Không** chẩn đoán bệnh lý, kê đơn thuốc, lập phác đồ điều trị y khoa thay thế bác sĩ; **không** tư vấn cho người có rối loạn ăn uống, người dưới 18 tuổi hoặc phụ nữ mang thai/cho con bú.
- **Không** cam kết món ăn tại quán hoàn toàn không chứa chất gây dị ứng (do rủi ro lây nhiễm chéo dụng cụ chế biến tại quán).
- **Không** xây mạng xã hội đăng bài tự do hay hệ thống review/chấm điểm nhà hàng đại trà.

### 1.5. Lộ trình triển khai 4 mốc (Release Roadmap)
*(Chia Phase 1 thành 2 mốc độc lập **1A** và **1B** để kiểm chứng giá trị sản phẩm & chất lượng dữ liệu trước khi gánh khối lượng hệ thống tài khoản.)*

| Mốc / Giai đoạn | Mục tiêu & Điều kiện đi tiếp | Các trang / phạm vi bàn giao |
|---|---|---|
| **Mốc 1A — Kiểm chứng giá trị (Chưa mở đăng ký)** | *Điều kiện đi tiếp (đo được, tách riêng 2 nhóm KPI):* Thử nghiệm với **tối thiểu `10` người dùng thật cùng xuất phát từ `3` bữa mẫu có điểm `< 100` (có vấn đề định sẵn)**: (1) *Hiệu quả tối ưu dinh dưỡng:* đạt **ít nhất `7/10` người cải thiện bữa sáng trong `< 30 giây`**; (2) *Hiểu biết an toàn dị ứng:* xác nhận qua câu hỏi sau phiên thử rằng người dùng phân biệt đúng **Điểm cân bằng dinh dưỡng khác với Cảnh báo dị ứng** và không chọn nhầm món xung đột; hỏi trực tiếp 10 người thử sau 1 tuần để ghi nhận mức độ quay lại dùng thực tế, và **bộ test tự động quét 100% tổ hợp `(món × tùy biến × mã dị ứng)` đạt 0 lỗi**; toàn bộ 25–30 món đã được đối chiếu đầy đủ với *Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)* trong `database/dish_recipes_ref.csv` (`source_verified_at` được ghi nhận) và vượt kiểm tra toán học `4×carb + 4×protein + 9×fat`.<br>*Thứ tự thực thi 4 bước:* (1) Viết `fixtures.json` từ §4.1 (gồm 3 ca biên phạt/đồ uống/trần tuyến tính + quy ước làm tròn PHP/JS) → (2) Viết `NutritionRules.php` (`rules_version`) + `nutrition-engine.js` qua 100% test → (3) Dựng lát cắt 5–15 món (4 trigger chỉ số trước) → (4) Nhập đủ 25–30 món (thêm trigger `condition`/`allergen`), đối chiếu nguồn Viện Dinh dưỡng & thử nghiệm người dùng. | • **Engine & Test:** Hoàn thiện `§4.1` (`NutritionRules.php` kèm `rules_version` + `nutrition-engine.js`) và bộ test dùng chung `tests/nutrition-rules.test/` (gồm test tổ hợp dị ứng tự động).<br>• **Trang Public:** `/`, `/calculator` (sàng lọc tuổi, thai kỳ, bệnh thận/bệnh nặng/rối loạn ăn uống & chọn 11 mã dị ứng/không dung nạp cho Guest), `/menus`, **`/menus/{slug}`** (SEO), Khay Bữa Sáng (có nút Hoàn tác Smart Swap), `/analysis`, `/about`, `/privacy`, và nút **Báo sai số/dị ứng nhanh** dẫn tới **Google Form (prefill sẵn tên món) / Email** *(0 bảng DB, 0 API mới ở 1A; gửi thông báo thẳng về Gmail Admin)*.<br>• **Dữ liệu & Migration:** **25–30 món** sao chiếu từ bảng *Viện Dinh dưỡng Quốc gia* (kèm `database/dish_recipes_ref.csv` & `seed.sql`), chạy Migration `001` qua `bin/migrate.php` (`schema_migrations`) trên nền PHP 8.4+ MVC *(tương thích PHP 8.5)* + MySQL 8.4 LTS *(Navbar chỉ hiện các trang đã có; API `/api/dishes` hỗ trợ `ETag`)*. |
| **Mốc 1B — Ra mắt có tài khoản & Admin tối thiểu** | *Điều kiện đi tiếp:* Kiểm thử đầy đủ luồng đăng ký, xác thực email, đổi email an toàn, quên mật khẩu, thu hồi phiên (`session_version`), xóa tài khoản (không lỗi FK), ghi/thay/xóa nhật ký, rà soát pháp lý (DPIA, đầu mối bảo vệ dữ liệu, quy trình sự cố 72h, vị trí server) và sao lưu/khôi phục DB (kèm bảng kỹ thuật `privacy_tombstones` đồng bộ off-site) thành công.<br>*Thứ tự triển khai:* Tài khoản & phiên → Đồng ý & hồ sơ → Nhật ký → Admin → Backup. | • **Auth & Pháp lý:** `/auth` (Email/Mật khẩu, rate-limit 2 tầng cặp `(email + IP)` + trần lỏng riêng `email`/`IP`, `auth_tokens` gắn `email`, gửi lại/đổi email bắt nhập mật khẩu, `users.session_version`, `MailService` gửi bất đồng bộ qua queue có `flock` & cron dọn hết hạn, `user_consents` đồng ý sức khỏe tùy chọn).<br>• **User:** `/account` (tab Hồ sơ sức khỏe có khóa lạc quan `version` & tab Quyền riêng tư/xuất JSON `POST /api/profile/export`/xóa tài khoản bắt nhập lại mật khẩu — cấm xóa Admin `active` cuối cùng), `/tracker` bản rút gọn 7 ngày chỉ gồm **Thêm / Thay thế (`PUT`) / Xóa (`DELETE` kiểm `expected_version`) / Bỏ bữa** *(Thay thế xóa `after_feeling`/`note` cũ và báo trước)*.<br>• **Admin tối thiểu & Vận hành:** `/admin/login` (rate-limit 2 tầng), CRUD món & tùy biến (`/admin/dishes` có nút ẩn khẩn cấp khi phát hiện sai dị ứng), quản lý/khóa người dùng (`/admin/users`, cấm tự khóa mình/khóa Admin cuối cùng; User `locked` vẫn có kênh yêu cầu xuất/xóa dữ liệu), ghi **`admin_audit_logs`** (ẩn email), Migration `002–003` (bảng 1B + `privacy_tombstones`), CLI `bin/migrate.php`, `bin/create-admin.php`, `bin/reset-admin-password.php`, `bin/user-privacy-cli.php`, `bin/backup-db.sh` (mã hóa off-site + export `privacy_tombstones` mỗi 15 phút), test `.htaccess` PHP-FPM thật. |
| **Giai đoạn 2 — Giữ chân người dùng & SEO** | *Điều kiện đi tiếp:* Có người dùng quay lại ghi nhật ký đều nhiều tuần liên tiếp. | `/compare` (So sánh 2 món kèm tùy biến), `/tracker` đầy đủ (biểu đồ `7 / 30 ngày`, cảm giác sau ăn trong 48h, nhận xét thói quen), **Bữa sáng mẫu (`meal_presets`)** trên `/account`, `/gallery` (Story 4 bước), **Google OAuth 1 chạm** trên domain HTTPS thật, đồng bộ Khay đa tab, Admin quản lý Smart Swap + Story + Dashboard cơ bản (`dish_daily_stats`) + giao diện xem `admin_audit_logs` đầy đủ `before/after`. |
| **Giai đoạn 3 — Cộng đồng & Mở rộng** | Mở rộng theo nhu cầu đo được thực tế từ dữ liệu GĐ 2. | `/custom-meal` + kho nguyên liệu, `/meal-plan` (Thực đơn 7 ngày), `/knowledge` & `/knowledge/{slug}` (lọc HTML bằng HTML Purifier), `/contribute` + kiểm duyệt nguyên tử (`contribution_revisions`), khóa lạc quan `version` đầy đủ, Dashboard nâng cao, mở rộng `50–100+` món 3 miền. |

---

## 2. Các ràng buộc cốt lõi

| Nhóm ràng buộc | Quy định bắt buộc của hệ thống |
|---|---|
| **1. Pháp lý & Tài chính** | Tuyệt đối **0đ giao dịch online**: không thu tiền, không đặt cọc, không trung gian thanh toán, không bán gói thành viên trả phí (mọi tài khoản người dùng đều miễn phí 100%). |
| **2. An toàn Y tế** | Bắt buộc hiển thị **Miễn trừ trách nhiệm y tế** rõ ràng ở trang chủ, trang tính chỉ số, trang phân tích bữa sáng và trang giới thiệu: **dự án không có bác sĩ hay chuyên gia dinh dưỡng lâm sàng trực tiếp tham gia thẩm định**; mọi số liệu được tổng hợp và sao chiếu theo khẩu phần tham khảo từ *Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)* và *USDA* bổ trợ, kết hợp ngưỡng khuyến nghị phổ thông (WHO/Viện Dinh dưỡng), không thay thế chẩn đoán hay phác đồ y khoa. |
| **3. Độ tin cậy Dữ liệu** | Mọi món ăn và nguyên liệu đều phải công khai **định lượng khẩu phần chuẩn** (ví dụ: *1 tô phở tiêu chuẩn ~550g gồm 180g bánh phở, 70g thịt bò...*) và **nguồn tham chiếu** (*Bảng thành phần thực phẩm Việt Nam — Viện Dinh dưỡng Quốc gia* / *USDA*), không ước lượng cảm tính. |
| **4. Quyền riêng tư & Dữ liệu sức khỏe (Luật 91/2025/QH15 & NĐ 356/2025/NĐ-CP — Cách 2 + Deferred Sign-up)** | • **Guest 100% cục bộ:** Toàn bộ công cụ cho `Guest` (`G1–G6`, kể cả phân tích Khay & dùng thử Thực đơn 7 ngày ở GĐ 3) chạy hoàn toàn phía Client (`localStorage` + JS engine), **không gửi dữ liệu dị ứng/bệnh nền/hồ sơ sức khỏe của `Guest` lên Server** (kể cả qua `POST /api/analyze`) và **không đưa tình trạng sức khỏe lên URL query** (G2 dùng `#fragment` / `sessionStorage` để không lọt vào access log); cung cấp nút xóa sạch dữ liệu cục bộ trên máy dùng chung.<br>• **Nghĩa vụ pháp lý dữ liệu nhạy cảm (trước Mốc 1B):** Tình trạng sức khỏe là **dữ liệu cá nhân nhạy cảm** theo **Luật 91/2025/QH15** & **NĐ 356/2025/NĐ-CP** (hiệu lực `01/01/2026`, thay thế NĐ 13/2023; không mặc nhiên hưởng miễn trừ DPIA cho đơn vị nhỏ khi trực tiếp xử lý dữ liệu nhạy cảm). Trước khi mở đăng ký Mốc 1B cần người am hiểu pháp lý xác nhận: hồ sơ đánh giá tác động (DPIA), đầu mối bảo vệ dữ liệu, quy trình thông báo sự cố lộ dữ liệu trong **72 giờ**, và hồ sơ chuyển dữ liệu xuyên biên giới nếu hosting/SMTP/backup đặt ngoài lãnh thổ VN.<br>• **Đồng ý tùy chọn, tách khỏi đăng ký:** Không bắt buộc đồng ý lưu dữ liệu sức khỏe mới được tạo tài khoản; khi chưa đồng ý thì `daily_logs` lưu `target_snapshot_json = NULL` & `balance_score = NULL` (và giữ nguyên `NULL` lịch sử kể cả khi User đồng ý về sau rồi bổ sung cảm giác). Chỉ lưu `health_profiles` khi `User` chủ động đồng ý (ghi lịch sử vào `user_consents`).<br>• **Không lưu thông tin sàng lọc thừa:** Câu hỏi mang thai/cho con bú, bệnh thận, bệnh nặng, rối loạn ăn uống chỉ dùng sàng lọc từ chối ngay trên client, **không lưu vào DB**.<br>• **Quyền rút đồng ý & xóa dữ liệu sạch 100%:** Khi `User` rút đồng ý, hệ thống ghi `withdrawn` vào `user_consents`, **xóa ngay** `health_profiles`, nếu chọn **giữ nhật ký món ăn** thì đặt **`NULL` cả 4 trường (`target_snapshot_json`, `balance_score`, `after_feeling`, `note`)** hoặc xóa toàn bộ `daily_logs`, đồng thời làm sạch các bảng mở rộng theo mốc (`meal_presets.balance_score = NULL` từ GĐ 2; `weekly_plans.goal_snapshot = NULL` từ GĐ 3); **ghi sự kiện vào bảng kỹ thuật `privacy_tombstones` ngay trong cùng SQL Transaction** (đồng bộ off-site mỗi 15 phút) để khôi phục backup không làm "sống lại" hồ sơ cũ. Cung cấp quyền **xem / xuất JSON (`POST /api/profile/export`) / xóa vĩnh viễn tài khoản** (kể cả kênh yêu cầu xuất/xóa dữ liệu riêng cho tài khoản đang bị `locked`).<br>• **Giới hạn quyền Admin:** Admin **không có giao diện hay API xem** `health_profiles`, `daily_logs`, `after_feeling`, `note` của người dùng và không có chức năng mạo danh (impersonation).<br>• Các trang `custom-meal` và `meal-plan` cho phép `Guest` dùng thử trước, chỉ mở modal đăng nhập khi bấm **Lưu** (*Deferred Sign-up*).<br>• **Quy tắc đồng bộ khi đăng nhập:** Nếu Server đã có hồ sơ sức khỏe thì **giữ bản Server** (hỏi người dùng nếu khác bản tạm); chỉ nhập dữ liệu tạm từ `localStorage` khi tài khoản chưa có hồ sơ **và** đã có đồng ý dữ liệu sức khỏe. |
| **5. Trải nghiệm & Hiệu năng** | Thiết kế **Mobile-first** (tra cứu và tối ưu xong 1 bữa sáng trong `< 30 giây` bằng một tay), áp dụng `loading="lazy"` cho ảnh dưới màn hình đầu tiên, đảm bảo Accessibility (mọi cảnh báo màu sắc đều kèm **icon + nhãn chữ**, nút chạm tối thiểu `44×44px`). |
| **6. Bảo mật & Vận hành** | Vận hành trên hạ tầng phổ biến chi phí thấp hỗ trợ **PHP 8.4+** và **MySQL 8.4 LTS** *(không dùng PHP 8.2 hay MySQL 8.0 đã/sắp hết vòng đời hỗ trợ)*. Toàn bộ truy vấn DB dùng PDO Prepared Statements, băm mật khẩu `password_hash`, gọi `session_regenerate_id(true)` sau đăng nhập, kiểm tra `users.status = 'active'` **và `users.session_version`** ở mọi request (thu hồi ngay phiên cũ khi đổi/đặt lại mật khẩu hoặc liên kết Google), bảo vệ `CSRF` cho mọi thao tác ghi, escape output (và HTML Purifier cho `content_html`), cố định múi giờ `Asia/Ho_Chi_Minh` cho cả PHP & MySQL, phân quyền chặt `/admin/*`, ràng buộc `WHERE user_id = $_SESSION['user_id']` chống **IDOR**, và có quy trình **sao lưu mã hóa ngoài máy chủ & khôi phục DB định kỳ** (có thời hạn lưu trữ và danh sách ID đã xóa). |
| **7. An toàn Dị ứng & Không dung nạp thực phẩm (Allergen & Intolerance Safety)** | • **Từ điển 11 mã chuẩn cố định (`config/app.php`, kèm thuộc tính `kind` = `allergy` / `intolerance` / `other` để hiển thị mô tả chính xác trên UI):** `fish` (`allergy`: cá, nước mắm, mắm cá), `crustacean_shellfish` (`allergy`: giáp xác — tôm, cua, ghẹ), `mollusk` (`allergy`: nhuyễn thể — nghêu, sò, ốc, mực, bạch tuộc), `peanut` (`allergy`: đậu phộng/lạc), `tree_nut` (`allergy`: hạt cây — hạt điều, hạnh nhân, óc chó...), `egg` (`allergy`: trứng), `dairy_lactose` (`intolerance`: dị ứng sữa / không dung nạp lactose, sữa đặc), `gluten` (`intolerance`: lúa mì / gluten, bánh mì), `soy` (`allergy`: đậu nành, nước tương), `sesame` (`allergy`: mè/vừng), và **`other`** (`other`: chất cần tránh khác ngoài danh sách). *(Yếu tố cay không xếp vào dị ứng mà xử lý qua mã rủi ro dạ dày `stomach_spicy` và khẩu vị mặc định `default_prefs_json`.)*<br>• **Quy tắc `other`:** Người dùng chọn `other` sẽ **không bao giờ thấy huy hiệu Xanh** (tối đa là Vàng kèm nhắc tự kiểm tra thành phần với người bán) và **không được gắn nhãn "an toàn" ở Smart Swap**.<br>• **Dị ứng của bữa ăn = hợp của `dishes.allergens_json` và `dish_modifiers.add_allergens_json`** (VD: tick *"thêm trứng"* phải tự động cộng mã `egg`). Nếu món gốc có chất dị ứng (VD: đậu phộng) mà người dùng bấm *"bỏ đậu phộng"*, hệ thống **vẫn giữ cảnh báo Đỏ** kèm giải thích nguy cơ lây nhiễm chéo tại quán.<br>• Món có `allergen_verified = false` mang nhãn **Chưa xác minh** (vàng); `Guest` **chưa khai dị ứng** (hoặc bị Safari xóa hồ sơ tạm) **tuyệt đối không hiển thị màu Xanh** mà hiện Vàng kèm thông báo *"Chưa kiểm tra dị ứng của bạn"*.<br>• Mọi cảnh báo dị ứng phải kèm câu lưu ý bắt buộc: *"Quán ăn có thể dùng chung dụng cụ chế biến — hãy hỏi trực tiếp người bán trước khi ăn."* |

---

## 3. Các Role trong dự án

Hệ thống gồm đúng **3 Role** rõ ràng, tinh gọn theo đúng mô hình sản phẩm thực tế (**Cách 2**):

1. **`Guest` (Khách vãng lai — Chưa đăng nhập):** Truy cập tự do từ Google/link chia sẻ, sử dụng ngay toàn bộ công cụ tra cứu, tính ngưỡng, so sánh, phân tích & tối ưu bữa sáng mà không gặp rào cản đăng nhập (dữ liệu tạm lưu trên trình duyệt `localStorage`). Được dùng thử giao diện tự ghép món & sinh thực đơn 7 ngày.
2. **`User` (Người dùng đã đăng nhập miễn phí):** Người dùng đăng ký tài khoản miễn phí (`Email/Mật khẩu` từ Giai đoạn 1, bổ sung **Google OAuth 1 chạm** ở Giai đoạn 2) để đồng bộ hồ sơ sức khỏe đa thiết bị, mở khóa lưu trữ dài hạn trên Database (Nhật ký, Món tự tạo, Bữa sáng mẫu, Thực đơn 7 ngày) và tham gia đóng góp dữ liệu cho cộng đồng. *(Không phải gói hội viên trả phí.)*
3. **`Admin` (Quản trị viên hệ thống):** Người vận hành và kiểm duyệt nội dung; chịu trách nhiệm quản trị kho món ăn, tùy biến, nguyên liệu chuẩn, câu chuyện 4 bước, bài viết kiến thức, phê duyệt đóng góp từ cộng đồng và theo dõi số liệu vận hành.

### Ma trận phân quyền tổng quan theo Role & Trạng thái tài khoản
| Nhóm tính năng | `Guest` | `User` (Miễn phí) | `Admin` |
|---|:---:|:---:|:---:|
| Tính `BMR/TDEE`, Gợi ý 10s, Tra cứu & Tùy biến, So sánh 2 món | Có (lưu tạm) | Có (đồng bộ DB) | Có |
| Phân tích Khay Bữa Sáng & Smart Swap, Xem Story 4 bước & Kiến thức | Có | Có | Có |
| Dùng thử Tự ghép món & Sinh Thực đơn 7 ngày | Có (dùng thử) | Có (lưu & quản lý) | Có |
| Lưu Hồ sơ sức khỏe, Món của tôi, Bữa sáng mẫu, Nhật ký & Biểu đồ | Yêu cầu đăng nhập lúc bấm Lưu | Có *(riêng Hồ sơ cần consent)* | **Không xem dữ liệu sức khỏe User** |
| Gửi đóng góp món mới / Báo sai số | Yêu cầu đăng nhập | Có *(cần xác thực email)* | Có |
| Quản trị CRUD Kho món, Nguyên liệu, Nội dung, Kiểm duyệt, Khóa User | Không | Không | **Chỉ Admin** *(không mạo danh User)* |

| Trạng thái tài khoản | Công cụ công khai | Ghi Nhật ký | Lưu Hồ sơ sức khỏe | Gửi Đóng góp |
|---|:---:|:---:|:---:|:---:|
| `Guest` | Có | Không | Chỉ cục bộ `localStorage` | Không |
| `User` chưa xác thực email | Có | Có | Chỉ khi `user_consents` = `granted` | **Không** |
| `User` đã xác thực email | Có | Có | Chỉ khi `user_consents` = `granted` | **Có** |
| `User` Google chưa hoàn tất `birth_date` | Có | **Không** | **Không** | **Không** |
| `User` bị khóa (`status = 'locked'`) | Như `Guest` sau khi hủy phiên | **Không** | **Không** | **Không** |

---

## 4. Module và chức năng của từng Module

Hệ thống được tổ chức thành **8 Module** độc lập, liên kết mạch lạc theo luồng sử dụng:

| STT | Tên Module | Các trang thuộc Module | Vai trò & Chức năng chính |
|---|---|---|---|
| **1** | **Tính chỉ số cơ thể & Hồ sơ Sức khỏe** | `calculator`, `account`, `auth` | Tính `BMR / TDEE / Ngưỡng bữa sáng` theo mục tiêu & tình trạng sức khỏe nhẹ; đăng ký/đăng nhập; đồng bộ hồ sơ dị ứng & khẩu vị mặc định. |
| **2** | **Từ điển Dinh dưỡng & Tùy biến Real-time** | `index`, `menus` | Widget gợi ý nhanh 10 giây; kho món sáng 3 miền có lọc 2 tầng (danh mục + bệnh nền/dị ứng/`GI` + tìm kiếm không dấu); Modal tùy biến tính lại 6 chỉ số tức thì. |
| **3** | **So sánh Món ăn & Tự ghép Nguyên liệu** | `compare`, `custom-meal` | Đặt 2 món (kèm tùy biến riêng) song song để đối chiếu 6 chỉ số & nhận kết luận; tự tạo món cá nhân từ kho nguyên liệu chuẩn theo đơn vị thực tế. |
| **4** | **Khay Bữa Sáng, Phân tích & Smart Swap** | `Offcanvas Khay`, `analysis` | Cộng dồn dinh dưỡng cả bữa; chấm điểm cân bằng (`0–100`); vẽ tỉ lệ Macro; cảnh báo xung đột dị ứng/bệnh nền; gợi ý thay thế lành mạnh 1 chạm (*Smart Swap*). |
| **5** | **Nhật ký Dinh dưỡng & Thực đơn 7 Ngày** | `tracker`, `meal-plan` | Lưu bữa sáng đã ăn theo ngày; gắn nhãn **cảm giác khoảng 2 giờ sau ăn (được nhập trong 48 giờ)**; biểu đồ xu hướng `7 / 30 ngày`; nhận diện thói quen lệch ngưỡng; tự sinh & khóa lịch sáng 7 ngày. |
| **6** | **Khám phá Trực quan & Trung tâm Kiến thức** | `gallery`, `knowledge`, `about` | Thư viện món kèm *Story Modal 4 chương* phân tích dinh dưỡng; bài viết kiến thức có trích dẫn khoa học; minh bạch phương pháp tính & miễn trừ y tế. |
| **7** | **Đóng góp Cộng đồng & Phản hồi Sai số** | `contribute` | Cho phép người dùng (`User`) đề xuất món vùng miền mới hoặc báo cáo sai lệch định lượng kèm nguồn tham chiếu và theo dõi trạng thái kiểm duyệt. |
| **8** | **Quản trị Dữ liệu & Kiểm duyệt Hệ thống** | `/admin/*` | Quản trị CRUD kho món, bộ tùy biến, quy tắc Smart Swap, kho nguyên liệu, Story 4 chương, bài viết kiến thức; kiểm duyệt đóng góp và xem thống kê vận hành. |

### Sơ đồ kiến trúc chức năng tổng thể
```mermaid
flowchart TD
    Root["Hệ thống Trợ Lý Dinh Dưỡng & Kiểm Soát Bữa Sáng Việt"]

    Root --> M1["Module 1: Tính chỉ số & Hồ sơ Sức khỏe"]
    Root --> M2["Module 2: Từ điển Dinh dưỡng & Tùy biến"]
    Root --> M3["Module 3: So sánh & Tự ghép Nguyên liệu"]
    Root --> M4["Module 4: Khay Bữa Sáng, Phân tích & Smart Swap"]
    Root --> M5["Module 5: Nhật ký & Thực đơn 7 Ngày"]
    Root --> M6["Module 6: Khám phá 4 Bước & Kiến thức"]
    Root --> M7["Module 7: Đóng góp Cộng đồng"]
    Root --> M8["Module 8: Quản trị & Kiểm duyệt"]

    M1 --> M1a["Tính BMR / TDEE / Ngưỡng bữa sáng"]
    M1 --> M1b["Lưu mục tiêu, bệnh nền nhẹ, dị ứng, khẩu vị mặc định"]

    M2 --> M2a["Gợi ý nhanh 10 giây tại Trang chủ"]
    M2 --> M2b["Lọc đa tầng (Nhóm món, Bệnh nền, Dị ứng, GI, Search)"]
    M2 --> M2c["Modal tùy biến tính real-time 6 chỉ số & cảnh báo"]

    M3 --> M3a["So sánh 2 món song song (kèm tùy biến riêng)"]
    M3 --> M3b["Tự ghép nguyên liệu theo đơn vị thực tế -> Món của tôi"]

    M4 --> M4a["Cộng dồn Khay Bữa Sáng (Offcanvas)"]
    M4 --> M4b["Chấm điểm cân bằng (0-100) & Biểu đồ Macro"]
    M4 --> M4c["Đề xuất tối ưu 1 chạm (Smart Swap)"]

    M5 --> M5a["Ghi Nhật ký & Cảm giác ~2h sau ăn (nhập trong 48h)"]
    M5 --> M5b["Biểu đồ xu hướng 7 / 30 ngày & Nhận xét thói quen"]
    M5 --> M5c["Sinh lịch bữa sáng 7 ngày không lặp liên tiếp"]

    M6 --> M6a["Story Modal 4 chương phân tích dinh dưỡng từng món"]
    M6 --> M6b["Bài viết Kiến thức, Minh bạch nguồn & Miễn trừ y tế"]

    M7 --> M7a["Đề xuất món mới / Báo sai số kèm nguồn tham chiếu"]
    M7 --> M7b["Theo dõi trạng thái kiểm duyệt"]

    M8 --> M8a["CRUD Món, Tùy biến, Smart Swap, Nguyên liệu, Nội dung"]
    M8 --> M8b["Duyệt đóng góp cộng đồng & Thống kê vận hành"]
```

### Luồng nghiệp vụ cốt lõi của người dùng
```mermaid
flowchart LR
    S1["1. Tính ngưỡng sáng\n(/calculator)"] --> S2["2. Tra cứu & Tùy biến\n(/menus hoặc /compare)"]
    S2 --> S3["3. Gom vào Khay\n(Offcanvas)"]
    S3 --> S4["4. Phân tích & Smart Swap\n(/analysis)"]
    S4 --> S5["5. Ghi Nhật ký\n(/tracker - Deferred Sign-up)"]
    S5 --> S6["6. Ghi cảm giác ~2h sau ăn\n(trong 48h) & Tối ưu (/meal-plan)"]
```

---

### 4.1. Quy tắc tính toán chuẩn (Nutrition Calculation & Scoring Rules)

> **Lưu ý nguồn tham chiếu, Versioning & Chuẩn làm tròn PHP/JS:** Dự án không có chuyên gia dinh dưỡng tham gia nội bộ; mọi số liệu món ăn được sao chiếu từ *Bảng thành phần thực phẩm Việt Nam — Viện Dinh dưỡng Quốc gia* (kèm *USDA* bổ trợ) và ngưỡng tham khảo phổ thông (WHO / Viện Dinh dưỡng), đối chiếu minh bạch trong `database/dish_recipes_ref.csv`. Toàn bộ hằng số, công thức và trọng số được định nghĩa tập trung tại **1 nguồn duy nhất** (`app/Services/NutritionRules.php` gắn hằng số **`rules_version`**, VD `'1.0'`), xuất ra JSON (kèm `dataset_version` và `rules_version`) cho `nutrition-engine.js` dùng chung, lưu `rules_version` vào snapshot lịch sử và kiểm chứng chéo bằng bộ test `tests/nutrition-rules.test/`.  
> **Quy ước độ chính xác & làm tròn thống nhất PHP 8.4 ↔ JS:** (1) Mọi tổng dinh dưỡng `kcal, carb_g, protein_g, fat_g, free_sugar_g` tính trên số thực và làm tròn nửa lên về **1 chữ số thập phân** (`round($v, 1, PHP_ROUND_HALF_UP)` / `Math.round((v + Number.EPSILON) * 10) / 10`); `sodium_mg`, `target_*` (trừ `max_free_sugar_g`), `score_cap` và `BalanceScore` làm tròn về **số nguyên** (`round($v, 0, PHP_ROUND_HALF_UP)` / `Math.round(v + Number.EPSILON)`). (2) Khi so sánh ngưỡng vượt/thiếu (`>`, `<=`, `>= 15%`), dùng sai số dung sai **`1e-9`** để triệt tiêu sai lệch biểu diễn IEEE-754 giữa PHP `float` và JS `Number`.

#### a) Công thức BMR, TDEE, Ngưỡng Calo, Macro, Đường tự do & Natri *(chỉ áp dụng cho người ≥ 18 tuổi, không mang thai / cho con bú)*
- **Kiểm tra BMI trước khi chọn mục tiêu:** `BMI = cân_nặng(kg) / (chiều_cao(m))²`. Nếu **`BMI < 18.5`** (thiếu cân), hệ thống **không cho chọn mục tiêu *Giảm cân*** (chỉ mở *Giữ dáng* hoặc *Tăng cơ*).
- **BMR (Mifflin-St Jeor):**
  - Nam: `10 × cân_nặng(kg) + 6.25 × chiều_cao(cm) − 5 × tuổi + 5`
  - Nữ: `10 × cân_nặng(kg) + 6.25 × chiều_cao(cm) − 5 × tuổi − 161`
- **TDEE:** `BMR × hệ số vận động` (`1.2` Ít vận động / `1.375` Nhẹ / `1.55` Trung bình / `1.725` Năng động).
- **Mục tiêu Calo ngày & Sàn an toàn:**
  - **Sàn Calo ngày bắt buộc:** `daily_floor = max(nữ ? 1200 : 1500, BMR)` *(không bao giờ hạ mục tiêu ngày xuống thấp hơn BMR)*.
  - *Giảm cân:* `daily_target = max(daily_floor, TDEE − 400)`.
  - *Giữ dáng:* `daily_target = TDEE`.
  - *Tăng cơ:* `daily_target = TDEE + 250`.
- **Ngưỡng Calo & Macro bữa sáng (`target_kcal` & 3 chỉ số đa lượng):**
  - Tỉ lệ bữa sáng: *Giảm cân* `25%` • *Giữ dáng* `27%` • *Tăng cơ* `30%` của `daily_target`.
  - **Phân bổ Macro bữa sáng (`20% Protein / 55% Carb / 25% Fat`):**
    - `target_protein_g = round((target_kcal × 0.20) / 4)`
    - `target_carb_g = round((target_kcal × 0.55) / 4)`
    - `target_fat_g = round((target_kcal × 0.25) / 9)`
- **Ngưỡng mặc định khi khách chưa lập hồ sơ (đủ 6 chỉ số để tính điểm thống nhất):** `500 kcal`, **`Protein 25 g`**, **`Carb 69 g`**, **`Fat 14 g`**, `Đường tự do 10 g`, `Natri 600 mg`.
- **Bảng trần Đường tự do (`free_sugar_g`) & Natri (`sodium_mg`) bữa sáng (1 bảng duy nhất, không mâu thuẫn):**

| Chỉ số | Ngưỡng mặc định | Nhóm bệnh nền áp dụng mức siết |
|---|---:|---|
| **Đường tự do (`free_sugar_g`)** | **`10 g`** | Tiền tiểu đường (`prediabetes`): **`6 g`** |
| **Natri (`sodium_mg`)** | **`600 mg`** | Cao huyết áp (`hypertension`): **`500 mg`** |

- **Nguồn suy luận `free_sugar_g`:** Vì *Bảng thành phần thực phẩm Việt Nam* không tách sẵn cột *đường tự do* cho món chế biến, Mốc 1A ghi rõ trong `database/dish_recipes_ref.csv` lượng đường bổ sung của từng công thức tham khảo (*đường mía, sữa đặc, siro, mật ong...* đối chiếu theo bảng Viện Dinh dưỡng / nhãn dinh dưỡng chuẩn) và công khai phương pháp tính trên trang `/about`.
- **Xử lý công bằng cho Natri món nước Việt (chống *Alert Fatigue*):** Không hạ giả ngưỡng để tô phở `1.600mg` Natri thành Xanh. Giữ đúng cảnh báo Đỏ nếu uống hết nước dùng, đồng thời hiển thị song song **mức Natri ước tính sau tùy biến *"Không húp hết nước dùng"* tính trực tiếp từ `dish_modifiers.delta_sodium_mg` của chính món đó** (không dùng tỷ lệ phần trăm ước lượng chung) để người dùng thấy rõ mức giảm thực tế.

#### b) Bộ 4 Mã Rủi Ro Định Tính & Quy tắc Huy hiệu Trạng Thái An Toàn (`Xanh / Vàng / Đỏ`)
- **Nguyên tắc tách rạch ròi định lượng vs định tính:**
  - Mọi rủi ro đo được bằng số (**Đường tự do `free_sugar_g`, Natri `sodium_mg`, Calo**) **chỉ đánh giá bằng bảng ngưỡng siết ở §4.1a trên tổng số liệu SAU TÙY BIẾN** *(không gắn cứng mã bệnh nền theo `free_sugar_g > 6` hay `sodium_mg > 500`, để mức Vàng và các tùy biến như "không húp nước dùng" hoạt động chính xác)*.
  - `dishes.caution_conditions_json` **chỉ chứa 4 mã nguyên nhân rủi ro định tính cụ thể** (tránh bấm *"bỏ ớt"* xóa nhầm cảnh báo chua/chiên ngập dầu, và **không lưu trùng `prediabetes_high_gi`** vì đã suy trực tiếp từ `dishes.gi_level = 'high'`).
  - **Phạm vi `gi_level` & Nhãn trên thẻ món:** Chỉ số đường huyết `gi_level` chỉ dùng để lọc và cảnh báo định tính ở **cấp từng món** (không tự suy diễn GI tổng của cả bữa hỗn hợp). Mọi thẻ món trên `/menus` phải ghi rõ **"Đánh giá theo ngưỡng 1 bữa sáng"** để người dùng không bất ngờ khi ghép 2 món Xanh thành Đỏ trong Khay; riêng đồ uống có tag `caffeine` hiển thị thêm ghi chú nhỏ *"Nên dùng kèm món ăn nếu bạn đau dạ dày"* ngay trên thẻ món.
- **Bộ 3 nhóm bệnh nền hỗ trợ (`config/app.php`) ánh xạ sang rủi ro định tính *(quy tắc cảnh báo sản phẩm mang tính tham khảo; mỡ máu & gout hiện chưa hỗ trợ)*:**
  - Nhóm `stomach` *(Đau dạ dày / trào ngược)* → **Đỏ**: gồm 3 mã trong `caution_conditions_json`: **`stomach_spicy`** *(cay)*, **`stomach_acidic`** *(chua)*, **`stomach_fried_fat`** *(chiên ngập dầu)*. Riêng đồ uống giàu caffeine gắn tag **`caffeine`** trong `dishes.tags_json` và phát sinh cảnh báo `stomach` (**Đỏ**) ở cấp **Khay** khi Khay có món `caffeine` **nhưng không có món ăn nào thuộc `dish_type` là `soup` hoặc `dry`** (*bụng rỗng*).
  - Nhóm `hypertension` *(Cao huyết áp)* → **Vàng**: mã **`hypertension_fermented`** *(mắm tôm, dưa muối đậm — Natri số liệu vẫn đánh giá riêng qua trần siết `500 mg` sau tùy biến)*.
  - Nhóm `prediabetes` *(Tiền tiểu đường)* → **Vàng**: **suy trực tiếp từ `dishes.gi_level = 'high'`** *(1 nguồn sự thật duy nhất; Đường tự do số liệu vẫn đánh giá riêng qua trần siết `6 g` sau tùy biến)*.
- **Định nghĩa rủi ro định tính còn hiệu lực (sau tùy biến):** Tập mã rủi ro hiệu lực của món = `dishes.caution_conditions_json \ dish_modifiers.remove_conditions_json` (cộng thêm quy tắc `gi_level = 'high'` cho `prediabetes` và `caffeine` bụng rỗng ở cấp Khay). Ví dụ: món vừa cay vừa chua (`["stomach_spicy","stomach_acidic"]`), chọn *"bỏ ớt"* (`["stomach_spicy"]`) sẽ **chỉ gỡ `stomach_spicy` và giữ nguyên cảnh báo `stomach_acidic`**. **Quy tắc gỡ này chỉ áp dụng cho rủi ro định tính bệnh nền, tuyệt đối không áp dụng cho dị ứng.**
- *(Tập dị ứng của bữa ăn luôn là hợp `dishes.allergens_json ∪ dish_modifiers.add_allergens_json`; bấm tùy biến "bỏ thành phần dị ứng" không bao giờ gỡ mã dị ứng gốc của món vì nguy cơ nhiễm chéo. Huy hiệu Xanh phản ánh dữ liệu đã xác minh hiện có, không phải cam kết tuyệt đối không nhiễm chéo tại quán.)*

| Huy hiệu (`Food Safety Status`) | Điều kiện áp dụng (tính trên số liệu & mã hiệu lực **sau tùy biến**) |
|---|---|
| **Đỏ (Hạn chế / Cảnh báo)** | Có bất kỳ chỉ số chính (`Calo`, `Đường tự do`, `Natri`) `> 150%` ngưỡng **hoặc** chứa chất dị ứng/không dung nạp người dùng đã khai báo **hoặc** còn ít nhất 1 mã rủi ro mức Đỏ thuộc nhóm `stomach` (`stomach_spicy`, `stomach_acidic`, `stomach_fried_fat` hoặc `caffeine` khi bụng rỗng). |
| **Vàng (Cân nhắc / Chưa xác minh)** | Không rơi vào Đỏ, **và** thỏa ít nhất 1 điều kiện: (1) có chỉ số nằm trong **`> 100%` đến `150%`** ngưỡng; (2) còn rủi ro mức Vàng (`hypertension_fermented` hoặc `dishes.gi_level = 'high'` với `prediabetes`); (3) món có `allergen_verified = false` (*Chưa xác minh dị ứng*); (4) người dùng **chưa khai báo dị ứng** (hoặc bị trình duyệt xóa hồ sơ tạm) → hiển thị kèm nhãn *"Chưa kiểm tra dị ứng của bạn"*; (5) người dùng chọn mã **`other`** (*chất cần tránh khác ngoài danh sách*). |
| **Xanh (Phù hợp theo dữ liệu hiện có)** | Chỉ khi **đồng thời** đạt: người dùng đã xác nhận tình trạng dị ứng (kể cả chọn *"Không có"*) **và không chọn `other`**, `allergen_verified = true`, không còn xung đột dị ứng hoặc rủi ro định tính (cả Đỏ lẫn Vàng), và toàn bộ `Calo`, `Đường tự do`, `Natri` sau tùy biến đều **`≤ 100%`** ngưỡng. |

#### c) Công thức Điểm Cân Bằng Dinh Dưỡng (`Nutrition Balance Score`: `0–100 điểm` — độc lập với Trạng Thái An Toàn)
*(Mức phạt vượt ngưỡng dùng mẫu số **`limit` / `target_kcal`** — trừ hết trọng số khi vượt `200%` ngưỡng để tránh nới điểm quá lỏng cho món Đỏ; đồng thời tính song song **tổng phạt không cắt trần `raw_uncapped_penalty`** dùng riêng cho Smart Swap nên các cải thiện thực ở vùng `> 200%` như giảm Natri `2.000 → 1.600 mg` vẫn được chấp nhận.)*

`raw_score = 100 − (P_sugar + P_kcal + P_sodium + P_protein + P_macro)`  
`raw_uncapped_penalty = U_sugar + U_kcal + U_sodium + P_protein + P_macro`

| Thành phần phạt | Công thức cắt trần (`P_*`, dùng cho điểm hiển thị) | Phần không cắt trần (`U_*`, dùng cho Smart Swap) | Trần trừ |
|---|---|---|---:|
| **`P_sugar` (Vượt Đường tự do)** | Nếu `actual > limit`: `25 × min(1, (actual − limit) / limit)`; ngược lại `0` | `25 × max(0, (actual − limit) / limit)` | `-25` |
| **`P_kcal` (Vượt HOẶC Thiếu Calo)** | • Nếu `calo > target_kcal`: `25 × min(1, (calo − target_kcal) / target_kcal)`<br>• Nếu `calo < 0.70 × target_kcal`: `25 × (1 − calo / (0.70 × target_kcal))`<br>• Nếu trong `[70%, 100%]`: `0` | • Vượt: `25 × (calo − target_kcal) / target_kcal`<br>• Thiếu: giữ nguyên công thức `P_kcal` | `-25` |
| **`P_sodium` (Vượt Natri)** | Nếu `actual > limit`: `20 × min(1, (actual − limit) / limit)`; ngược lại `0` | `20 × max(0, (actual − limit) / limit)` | `-20` |
| **`P_protein` (Thiếu Protein)** | Đặt `min_pro = 0.75 × target_protein_g`. Nếu `protein < min_pro`: `15 × min(1, (min_pro − protein) / min_pro)`; ngược lại `0` | Bằng `P_protein` | `-15` |
| **`P_macro` (Lệch Carb / Fat)** | Chỉ áp dụng khi **`calo ≥ 0.35 × target_kcal`**: trừ `15` nếu `fat > 1.20 × target_fat_g` **hoặc** `(4 × carb_g) / calo > 0.70`; ngược lại `0` | Bằng `P_macro` | `-15` |

- **Trần tăng tuyến tính mượt cho bữa quá ít năng lượng (bỏ vách đứng cứng `150 kcal`):** Đặt `r = calo / target_kcal`:
  - Nếu `r ≤ 0.35`: `score_cap = 45` *(kèm nhãn "Chưa đủ năng lượng cho một bữa sáng hoàn chỉnh")*.
  - Nếu `0.35 < r < 0.55`: `score_cap = round(45 + ((r − 0.35) / 0.20) × 55)` *(tăng tuyến tính mượt từ `45` lên `100`, triệt tiêu hoàn toàn bước nhảy đột ngột `174 → 176 kcal`)*.
  - Nếu `r ≥ 0.55`: `score_cap = 100`.
  - `BalanceScore = min(score_cap, clamp(0, 100, round(raw_score)))`.
- **Quy tắc hiển thị độc lập (chống hiểu nhầm an toàn):** **Điểm Cân Bằng Dinh Dưỡng (`Nutrition Balance Score`)** và **Trạng Thái An Toàn (`Food Safety Status`)** là 2 hệ độc lập. Nếu bữa ăn bị **Đỏ do dị ứng hoặc bệnh nền**, giao diện bắt buộc đặt **banner cảnh báo Đỏ lên trên cùng với mức ưu tiên thị giác cao hơn điểm số** và tắt lời khen cạnh điểm (VD không khen *"Xuất sắc 95/100"* khi món chứa đậu phộng).

#### d) Điều kiện kích hoạt, lọc & quy tắc áp dụng Smart Swap vào Khay
- **6 trigger kích hoạt (`smart_swaps.trigger_metric`):** *(Lát cắt 5–15 món đầu Mốc 1A triển khai 4 trigger chỉ số trước; bổ sung `condition` & `allergen` khi đủ 25–30 món.)*
  - `sugar`, `sodium`, `kcal`: khi vượt `> 100%` ngưỡng (riêng `kcal` kích hoạt cả khi thiếu `< 70%` mục tiêu).
  - `protein`: khi bữa sáng thiếu đạm (`< 75%` `target_protein_g`) → gợi ý tùy biến hoặc món bổ sung tăng đạm.
  - `condition`: khi có ít nhất 1 rủi ro định tính còn hiệu lực thuộc `condition_code` (`stomach`/`prediabetes`/`hypertension`, hoặc vi phạm `caffeine` bụng rỗng).
  - `allergen`: khi món bị cảnh báo Đỏ do trùng mã dị ứng/không dung nạp cụ thể người dùng đã khai báo *(không kích hoạt trigger `allergen` cho riêng mã `other`)*.
- Một phương án thay thế (`target_dish_id` hoặc `target_modifier_id`, chỉ chọn bản ghi có `smart_swaps.status = 'active'`) chỉ được hiển thị nếu thỏa **đồng thời 4 điều kiện**:
  1. **Giải quyết đúng nguyên nhân kích hoạt:**
     - `sugar` / `sodium` / vượt `kcal`: **giảm tối thiểu `15%`** chỉ số vượt ngưỡng.
     - Thiếu `kcal` / `protein`: **tăng tối thiểu `15%`** chỉ số bị thiếu (hoặc đưa vào vùng đạt chuẩn `≥ 70%` calo / `≥ 75%` đạm).
     - `condition`: làm giảm số rủi ro định tính đang hiệu lực của đúng `condition_code` (qua món khác hoặc tùy biến có `remove_conditions_json`).
     - `allergen`: loại bỏ hoàn toàn các mã dị ứng cụ thể người dùng đã khai báo.
  2. **Ràng buộc cải thiện dinh dưỡng theo loại trigger (dùng `raw_uncapped_penalty` tránh loại oan khi chạm trần):**
     - Trigger chỉ số (`sugar`, `sodium`, `kcal`, `protein`): **`raw_uncapped_penalty` sau khi đổi phải GIẢM thực sự** *(không đòi điểm hiển thị cắt trần phải tăng, nên không loại oan món vượt trần sâu hay đồ uống giảm đường làm calo giảm nhẹ)*.
     - Trigger định tính (`condition`): **`raw_uncapped_penalty` KHÔNG ĐƯỢC TĂNG** và `BalanceScore` không giảm.
     - Trigger `allergen`: **không yêu cầu giảm phạt / tăng điểm** (ưu tiên an toàn tính mạng).
  3. **Không làm phát sinh chỉ số Đỏ mới** (ví dụ không giảm đường hay tăng đạm nhưng kéo Natri vọt lên Đỏ).
  4. **An toàn dị ứng & Quy tắc với `other`:** Không chứa mã dị ứng cụ thể của người dùng (tính cả `add_allergens_json`); nếu người dùng có khai báo dị ứng hoặc với trigger `allergen`, bắt buộc món đích có `allergen_verified = true`. Riêng khi người dùng có chọn **`other`**, mọi gợi ý Smart Swap tối ưu dinh dưỡng **không được gắn nhãn "an toàn"** mà phải kèm ghi chú *"Tham khảo dinh dưỡng — hệ thống chưa xác minh được chất dị ứng khác của bạn, hãy hỏi trực tiếp người bán"*.
- **Quy tắc hiển thị & áp dụng Smart Swap vào Khay Bữa Sáng:**
  - Hiển thị **tối đa `3` gợi ý** sắp theo `priority` tăng dần (kèm trạng thái rõ ràng *"Hiện chưa có gợi ý thay thế tối ưu hơn"* nếu không có phương án đạt 4 điều kiện) và luôn có **nút Hoàn tác (Undo) 1 chạm** trên Khay sau khi áp dụng.
  - Định danh mỗi dòng trong Khay = `(dish_id + tập modifier_ids đã sắp xếp)`, giới hạn `qty` `1..5` mỗi dòng (tối đa `15` đơn vị toàn Khay).
  - Nếu đích là **`target_modifier_id`** *(bắt buộc thuộc chính `source_dish_id`, ép bằng khóa ngoại ghép `(source_dish_id, target_modifier_id)` ở DB)*: bật tùy biến đó trên đúng dòng món nguồn trong Khay (tự gỡ tùy biến xung đột cùng `group_code` nếu `is_exclusive = 1`), giữ nguyên số lượng (`qty`), tính lại toàn Khay.
  - Nếu đích là **`target_dish_id`**: thay dòng món nguồn bằng món đích, **giữ nguyên `qty`**, **xóa danh sách tùy biến cũ** của món nguồn; nếu món đích (với danh sách tùy biến rỗng) đã có sẵn trong Khay thì cộng dồn `qty`, sau đó tính lại toàn Khay.

---

## 5. Mô tả chi tiết chức năng từng Role

Hệ thống gồm **21 chức năng riêng biệt**: `Guest` có **7 chức năng** (`G1–G7`), `User` có **14 chức năng** (kế thừa `G1–G7` + **7 chức năng riêng** `M1–M7`), `Admin` có **7 chức năng** (`A1–A7`).

### 5.1. Role `Guest` (Khách vãng lai) — **7 chức năng**
| Mã | Tên chức năng | Mô tả chi tiết nghiệp vụ |
|---|---|---|
| **G1** | Tính chỉ số cơ thể, dị ứng & ngưỡng bữa sáng | Nhập giới tính, ngày sinh (`birth_date`, kiểm tra chính xác `≥ 18` tuổi, tối đa `100`), chiều cao (`100–230cm`), cân nặng (`30–200kg`), **câu hỏi sàng lọc từ chối đối tượng ngoài phạm vi (mang thai / cho con bú, bệnh thận, bệnh lý nặng cần phác đồ lâm sàng, rối loạn ăn uống)** *(chỉ dùng sàng lọc trên client, **không lưu vào DB**)*, mức vận động, mục tiêu (*giảm cân — tự chuyển sang Giữ dáng & thông báo nếu `BMI < 18.5`*), bệnh nền nhẹ theo 3 nhóm chuẩn (`stomach`, `prediabetes`, `hypertension`; **mỡ máu & gout chưa hỗ trợ**) và **11 mã Dị ứng & Không dung nạp chuẩn** (`fish`, `crustacean_shellfish`, `mollusk`, `peanut`, `tree_nut`, `egg`, `dairy_lactose`, `gluten`, `soy`, `sesame`, `other`, kèm tùy chọn *"Tôi không có"*). Tính 6 chỉ số ngưỡng bữa sáng theo §4.1 và lưu tạm vào `localStorage` kèm `schema_version` & `rules_version`. |
| **G2** | Gợi ý bữa sáng nhanh 10 giây | Ngay tại Hero trang chủ, người dùng chọn nhanh *Mục tiêu* + *Thời gian ăn* + *Tình trạng bụng* (ánh xạ tới `dishes.tags_json`: `stomach_friendly`, `light`, `high_protein`, `low_sugar`...) → Mốc 1A điều hướng sang `/menus` bằng **`#fragment` / `sessionStorage`** (không đưa tình trạng sức khỏe lên URL query để tránh lọt vào access log server). |
| **G3** | Tra cứu, xem chi tiết SEO (`/menus/{slug}`), lọc đa tầng & tùy biến | Tìm kiếm không dấu qua `dishes.search_text`; lọc theo danh mục, `region`, `dish_type`, `GI`, bệnh nền và dị ứng; xem trang chi tiết món riêng `/menus/{slug}` phục vụ SEO. Trong Modal tùy biến, chặn chọn xung đột theo `group_code` + `is_exclusive`, cộng cả `add_allergens_json`, Alpine.js tính lại ngay 6 chỉ số và gắn huy hiệu `Xanh / Vàng / Đỏ` theo §4.1b. |
| **G4** | So sánh 2 món song song | *(GĐ 2)* Chọn bất kỳ 2 món (mỗi bên gắn tùy biến riêng) → hiển thị 6 thanh chỉ số đối chiếu trực quan, tỉ lệ Macro, `GI` và kết luận gợi ý món tối ưu hơn với hồ sơ hiện tại. |
| **G5** | Quản lý Khay Bữa Sáng, Phân tích & Smart Swap | Thêm/xóa/tăng giảm món vào Offcanvas Khay Bữa Sáng (tính toán phía client trên dữ liệu cache kèm `dataset_version`; đồng bộ đa tab bổ sung ở GĐ 2); mở `/analysis` xem tổng 6 chỉ số, biểu đồ Macro, **Điểm cân bằng (`0–100`)**, cảnh báo nhiều tầng (gồm lưu ý lây nhiễm chéo dị ứng) và bấm **1 chạm áp dụng Smart Swap** theo §4.1d. |
| **G6** | Xem Phân tích 4 bước, Kiến thức, Minh bạch nguồn & Quyền riêng tư | Xem *Story Modal 4 chương* (GĐ 2), bài viết kiến thức (GĐ 3), nguồn trích dẫn (*Viện Dinh dưỡng Quốc gia / USDA*), Miễn trừ y tế (`/about`) và **Chính sách Quyền riêng tư (`/privacy`)**. |
| **G7** | Đăng ký / Đăng nhập / Xác thực Email / Quên mật khẩu (*Deferred Sign-up*) | *(Mốc 1B)* Đăng ký miễn phí bằng Email/Mật khẩu + ngày sinh `birth_date` (`≥ 18` tuổi); **đồng ý lưu dữ liệu sức khỏe là tùy chọn** (tách riêng khỏi đăng ký, ghi vào `user_consents`). Gửi email xác thực (`auth_tokens` gắn chặt cột `email` — chỉ chấp nhận khi khớp `users.email`), hỗ trợ **gửi lại email xác thực**, **đổi email nhập sai** (bắt buộc nhập lại mật khẩu hiện tại và hủy toàn bộ token cũ) và **quên/đặt lại mật khẩu** (trả cùng 1 thông báo trung tính, tăng `users.session_version` để thu hồi mọi phiên đang mở). Cho phép lưu nhật ký ngay trước khi xác thực email; chỉ khóa đóng góp `M7` nếu chưa xác thực. **GĐ 2:** bổ sung Google OAuth 1 chạm (có bước hoàn tất `birth_date` & đồng ý tùy chọn sau OAuth — nếu thoát giữa chừng thì chặn API ghi tới khi hoàn tất; nếu có tài khoản local trùng email nhưng chưa xác thực thì xóa mật khẩu cũ, tăng `session_version` rồi liên kết). Đăng nhập xong áp dụng quy tắc **giữ bản Server nếu đã có hồ sơ** (nếu chưa đồng ý thì giữ hồ sơ tạm cục bộ, không tự đẩy lên Server). |

### 5.2. Role `User` (Người dùng đã đăng nhập miễn phí) — **14 chức năng** *(7 của Guest + 7 chức năng riêng)*
| Mã | Tên chức năng riêng | Mô tả chi tiết nghiệp vụ |
|---|---|---|
| **M1** | Quản lý Hồ sơ Sức khỏe & Quyền dữ liệu cá nhân | *(Mốc 1B)* Lưu và đồng bộ đa thiết bị hồ sơ sức khỏe (`health_profiles` kèm `rules_version`, tự tính lại ngưỡng khi đổi tuổi hoặc đổi `rules_version`; chỉ lưu khi `user_consents` hiệu lực). Khu vực **Quyền riêng tư & Dữ liệu** theo Luật 91/2025 & NĐ 356/2025: xem lịch sử/rút đồng ý (xóa ngay `health_profiles`, đặt `meal_presets.balance_score = NULL`, `weekly_plans.goal_snapshot = NULL`; nếu giữ `daily_logs` thì đặt `NULL` cả 4 cột `target_snapshot_json`, `balance_score`, `after_feeling`, `note`, hoặc xóa luôn nhật ký), **xuất toàn bộ dữ liệu JSON**, và **xóa vĩnh viễn tài khoản** (cấm xóa Admin `active` cuối cùng; hủy token & mail queue; ghi tombstone ngoài DB). **Chống thao tác trái phép trên máy chung:** cả **xuất JSON** và **xóa tài khoản** bắt buộc **nhập lại mật khẩu hiện tại** (tài khoản local) hoặc **xác thực lại phiên Google gần đây** (GĐ 2). Tài khoản bị `locked` vẫn có kênh yêu cầu xuất/xóa dữ liệu riêng. |
| **M2** | Tự ghép nguyên liệu & lưu "Món của tôi" | *(GĐ 3 — Guest dùng thử, bấm Lưu kích hoạt `G7`)* Chọn nguyên liệu từ kho chuẩn theo đơn vị thực tế, tính tổng 6 chỉ số bằng Alpine.js và lưu dạng snapshot (có cờ `is_stale` cảnh báo khi Admin sửa nguyên liệu gốc). |
| **M3** | Lưu & tái sử dụng "Bữa sáng mẫu" (Presets) | *(GĐ 2)* Lưu các combo đã tối ưu trên `/analysis` thành mẫu cá nhân; 1 chạm nạp lại vào Khay hoặc ghi nhanh vào Nhật ký (tự kiểm tra món/tùy biến đã bị `archived`). |
| **M4** | Ghi, Thay thế, Xóa Nhật ký bữa sáng, Đánh dấu Bỏ bữa & Cảm giác sau ăn | *(Mốc 1B rút gọn 7 ngày chỉ gồm **Thêm / Thay thế / Xóa / Bỏ bữa**; GĐ 2 bổ sung cảm giác sau ăn & biểu đồ)* Quy tắc **mỗi ngày 1 bản ghi (`UNIQUE(user_id, log_date)`)**, chống bấm đúp khi tạo mới bằng `client_request_id` (`UNIQUE(user_id, client_request_id)` → trùng trả `200 OK` idempotent), hỗ trợ **xóa bản ghi (`DELETE /api/logs/{id}` kiểm `expected_version`)** và đánh dấu **"Bỏ bữa (`skipped`)"** (không tính vào trung bình; có hoàn tác nhanh vài giây). Khi `User` **chưa đồng ý** (hoặc đã rút đồng ý) dữ liệu sức khỏe, Server lưu **`target_snapshot_json = NULL` và `balance_score = NULL`** (biểu đồ ẩn đường ngưỡng) và **`DailyLogService` chặn ghi `after_feeling` & `note`** (kiểm trực tiếp `user_consents` sau `SELECT ... FOR UPDATE` trên `users`). **Không upsert im lặng:** nếu ngày đã có bản ghi, Server trả **`409 Conflict` (`errors.code = 'DUPLICATE_DATE'`)** kèm bản ghi cũ & `version` để User chọn **Thay thế / Hủy** (bắt buộc gửi `expected_version`; khi Thay thế thì **xóa `after_feeling` và `note` cũ và báo trước**). Client gửi `log_date` dự định, Server kiểm hợp lệ trong cửa sổ `7 ngày` gần nhất theo giờ VN `Asia/Ho_Chi_Minh` (tránh lỗi lưu qua nửa đêm), cấm ngày tương lai. GĐ 2 bổ sung gắn **cảm giác khoảng 2 giờ sau ăn (`energized` / `normal` / `sleepy` / `bloated` / `stomach_pain`) trong vòng `48 giờ` tính từ cuối ngày `log_date`**. |
| **M5** | Xem Biểu đồ xu hướng `7 / 30 ngày` & Nhận xét thói quen | *(GĐ 2)* Biểu đồ diễn biến `Calo`, `Đường tự do`, `Natri`, `Protein` đối chiếu với `target_snapshot_json` của từng ngày (ẩn đường ngưỡng nếu `target_snapshot_json IS NULL`); loại trừ các ngày *Bỏ bữa* khỏi trung bình và bỏ qua các ngày thiếu cảm giác khi phân tích mẫu hình. Nhận xét về `after_feeling` luôn dùng ngôn ngữ **tương quan chủ quan** (VD *"Bạn thường ghi nhận buồn ngủ vào các ngày nhiều đường tự do"*), **không khẳng định quan hệ nhân quả y khoa**. |
| **M6** | Sinh & tùy chỉnh Thực đơn Sáng 7 ngày tự động | *(GĐ 3 — Guest dùng thử sinh lịch **100% trên Client JS**, bấm Lưu kích hoạt `G7`)* Loại trừ tuyệt đối dị ứng, món chưa xác minh dị ứng (`allergen_verified = false` khi có dị ứng) và **món Đỏ theo bệnh nền** để sinh lịch **Thứ 2 → Chủ nhật không lặp liên tiếp** (`≥ 3` món an toàn: luân phiên đa dạng; `2` món: luân phiên kèm nhãn *"Ít lựa chọn"*; `1` món: xếp cách ngày; `0` món: để trống kèm gợi ý `/custom-meal`); lưu với `UNIQUE(user_id, week_start_date)` và khóa lạc quan theo cột `version`. **Tái kiểm tra dị ứng:** mỗi lần mở `/meal-plan`, hệ thống tự kiểm tra lại dị ứng hiện hành của User lên cả 7 ngày; ngày đã `locked = true` nếu vi phạm dị ứng mới vẫn hiện cảnh báo Đỏ nổi bật (khóa ngày không miễn trừ cảnh báo dị ứng). |
| **M7** | Gửi Đóng góp món mới, Tự rút & Báo cáo sai số | *(GĐ 3 — yêu cầu `email_verified_at IS NOT NULL`)* Kiểm tra trùng theo `search_text`; gửi mới kèm `base_dish_version` (nếu báo sai số), cập nhật lưu vào `contribution_revisions`, **tự rút (`withdrawn`)**, và theo dõi phản hồi từ Admin. |

### 5.3. Role `Admin` (Quản trị viên) — **7 chức năng**
| Mã | Tên chức năng | Mô tả chi tiết nghiệp vụ |
|---|---|---|
| **A1** | Đăng nhập & phân quyền Quản trị | *(Mốc 1B)* Xác thực qua `/admin/login` (tài khoản Admin đầu tiên tạo qua CLI `bin/create-admin.php`), gọi `session_regenerate_id(true)`, bảo vệ bằng CSRF và `AdminMiddleware` kiểm tra `role = 'admin'` & `status = 'active'` trên mỗi request. |
| **A2** | Quản lý Kho Món Sáng, Tùy biến & Quy tắc Smart Swap | *(Mốc 1B: Món + Tùy biến; GĐ 2: UI Smart Swap)* Thêm / sửa / **ẩn mềm (`archived`)** món & tùy biến (`add_allergens_json`, `remove_conditions_json`, `group_code`, `is_exclusive`, `status`); sửa tùy biến tự tăng `dishes.version` và `dataset_meta.dataset_version`. Validate khoảng chỉ số hợp lệ, **cảnh báo khi `kcal` lệch xa `4×carb + 4×protein + 9×fat`**. **Quy tắc tự hạ xác minh dị ứng:** tự động đặt `allergen_verified = false` mỗi khi sửa một trong các trường `serving_desc`, `serving_weight_g`, `allergens_json`, `add_allergens_json` **hoặc thêm tùy biến mới**; chỉ Admin được bật lại `allergen_verified = true` bằng **thao tác xác nhận riêng** (có ghi `admin_audit_logs`). Ghi thao tác vào `admin_audit_logs` ngay từ Mốc 1B (bổ sung diff đầy đủ `before/after` ở GĐ 2). |
| **A3** | Quản lý Kho Nguyên liệu Chuẩn | *(GĐ 3)* Thêm / sửa / **ẩn mềm (`archived`)** nguyên liệu (cấm xóa cứng khi còn liên kết `custom_meal_ingredients`), tự bật `is_stale = true` cho `custom_meals` bị ảnh hưởng và ghi `admin_audit_logs`. |
| **A4** | Quản lý Story Phân tích 4 bước & Bài viết Kiến thức | *(Story GĐ 2, Bài viết GĐ 3)* Biên tập 4 chương *Story Modal* và CRUD bài viết kiến thức (lọc nội dung `content_html` bằng **HTML Purifier** chống XSS). |
| **A5** | Kiểm duyệt Đóng góp & Báo sai số từ Cộng đồng | *(GĐ 3)* Xem hàng đợi `contributions` & lịch sử `contribution_revisions`, đối chiếu `base_dish_version`; gói bước **duyệt đóng góp + cập nhật `dishes`** trong **1 SQL Transaction** kèm chuyển trạng thái nguyên tử `WHERE status = :expected` và khóa lạc quan `dishes.version`. |
| **A6** | Xem Bảng thống kê vận hành (Dashboard) | *(GĐ 2 cơ bản, GĐ 3 nâng cao)* Tổng hợp từ **`dish_daily_stats`** (ghi qua `POST /api/stats/event`) và **`daily_logs`**: tổng `User`, tổng lượt ghi nhật ký, Top món xem/thêm khay nhiều nhất, tỷ lệ vượt ngưỡng từ nhật ký và số đóng góp chờ duyệt. |
| **A7** | Quản lý & Khóa/Mở khóa Tài khoản Người dùng | *(Mốc 1B)* Xem danh sách thông tin vận hành tối thiểu (`id`, `email`, trạng thái xác thực, `status`, `last_login_at` — **tuyệt đối không có quyền xem `health_profiles`, `daily_logs`, `after_feeling`, `note`** và không mạo danh User), tìm kiếm tài khoản và thực hiện **Khóa (`locked`) / Mở khóa (`active`)** (kèm tăng `session_version` để đẩy phiên ngay ở request tiếp theo qua `AuthMiddleware`) và ghi vào `admin_audit_logs` (**ẩn email trong `before_json`/`after_json`** để không tồn dư PII sau khi xóa tài khoản). **Chặn tự khóa hệ thống:** tuyệt đối **không cho Admin tự khóa chính mình** hoặc **khóa tài khoản Admin đang hoạt động (`active`) cuối cùng**. |

---

## 6. Kiến trúc giao diện và danh sách màn hình

Tổng cộng hệ thống có **23 màn hình** phân bổ rõ theo từng Role (`11` màn hình Public/Guest, `5` màn hình User, `7` màn hình Admin), cùng **3 thành phần dùng chung** trên toàn site:
- **Header + Navbar 3 cụm** (`partials/header.php`): Logo trái — các mục điều hướng chính giữa **chỉ hiển thị những trang đã triển khai ở mốc hiện tại** *(Mốc 1A/1B: Trang chủ, Tính ngưỡng, Từ điển, Phân tích, Giới thiệu; GĐ 2 thêm So sánh, Thư viện; GĐ 3 thêm Kiến thức)* — Cụm nút phải (*Khay Bữa Sáng* kèm huy hiệu số món + nút *Tài khoản* bật từ Mốc 1B).
- **Offcanvas Khay Bữa Sáng** (`partials/tray-offcanvas.php`): Hiển thị danh sách món trong khay, cộng dồn nhanh `Calo / Đường tự do / Natri` phía client, nút tăng giảm/xóa và nút đi tới `/analysis`.
- **Footer + Thanh Miễn trừ Y tế** (`partials/footer.php`): Logo, tóm tắt tuyên bố miễn trừ trách nhiệm y tế & dị ứng, liên kết tới `/about`, `/privacy` và các trang đã mở.

### 6.1. Nhóm màn hình Công khai (`Guest` & `User`) — **11 màn hình**
| # | Route (URL) | Mã chức năng | Thành phần chính trên trang (Wireframe Components) |
|---|---|---|---|
| **1** | `/` | `G2` | *(Mốc 1A)* Hero ảnh món động + **Widget Gợi ý nhanh 10 giây** (điều hướng bộ lọc dựng sẵn sang `/menus`); Khối giới thiệu giá trị kiểm soát bữa sáng; Section *Chất lượng & cân bằng dinh dưỡng*; Lưới 6 món phổ biến; Banner *Cặp Sáng Cân Bằng*. |
| **2** | `/calculator` | `G1` | *(Mốc 1A)* Form 2 cột (Thông số cơ thể theo `birth_date` ≥ 18 tuổi, **câu hỏi sàng lọc mang thai / cho con bú** *(không lưu DB)*, mục tiêu — khóa *Giảm cân* nếu `BMI < 18.5`, 3 nhóm bệnh nền chuẩn `stomach / prediabetes / hypertension` *(ghi rõ mỡ máu & gout chưa hỗ trợ)* & **11 mã Dị ứng & Không dung nạp chuẩn** cho Guest); Card kết quả `BMR / TDEE / 6 chỉ số bữa sáng` cập nhật tức thì; Nút **Áp dụng ngưỡng**. |
| **3** | `/menus` | `G3` | *(Mốc 1A)* Thanh lọc tầng 1 (Nhóm món, `region`, `dish_type`) & tầng 2 (`GI`, `tags_json`, Bệnh nền, Dị ứng, Tìm kiếm không dấu qua `search_text`); Thẻ món kèm huy hiệu `Xanh/Vàng/Đỏ` (nhãn *Chưa xác minh* nếu `allergen_verified=false` hoặc *Chưa kiểm tra dị ứng* nếu chưa khai); **Modal Tùy biến Real-time** (chặn loại trừ `is_exclusive`, cộng `add_allergens_json`, gỡ bệnh nền định tính qua `remove_conditions_json`) & nút *Thêm vào Khay*. |
| **4** | `/menus/{slug}` | `G3` | *(Mốc 1A — SEO)* Trang chi tiết riêng cho từng món ăn: thẻ `<title>`/`meta` chuẩn SEO, bảng định lượng khẩu phần chuẩn, 6 chỉ số dinh dưỡng, danh sách dị ứng & nguồn trích dẫn, tùy biến trực tiếp và nút *Thêm vào Khay* / liên kết tới Story 4 bước (GĐ 2). |
| **5** | `/compare` | `G4` | *(GĐ 2)* 2 bảng chọn Món A & Món B (mỗi cột có chọn món + tùy biến riêng); 6 thanh bar so sánh trực quan; So sánh tỉ lệ Macro & `GI`; Khối **Gợi ý lựa chọn tối ưu**. |
| **6** | `/analysis` | `G5` | *(Mốc 1A)* Danh sách món từ Khay (trạng thái rỗng nếu Khay trống); Vòng điểm **Cân bằng bữa sáng (`0–100`)** + Biểu đồ Macro; 6 thanh tiến độ so với ngưỡng; Cảnh báo nhiều tầng (kèm mức Natri ước tính sau tùy biến *không húp hết nước dùng* lấy trực tiếp từ `delta_sodium_mg` của món & lưu ý lây nhiễm chéo dị ứng); Thẻ **Smart Swap 1 chạm**; Nút *Ghi Nhật ký* (Mốc 1B) & *Lưu Bữa sáng mẫu* (GĐ 2) kích hoạt Deferred Sign-up nếu là Guest. |
| **7** | `/gallery` | `G6` | *(GĐ 2)* Thanh lọc danh mục; Lưới ảnh món ăn kèm huy hiệu *Phân tích 4 chương*; **Story Modal 4 bước** (Khung ảnh lớn + Nội dung + 4 thẻ chọn chương + Điều hướng `← / →` + Nút dẫn tới `/menus/{slug}`). |
| **8** | `/knowledge` & `/knowledge/{slug}` | `G6` | *(GĐ 3)* Trang danh sách bài viết lọc theo chủ đề (*Đường ẩn, Dạ dày, GI, Đạm sáng...*) và trang chi tiết bài viết có trích dẫn khoa học + thẻ liên kết chéo sang `/menus/{slug}`. |
| **9** | `/about` | `G6` | *(Mốc 1A)* Phương pháp tính (§4.1); Bảng trích dẫn nguồn *Viện Dinh dưỡng Quốc gia & USDA*; Khối **Miễn trừ trách nhiệm y tế & dị ứng** nổi bật; Liên kết tới `/privacy`. |
| **10** | `/privacy` | `G6` | *(Mốc 1A — Luật 91/2025/QH15 & NĐ 356/2025/NĐ-CP)* Chính sách quyền riêng tư & dữ liệu sức khỏe nhạy cảm, phiên bản chính sách (`policy_version`), phạm vi lưu trữ `Guest` vs `User`, mục đích xử lý và hướng dẫn quyền xem/xuất/rút đồng ý/xóa dữ liệu. |
| **11** | `/auth` | `G7` | *(Mốc 1B)* Tab **Đăng nhập**, **Đăng ký miễn phí** (Email, Mật khẩu, `birth_date` ≥ 18 tuổi; **đồng ý lưu dữ liệu sức khỏe tách riêng là tùy chọn**), **Xác thực Email / Gửi lại / Đổi email nhập sai** (bắt nhập lại mật khẩu hiện tại, hủy token cũ) và **Quên / Đặt lại mật khẩu** (tăng `session_version`); bổ sung nút **Tiếp tục với Google** ở GĐ 2 (kèm bước hoàn tất hồ sơ bắt buộc sau OAuth). |

### 6.2. Nhóm màn hình Cá nhân (`User` đã đăng nhập miễn phí) — **5 màn hình**
> **Quy tắc tách quyền *Deferred Sign-up* (bắt buộc tuân thủ khi cấu hình Router & `AuthMiddleware`):**
> - **Mở công khai cho cả `Guest` (KHÔNG gắn `AuthMiddleware`):** `GET /custom-meal` và `GET /meal-plan` *(dùng thử sinh lịch tuần cho Guest chạy 100% phía Client JS, không gửi dị ứng của Guest lên Server)*.
> - **Bắt buộc gắn `AuthMiddleware` (kiểm tra `users.status = 'active'`, `users.session_version` và `birth_date IS NOT NULL` khi ghi DB trên mỗi request):** 3 màn hình cá nhân thuần túy (`GET /account`, `GET /tracker`, `GET /contribute`) và toàn bộ endpoint **ghi vào Database** (`POST/PATCH/DELETE /api/logs`, `POST /api/custom-meals`, `POST /api/meal-plan/save`, `POST /api/presets`, `POST /api/contributions`).

| # | Route (URL) | Mã chức năng | Thành phần chính trên trang (Wireframe Components) |
|---|---|---|---|
| **12** | `/account` | `M1`, `M3` | *(Mốc 1B — `AuthMiddleware`)* **Mốc 1B:** Tab *Hồ sơ Sức khỏe* (bật/lưu khi đã đồng ý trong `user_consents`) & Tab *Quyền riêng tư & Dữ liệu* (xem lịch sử đồng ý, rút đồng ý kèm tùy chọn giữ/xóa nhật ký, **xuất JSON & xóa tài khoản bắt nhập lại mật khẩu / xác thực lại Google**, đổi email chưa xác thực, đổi mật khẩu, đăng xuất — có tùy chọn xóa sạch dữ liệu cục bộ máy chung). **GĐ 2:** thêm Tab *Bữa sáng mẫu (Presets)*. **GĐ 3:** thêm Tab *Món của tôi*. |
| **13** | `/custom-meal` | `M2` | *(GĐ 3 — Mở cho `Guest` dùng thử; chỉ mở `auth-modal.php` khi bấm Lưu)* Cột trái: Tìm & thêm nguyên liệu chuẩn theo đơn vị thực tế; Cột phải: Bảng thành phần đã chọn + Tổng 6 chỉ số live + Cảnh báo dị ứng + Nút *Lưu Món của tôi* / *Thêm vào Khay*. |
| **14** | `/tracker` | `M4`, `M5` | *(Mốc 1B — `AuthMiddleware`)* **Mốc 1B (rút gọn):** Danh sách Nhật ký 7 ngày gần nhất chỉ gồm **Thêm / Thay thế / Xóa (`expected_version`) / Bỏ bữa (`skipped`)**, hộp thoại xử lý `409 DUPLICATE_DATE` (**Thay thế / Hủy** gửi kèm `expected_version`, báo trước xóa `after_feeling`/`note` cũ); khi chưa đồng ý dữ liệu sức khỏe thì hiển thị số liệu không kèm điểm/ngưỡng (`balance_score = NULL`). **GĐ 2 (đầy đủ):** Bộ lọc `7 / 30 ngày`, Biểu đồ xu hướng 4 chỉ số đối chiếu `target_snapshot_json` (ẩn đường ngưỡng nếu NULL), nhận xét thói quen, gắn **Cảm giác sau ăn (`energized`/`normal`/`sleepy`/`bloated`/`stomach_pain`)** trong 48h tính từ cuối ngày `log_date`. |
| **15** | `/meal-plan` | `M6` | *(GĐ 3 — Mở cho `Guest` dùng thử sinh lịch; chỉ mở `auth-modal.php` khi bấm Lưu)* Thanh cấu hình (Mục tiêu, loại trừ dị ứng, tỉ lệ `dish_type`); Lưới 7 ngày (`Thứ 2 → Chủ nhật`, không lặp liên tiếp: `≥ 3` món an toàn luân phiên đa dạng, `2` món luân phiên kèm nhãn *"Ít lựa chọn"*, `1` món xếp cách ngày, `0` món để trống kèm gợi ý `/custom-meal`; tính động 4 nhãn trạng thái UI: `valid`, `needs_revalidation`, `unavailable`, `safety_conflict`) với nút *Khóa ngày* & *Đổi món ngày này*; Nút *Lưu lịch tuần*. |
| **16** | `/contribute` | `M7` | *(GĐ 3 — `AuthMiddleware` + bắt buộc `email_verified_at`)* Tab 1: Form *Đề xuất món mới* / *Báo sai số*, kiểm tra trùng `search_text`, honeypot chống bot; Tab 2: Bảng lịch sử đóng góp, lịch sử `contribution_revisions`, badge trạng thái & nút **Tự rút (`withdrawn`)**. |

### 6.3. Nhóm màn hình Quản trị (`Admin`) — **7 màn hình**
| # | Route (URL) | Mã chức năng | Thành phần chính trên trang (Wireframe Components) |
|---|---|---|---|
| **17** | `/admin/login` | `A1` | *(Mốc 1B)* Form đăng nhập riêng, rate-limit theo email & IP, kiểm tra CSRF, gọi `session_regenerate_id(true)`, xác thực `role = 'admin'` & `status = 'active'`. |
| **18** | `/admin` | `A6` | *(GĐ 2 cơ bản, GĐ 3 nâng cao)* Sidebar quản trị + 4 thẻ KPI từ `dish_daily_stats` & `daily_logs` (Tổng User, Lượt ghi nhật ký, Top món xem/thêm khay nhiều nhất, Đóng góp chờ duyệt) + xem `admin_audit_logs`. |
| **19** | `/admin/dishes` | `A2` | *(Mốc 1B: Món & Tùy biến; GĐ 2: UI Smart Swap)* Bảng danh sách món (`draft / published / archived`); Form thêm/sửa/ẩn mềm có kiểm tra khoảng chỉ số & cảnh báo lệch `4×carb + 4×protein + 9×fat`, tự hạ `allergen_verified = false` khi sửa `serving_desc` / `serving_weight_g` / `allergens_json` / `add_allergens_json` hoặc thêm tùy biến mới (bật lại bằng nút xác nhận riêng có ghi audit); Khu quản lý **Tùy biến `(+/-)`** (`add_allergens_json`, `remove_conditions_json`, `group_code`, `is_exclusive`, `status`); tự tăng `dishes.version` & `dataset_meta.dataset_version`. |
| **20** | `/admin/users` | `A7` | *(Mốc 1B)* Bảng quản lý tài khoản người dùng (tìm theo email, lọc `active / locked`, trạng thái xác thực email), nút **Khóa / Mở khóa tài khoản** (chặn tự khóa mình và khóa Admin `active` cuối cùng) kèm ghi lý do vào `admin_audit_logs` (ẩn email). |
| **21** | `/admin/ingredients` | `A3` | *(GĐ 3)* Bảng & Form thêm/sửa/ẩn mềm Kho nguyên liệu chuẩn; tự đánh dấu `is_stale = true` cho `custom_meals` bị ảnh hưởng. |
| **22** | `/admin/content` | `A4` | *(Story GĐ 2, Bài viết GĐ 3)* Tab 1: Biên tập **4 chương Story** cho từng món; Tab 2: CRUD **Bài viết Kiến thức** (lọc HTML bằng HTML Purifier). |
| **23** | `/admin/contributions` | `A5` | *(GĐ 3)* Hàng đợi đóng góp (`pending / needs_info / approved / rejected / withdrawn`); Modal đối chiếu `contribution_revisions` & `base_dish_version` vs bản hiện tại; Nút *Phê duyệt & Gộp kho* (1 Transaction + kiểm `version`), *Yêu cầu bổ sung*, *Từ chối*. |

---

## 7. Mô hình dữ liệu sơ bộ (Database Schema)

Toàn bộ tên bảng và trường dữ liệu thống nhất dùng **`snake_case`** xuyên suốt MySQL 8.4 LTS, JSON API của PHP 8.4 và state Alpine.js. Hệ thống gồm **21 bảng nghiệp vụ** chuẩn hóa quan hệ `1–1`, `1–N`, `N–N` **+ 2 bảng kỹ thuật** (`schema_migrations` quản lý lịch sử migration + checksum; `privacy_tombstones` ghi nhận sự kiện xóa/rút đồng ý trong cùng Transaction chống lỗi Dual-Write — tổng `23` bảng vật lý):

```mermaid
erDiagram
    users ||--o| health_profiles : "has_profile"
    users ||--o{ user_consents : "logs_consent"
    users ||--o{ auth_tokens : "issues_token"
    users ||--o{ custom_meals : "creates"
    users ||--o{ meal_presets : "saves"
    users ||--o{ daily_logs : "records"
    users ||--o{ weekly_plans : "plans"
    users ||--o{ contributions : "submits"
    users ||--o{ articles : "authors"
    users ||--o{ admin_audit_logs : "performs"

    dishes ||--o{ dish_modifiers : "has_modifiers"
    dishes ||--o{ dish_stories : "has_stories"
    dishes ||--o{ smart_swaps : "triggers_swap"
    dishes ||--o{ dish_daily_stats : "tracks_stats"
    dishes ||--o{ contributions : "referenced_by"

    contributions ||--o{ contribution_revisions : "has_revisions"

    custom_meals ||--o{ custom_meal_ingredients : "contains"
    ingredients ||--o{ custom_meal_ingredients : "used_in"
```

### Chi tiết 21 bảng nghiệp vụ (+ 2 bảng kỹ thuật)

| # | Tên bảng | Quan hệ | Các trường dữ liệu quan trọng & Ràng buộc |
|---|---|---|---|
| **1** | `users` | Bảng gốc | `id` (PK), `email` (UNIQUE), `email_verified_at` (DATETIME NULL), `password_hash` (`VARCHAR(255) NULL`), `auth_provider` (`ENUM('local','google') DEFAULT 'local'`), `google_id` (`VARCHAR(100) UNIQUE NULL`), `full_name`, `birth_date` (`DATE NULL` — kiểm tra chính xác ≥ 18 tuổi), `role` (`user`/`admin`), `status` (`active`/`locked`), `session_version` (`INT UNSIGNED DEFAULT 1` — tăng khi đổi/đặt lại mật khẩu, liên kết Google hoặc khóa tài khoản để thu hồi mọi phiên cũ), `last_login_at`, `created_at` |
| **2** | `user_consents` | `1–N` từ `users` | `id` (PK), `user_id` (FK → `users.id` ON DELETE CASCADE), `scope` (`health_data`), `policy_version` (`VARCHAR(20)`), `action` (`granted`/`withdrawn`), `created_at` — lưu lịch sử đồng ý/rút đồng ý theo Luật 91/2025 & NĐ 356/2025 |
| **3** | `health_profiles` | `1–1` với `users` | `user_id` (PK, FK → `users.id` ON DELETE CASCADE), `gender`, `height_cm`, `weight_kg`, `activity_level`, `goal`, `conditions_json` (3 mã chuẩn `stomach`/`prediabetes`/`hypertension`), `allergies_json` (11 mã Dị ứng & Không dung nạp chuẩn gồm `fish`, `crustacean_shellfish`, `mollusk`, `tree_nut`, `other`...), `allergen_declared` (`BOOLEAN DEFAULT FALSE`), `default_prefs_json`, `rules_version` (`VARCHAR(16)` — tự tính lại *lazy* khi qua sinh nhật hoặc đổi luật), `target_kcal`, `target_carb_g`, `target_protein_g`, `target_fat_g`, `max_free_sugar_g`, `max_sodium_mg`, `version` (`INT UNSIGNED DEFAULT 1` — khóa lạc quan chống ghi đè đa thiết bị), `updated_at` *(tuổi tính động từ `users.birth_date`; không lưu thông tin sàng lọc thai kỳ/bệnh nặng)* |
| **4** | `auth_tokens` | `1–N` từ `users` | `id` (PK), `user_id` (FK → `users.id` ON DELETE CASCADE), `purpose` (`ENUM('verify_email','reset_password')`), `email` (`VARCHAR(255) NOT NULL` — bắt buộc trùng `users.email` khi xác thực; đổi email hủy toàn bộ token cũ), `token_hash` (`CHAR(64)` UNIQUE), `expires_at`, `used_at` (NULL), `created_at` |
| **5** | `dataset_meta` | Bảng hệ thống | `id` (PK, cố định `= 1`), `dataset_version` (`INT UNSIGNED DEFAULT 1`), `updated_at` — tăng tự động mỗi khi Admin sửa `dishes`, `dish_modifiers` hoặc `smart_swaps` |
| **6** | `dishes` | Bảng lõi | `id` (PK), `slug` (UNIQUE), `name_vi`, `name_en`, `search_text` (`VARCHAR(255)` — bỏ dấu + `đ -> d`, có INDEX), `category` (`noodles`/`bread-rice`/`drinks`), `dish_type` (`soup`/`dry`/`drink`), `region` (`north`/`central`/`south`/`nationwide`), `tags_json`, `serving_desc`, `serving_weight_g`, `kcal`, `carb_g`, `protein_g`, `fat_g`, `free_sugar_g` (đường tự do), `sodium_mg`, `gi_level` (`low`/`medium`/`high` — nguồn duy nhất suy `prediabetes` GI cao), `prep_minutes`, `allergens_json` (11 mã Dị ứng & Không dung nạp chuẩn), `allergen_verified` (`BOOLEAN DEFAULT FALSE`), `allergen_verified_at` (`DATETIME NULL`), `allergen_verified_by` (FK NULLABLE → `users.id` **ON DELETE SET NULL**, gắn FK tại migration `002`), `source_verified_at` (`DATETIME NULL` — thời điểm đối chiếu xong với bảng Viện Dinh dưỡng Quốc gia), `caution_conditions_json` (4 mã nguyên nhân định tính: `stomach_spicy`, `stomach_acidic`, `stomach_fried_fat`, `hypertension_fermented`), `source_ref`, `image_url`, `status` (`draft`/`published`/`archived`), `version` (`INT DEFAULT 1`), `created_at`, `updated_at` |
| **7** | `dish_modifiers` | `1–N` từ `dishes` | `id` (PK), `dish_id` (FK → `dishes.id`), `code`, `group_code` (`VARCHAR(50) NULL`), `is_exclusive` (`BOOLEAN DEFAULT FALSE`), `label_vi`, `label_en`, `pref_key`, `delta_kcal`, `delta_carb_g`, `delta_protein_g`, `delta_fat_g`, `delta_free_sugar_g`, `delta_sodium_mg`, `add_allergens_json` (mã dị ứng phát sinh), `remove_conditions_json` (mã nguyên nhân rủi ro định tính được gỡ — VD *"bỏ ớt"* chỉ gỡ `stomach_spicy`; **không bao giờ gỡ dị ứng**), `is_healthy_tip`, `status` (`active`/`archived`) — **`UNIQUE (dish_id, id)`** hỗ trợ khóa ngoại ghép từ `smart_swaps` |
| **8** | `smart_swaps` | `1–N` từ `dishes` | `id` (PK), `source_dish_id` (FK → `dishes.id`), `trigger_metric` (`ENUM('sugar','sodium','kcal','protein','condition','allergen')`), `condition_code` (`VARCHAR(50) NULL` — bắt buộc khi `trigger_metric='condition'`), `target_dish_id` (FK nullable), `target_modifier_id` (FK nullable — **khóa ngoại ghép `(source_dish_id, target_modifier_id) → dish_modifiers(dish_id, id)`** ép modifier thuộc đúng món nguồn), `reason_vi`, `priority`, `status` (`ENUM('active','archived') DEFAULT 'active'`) — **`CHECK ((target_dish_id IS NOT NULL) <> (target_modifier_id IS NOT NULL))`** |
| **9** | `dish_stories` | `1–N` từ `dishes` | `id` (PK), `dish_id` (FK → `dishes.id`), `chapter_no` (`1..4`), `label`, `title`, `body`, `image_url` — **`UNIQUE (dish_id, chapter_no)`** |
| **10** | `ingredients` | Bảng chuẩn | `id` (PK), `name_vi`, `search_text`, `unit_label`, `unit_weight_g`, `kcal`, `carb_g`, `protein_g`, `fat_g`, `free_sugar_g`, `sodium_mg`, `allergens_json` (tập con 11 mã Dị ứng & Không dung nạp chuẩn), `allergen_verified` (`BOOLEAN DEFAULT FALSE`), `allergen_verified_at` (`DATETIME NULL`), `allergen_verified_by` (`FK NULLABLE → users.id ON DELETE SET NULL`), `source_ref`, `status` (`active`/`archived`), `updated_at` |
| **11** | `custom_meals` | `1–N` từ `users` | `id` (PK), `user_id` (FK → `users.id` ON DELETE CASCADE), `name_vi`, `total_kcal`, `total_carb_g`, `total_protein_g`, `total_fat_g`, `total_free_sugar_g`, `total_sodium_mg`, `is_stale` (`BOOLEAN DEFAULT FALSE`), `version` (`INT UNSIGNED DEFAULT 1` — khóa lạc quan), `created_at`, `updated_at` |
| **12** | `custom_meal_ingredients` | Trung gian `N–N` | `custom_meal_id` (PK, FK → `custom_meals.id` ON DELETE CASCADE), `ingredient_id` (PK, FK → `ingredients.id` ON DELETE RESTRICT), `quantity` (`DECIMAL(6,2)`) |
| **13** | `meal_presets` | `1–N` từ `users` | `id` (PK), `user_id` (FK → `users.id` ON DELETE CASCADE), `title`, `items_snapshot_json`, `total_kcal`, `balance_score`, `created_at` |
| **14** | `daily_logs` | `1–N` từ `users` | `id` (PK), `user_id` (FK → `users.id` ON DELETE CASCADE), `log_date` (`DATE`), `status` (`ENUM('logged','skipped') DEFAULT 'logged'`), `client_request_id` (`CHAR(36) NULL` — chống bấm đúp), `version` (`INT UNSIGNED DEFAULT 1` — khóa lạc quan khi Thay/Xóa), `items_snapshot_json` (kèm `snapshot_schema_version`, `dataset_version`, `allergen_codes_at_log`, `allergen_verified_at_log`), `target_snapshot_json` (chứa thêm `rules_version`; `NULL` nếu chưa đồng ý/đã rút đồng ý dữ liệu sức khỏe), `total_kcal`, `total_carb_g`, `total_protein_g`, `total_fat_g`, `total_free_sugar_g`, `total_sodium_mg`, `balance_score` (`TINYINT UNSIGNED NULL` — `NULL` khi `target_snapshot_json IS NULL`), `after_feeling` (`energized`/`normal`/`sleepy`/`bloated`/`stomach_pain`/NULL), `note`, `created_at`, `updated_at` — **`UNIQUE (user_id, log_date)`**, **`UNIQUE (user_id, client_request_id)`** |
| **15** | `weekly_plans` | `1–N` từ `users` | `id` (PK), `user_id` (FK → `users.id` ON DELETE CASCADE), `week_start_date` (`DATE`), `goal_snapshot` (`ENUM('lose_weight','maintain','gain_muscle') NULL` — đặt `NULL` khi rút đồng ý), `days_json` (7 ngày + cờ `locked`), `version` (`INT DEFAULT 1` — khóa lạc quan), `updated_at` — **`UNIQUE (user_id, week_start_date)`** |
| **16** | `articles` | `1–N` từ `users` | `id` (PK), `author_id` (FK NULLABLE → `users.id` **ON DELETE SET NULL**), `slug` (UNIQUE), `title`, `summary`, `content_html`, `source_ref`, `related_dish_ids_json`, `status` (`draft`/`published`), `published_at` |
| **17** | `contributions` | `1–N` từ `users` | `id` (PK), `user_id` (FK NULLABLE → `users.id` **ON DELETE SET NULL**), `type` (`new_dish`/`correction`), `target_dish_id` (FK nullable → `dishes.id`), `base_dish_version` (`INT NULL` — phiên bản món User nhìn thấy lúc gửi), `payload_json`, `source_ref`, `status` (`pending`/`needs_info`/`approved`/`rejected`/`withdrawn`), `admin_note`, `reviewed_by` (FK NULLABLE → `users.id` **ON DELETE SET NULL**), `created_at`, `reviewed_at` |
| **18** | `contribution_revisions` | `1–N` từ `contributions` | `id` (PK), `contribution_id` (FK → `contributions.id` ON DELETE CASCADE), `revision_no`, `payload_json`, `source_ref`, `submitted_by` (FK NULLABLE → `users.id` **ON DELETE SET NULL**), `created_at` |
| **19** | `dish_daily_stats` | `1–N` từ `dishes` | `dish_id` (PK, FK → `dishes.id`), `stat_date` (PK, `DATE`), `view_count` (`INT DEFAULT 0`), `tray_add_count` (`INT DEFAULT 0`) |
| **20** | `admin_audit_logs` | `1–N` từ `users` | `id` (PK), `admin_id` (FK NULLABLE → `users.id` **ON DELETE SET NULL**), `entity_type` (`dish`/`modifier`/`swap`/`ingredient`/`story`/`article`/`contribution`/`user`), `entity_id`, `action` (`create`/`update`/`publish`/`archive`/`unarchive`/`verify_allergen`/`emergency_hide`/`needs_info`/`approve`/`reject`/`lock`/`unlock`), `before_json` (**ẩn/không lưu email người dùng**), `after_json` (**ẩn/không lưu email người dùng**, chứa kèm `reason` cho `lock`/`reject`/`emergency_hide`), `created_at` *(bật từ Mốc 1B)* |
| **21** | `rate_limits` | Bảng độc lập | `rate_key` (PK, `VARCHAR(120)`), `window_start`, `hit_count`, `expires_at` — cập nhật nguyên tử bằng **`INSERT ... ON DUPLICATE KEY UPDATE`** (tách riêng key rate-limit `stats:rl:*` và key dedupe `stats:dedupe:*`) |
| **T1** | `schema_migrations` *(Kỹ thuật)* | Bảng vận hành | `filename` (PK, `VARCHAR(120)`), `checksum` (`CHAR(64)` SHA-256), `applied_at` (`DATETIME`) — tự quản lý bởi `bin/migrate.php`, chống chạy trùng hoặc sửa đổi ngầm migration |
| **T2** | `privacy_tombstones` *(Kỹ thuật)* | Bảng vận hành *(không FK tới `users`)* | `id` (PK), `event_type` (`ENUM('withdrawn','delete_user')`), `user_id` (`BIGINT UNSIGNED`), `policy_version` (`VARCHAR(20) NULL`), `keep_logs` (`TINYINT(1) NULL`), `event_at` (`DATETIME`), `exported_at` (`DATETIME NULL`) — ghi **trong cùng SQL Transaction** xóa/rút đồng ý chống lỗi Dual-Write, cron 15 phút đồng bộ ra kho off-site |

> **Quy ước toàn vẹn dữ liệu, Đồng thời & Truy vấn:**
> - **An toàn xóa tài khoản:** Toàn bộ dữ liệu riêng của `User` dùng `ON DELETE CASCADE`; toàn bộ tham chiếu nội dung cộng đồng/quản trị (`contributions.user_id`, `contributions.reviewed_by`, `contribution_revisions.submitted_by`, `articles.author_id`, `admin_audit_logs.admin_id`) dùng `NULLABLE` + **`ON DELETE SET NULL`** để xóa tài khoản không bao giờ lỗi khóa ngoại.
> - **Chỉ xóa mềm (`archived`)** đối với `dishes`, `dish_modifiers` và `ingredients`; cấm xóa cứng khi còn bản ghi tham chiếu (`ON DELETE RESTRICT`).
> - **Tính lại từ ID & Chống lệch `dataset_version` thông minh:** Trình duyệt đối chiếu `dataset_version` **ở mỗi lần tải trang và khi quay lại tab (`visibilitychange`)** để tự làm mới cache món. Khi Client gửi yêu cầu lưu Nhật ký/Preset kèm `dataset_version`, Server luôn tính lại 6 chỉ số từ ID trong DB (không tin tổng Client gửi); **chỉ trả `409 Conflict` (`errors.code = 'STALE_DATASET'`) khi số liệu hoặc dị ứng của các món có trong yêu cầu thực sự thay đổi** (không chặn oan khi Admin chỉ sửa một món khác).
> - **Khóa lạc quan, Idempotency & Transaction:** `dishes`, `daily_logs` (Thay & Xóa) và `weekly_plans` dùng cột `version` (`WHERE id = :id AND version = :expected`); `daily_logs` dùng `UNIQUE(user_id, client_request_id)` trả `200 OK` idempotent khi bấm đúp; sửa `dish_modifiers` tự tăng `dishes.version` & `dataset_meta.dataset_version`; duyệt đóng góp + cập nhật món bọc trong **1 SQL Transaction**.
> - **Hiệu năng cột JSON:** Lọc trên `allergens_json`, `tags_json`, `caution_conditions_json` thực hiện trên bộ dữ liệu đã nạp vào bộ nhớ / phía Client, **không dùng `JSON_CONTAINS`** cho truy vấn công khai.

---

## 8. Luồng trạng thái và xử lý ngoại lệ

### 8.1. Sơ đồ máy trạng thái (State Machines)

**1. Vòng đời Đóng góp Cộng đồng (`contributions.status`)**
*(Mọi chuyển trạng thái bắt buộc dùng câu lệnh nguyên tử `UPDATE contributions SET status = :next WHERE id = :id AND status = :expected`; bước `approved` chạy chung 1 SQL Transaction với cập nhật `dishes`.)*
```mermaid
stateDiagram-v2
    [*] --> pending : User gửi đề xuất hoặc báo sai số (lưu revision 1 + base_dish_version)
    pending --> needs_info : Admin yêu cầu bổ sung nguồn
    needs_info --> pending : User bổ sung và gửi lại (lưu revision mới)
    pending --> withdrawn : User tự rút đề xuất
    needs_info --> withdrawn : User tự rút đề xuất
    pending --> approved : Admin phê duyệt và gộp vào kho dishes (Transaction + version lock)
    pending --> rejected : Admin từ chối kèm lý do
    approved --> [*]
    rejected --> [*]
    withdrawn --> [*]
```

**2. Vòng đời Món ăn trong Kho (`dishes.status`)**
```mermaid
stateDiagram-v2
    [*] --> draft : Admin tạo mới hoặc gộp từ đóng góp
    draft --> published : Đủ 6 chỉ số và nguồn chuẩn -> Công khai
    published --> archived : Ẩn mềm khỏi tìm kiếm (giữ nguyên snapshot lịch sử)
    archived --> published : Kích hoạt hiển thị lại
```

**3. Vòng đời Bữa sáng & Deferred Sign-up (`Khay -> Phân tích -> Nhật ký`)**
```mermaid
stateDiagram-v2
    [*] --> tray_draft : Chọn món và tùy biến (localStorage + dataset_version)
    tray_draft --> analyzed : Chấm điểm và áp dụng Smart Swap (/analysis)
    analyzed --> auth_gate : Bấm Lưu khi chưa đăng nhập (mở auth-modal.php tại chỗ)
    auth_gate --> conflict_check : Đăng nhập xong -> Gửi POST kèm dataset_version
    analyzed --> conflict_check : Đã đăng nhập -> Gửi POST kèm dataset_version
    conflict_check --> logged : Hợp lệ và chưa trùng ngày -> Lưu daily_logs
    conflict_check --> resolved_conflict : Trùng ngày hoặc lệch dữ liệu món (409) -> User chọn Thay thế / Hủy
    resolved_conflict --> logged : User xác nhận Thay thế
    logged --> reviewed : Gắn cảm giác cơ thể trong 48h tính từ cuối log_date (/tracker)
```

### 8.2. Bảng xử lý tình huống ngoại lệ (Edge Cases)
| # | Tình huống sự cố / ngoại lệ | Cách xử lý đồng bộ (Frontend + Backend) |
|---|---|---|
| **1** | **Lưu lần hai trong cùng 1 ngày `log_date`, tạo đồng thời 2 thiết bị, bấm đúp, Thay/Xóa** | • **Hai thiết bị cùng tạo lần đầu trong ngày:** Bắt lỗi MySQL `1062` trên `UNIQUE(user_id, log_date)` và chuyển thành **`409 Conflict` (`errors.code = 'DUPLICATE_DATE'`)** (tuyệt đối không trả `500`).<br>• **Mốc 1B tinh gọn (bỏ Gộp — chỉ giữ Thêm / Thay thế / Xóa / Bỏ bữa):** Bấm đúp tạo mới được chặn bằng `UNIQUE(user_id, client_request_id)` trả **`200 OK` (idempotent)**. Khi trùng ngày, không upsert im lặng mà trả `409 DUPLICATE_DATE` kèm bản ghi cũ & `version` để User chọn **Thay thế / Hủy**; mọi lệnh **Thay thế** và **`DELETE /api/logs/{id}`** bắt buộc gửi kèm `expected_version` (lệch trả `409 VERSION_CONFLICT`).<br>• **Thay thế & Bỏ bữa an toàn:** Khi Thay thế bản ghi đã có `after_feeling`/`note`, hệ thống báo trước và xóa sạch `after_feeling`, `note` cũ. Đánh dấu *Bỏ bữa* đè ngày đã có món phải xác nhận Thay; hỗ trợ hoàn tác nhanh trong vài giây sau khi Bỏ bữa hoặc Xóa nhầm. |
| **2** | **Admin sửa dị ứng / số liệu trong lúc tab mở lâu (`dataset_version`) & Sự cố dữ liệu sai** | Trình duyệt đối chiếu `dataset_version` **khi tải trang và khi quay lại tab (`visibilitychange`)** để tự nạp lại cache món mới (dùng `ETag` tiết kiệm băng thông). Khi lưu Nhật ký/Preset, Server tính lại từ ID và **chỉ trả `409 STALE_DATASET` nếu số liệu hoặc dị ứng của món trong yêu cầu thực sự thay đổi**. Nếu phát hiện sai sót dị ứng sau công bố (`E1`), Admin có nút **ẩn khẩn cấp món**, banner đính chính công khai (cấu hình tại `storage/notices.json`) và ghi biên bản sự cố; Mốc 1A gắn nút **Báo sai nhanh** mở **Google Form (prefill tên món) / Email** (không cần API/bảng mới ở 1A). |
| **3** | **Khách chưa khai dị ứng, chọn `other`, hoặc Safari xóa `localStorage`** | Bọc `localStorage` trong `try/catch`; rơi về ngưỡng mặc định đủ 6 chỉ số (**`500 kcal`, `Protein 25 g`, `Carb 69 g`, `Fat 14 g`, `Đường tự do 10 g`, `Natri 600 mg`**). **Tuyệt đối không hiển thị huy hiệu Xanh** khi chưa khai dị ứng (hiện Vàng *"Chưa kiểm tra dị ứng của bạn"*) hoặc khi người dùng chọn mã dị ứng **`other`** (*chất dị ứng khác ngoài danh sách*). |
| **4** | **Khay hoặc Preset chứa món / tùy biến đã bị Admin ẩn mềm (`archived`)** | Với món `archived`: gắn nhãn *"Món không còn khả dụng"*, loại khỏi tổng và gợi ý thay thế. Với tùy biến `archived`: tự động gỡ tùy biến đó, hiển thị thông báo cho người dùng và tính lại 6 chỉ số. |
| **5** | **Tùy biến làm tổng chỉ số âm, mâu thuẫn hoặc người dị ứng bấm *"bỏ đậu phộng"*** | Chặn dưới `max(0, base + sum(delta))` ở cả Alpine.js và `NutritionService.php`; chặn tổ hợp mâu thuẫn (*ít bánh + thêm bánh*) bằng `group_code` + `is_exclusive`; hợp nhất `add_allergens_json` vào cảnh báo dị ứng. Nếu món gốc chứa chất dị ứng mà người dùng bấm tùy biến *"bỏ đậu phộng / bỏ tôm..."*, hệ thống **vẫn giữ huy hiệu Đỏ** và giải thích lý do nguy cơ **lây nhiễm chéo** dụng cụ tại quán. |
| **6** | **Đăng ký từ Modal *Deferred Sign-up*, đổi email nhập sai & chống chiếm tài khoản** | Cho phép lưu Nhật ký ngay sau khi đăng ký mà **chưa bắt buộc xác thực email** (chỉ khóa `M7`). Link xác thực (`auth_tokens`) xử lý **không cần session hiện tại**, nhưng **bắt buộc `auth_tokens.email === users.email`**. Khi người dùng đổi email nhập sai, bắt buộc **nhập lại mật khẩu hiện tại**, lập tức **hủy toàn bộ token xác thực cũ** và chỉ gửi token mới gắn với email mới (chặn đứng lỗi chiếm tài khoản). |
| **7** | **Kẻ xấu đăng ký trước bằng email của người khác, chủ thật vào bằng Google OAuth** | Nếu tài khoản local trùng email có `email_verified_at IS NULL` và Google xác minh `email_verified = true`, hệ thống **xóa mật khẩu chưa xác thực cũ**, **tăng `users.session_version`** (đuổi toàn bộ phiên cũ của kẻ xấu), đánh dấu đã xác thực rồi liên kết Google an toàn. |
| **8** | **Đăng ký lần đầu qua Google OAuth nhưng thoát giữa chừng bước hoàn tất hồ sơ** | Sau callback OAuth, chuyển tới bước hoàn tất hồ sơ (`birth_date` ≥ 18 tuổi + đồng ý sức khỏe tùy chọn). Nếu User thoát giữa chừng khiến `birth_date` còn `NULL`, `AuthMiddleware` **chặn mọi API ghi DB** và ở lần truy cập sau tự động đưa quay lại hoàn tất bước này. |
| **9** | **Đăng nhập không đồng ý sức khỏe, Máy dùng chung (Xuất/Xóa tài khoản & Đăng xuất)** | • Nếu User đăng nhập nhưng **chưa đồng ý** lưu dữ liệu sức khỏe trong khi trình duyệt có sẵn hồ sơ tạm: **không tự đẩy lên Server**, nhưng vẫn giữ dùng cục bộ trên máy để cảnh báo dị ứng; nhật ký lưu với `target_snapshot_json = NULL` và `balance_score = NULL`.<br>• **Chống lộ/xóa dữ liệu trên máy chung đang mở phiên:** Các thao tác nhạy cảm trên `/account` (**xuất dữ liệu JSON** và **xóa vĩnh viễn tài khoản**) bắt buộc **nhập lại mật khẩu hiện tại** (tài khoản local) hoặc **xác thực lại phiên Google gần đây** (tài khoản Google GĐ 2).<br>• Khi đăng nhập gọi `session_regenerate_id(true)`; đặt lại mật khẩu / đổi mật khẩu / liên kết Google tăng `session_version` thu hồi mọi phiên đang mở. Cung cấp nút **"Đăng xuất & Xóa sạch dữ liệu trên máy này"** xóa toàn bộ **Khay, hồ sơ sức khỏe tạm, danh sách dị ứng và mọi bản nháp**. |
| **10** | **Rút đồng ý, Xóa tài khoản & Khôi phục bản sao lưu (Luật 91/2025 & NĐ 356/2025)** | • **Rút đồng ý sạch 100% (phân theo mốc đã mở):** Khóa dòng `users FOR UPDATE`, ghi `withdrawn` vào `user_consents`, **xóa ngay** `health_profiles`; nếu User chọn **Giữ lại nhật ký món ăn**, đặt **`NULL` cả 4 trường (`target_snapshot_json`, `balance_score`, `after_feeling`, `note`)** hoặc cho chọn **Xóa toàn bộ `daily_logs`**; khi mở GĐ 2 thêm `meal_presets.balance_score = NULL`; khi mở GĐ 3 thêm `weekly_plans.goal_snapshot = NULL`; **trong cùng SQL Transaction** ghi 1 dòng sự kiện `withdrawn` vào bảng kỹ thuật **`privacy_tombstones`** (không lỗi Dual-Write).<br>• **Xóa tài khoản, Hủy hàng đợi thư & Backup:** Trong cùng Transaction: kiểm Admin `active` cuối cùng → `DELETE FROM users` → ghi sự kiện `delete_user` vào **`privacy_tombstones`** → `COMMIT`; sau đó hủy phiên, xóa job thư liên quan trong `storage/mail-queue/` (worker `send-mail-queue.php` kiểm tra lại `users` & `auth_tokens` trước khi gửi); ẩn email trong `admin_audit_logs`. Cron **mỗi 15 phút** export bản ghi mới từ `privacy_tombstones` ra kho off-site mã hóa để khi khôi phục backup phát lại idempotent theo `id` (không xóa nhầm dữ liệu tạo sau `event_at`, `INSERT` lại dòng `withdrawn` và đẩy `AUTO_INCREMENT` vượt ID đã xóa). |
| **11** | **Phiên đăng nhập (`401`) hoặc CSRF token (`419`) hết hạn khi thao tác lâu** | `api.js` giữ nguyên dữ liệu form trong bộ nhớ/nháp và mở `auth-modal.php` xác thực lại tại chỗ, **không bao giờ làm mất dữ liệu đang nhập**. |
| **12** | **Admin khóa/xóa tài khoản cuối cùng, User bị khóa cần lấy dữ liệu & đổi mật khẩu nhiều phiên** | `AuthMiddleware` kiểm tra cả `users.status = 'active'` **và `users.session_version`** trên **mỗi request**; nếu không khớp lập tức hủy session và trả `401`/`403`. Chặn Admin tự khóa mình và **chặn khóa hoặc xóa Admin đang `active` cuối cùng** (kể cả qua `/account`). Tài khoản bị `locked` vẫn có kênh yêu cầu **xuất hoặc xóa dữ liệu cá nhân** (Admin thực thi qua CLI `bin/user-privacy-cli.php`). |
| **13** | **Dữ liệu nhập vô lý hoặc đối tượng ngoài phạm vi (`< 18`, thai kỳ, bệnh thận/nặng, rối loạn ăn uống, `BMI < 18.5`)** | Validate khoảng hợp lệ (`tuổi 18–100` tính từ `birth_date`, `cao 100–230cm`, `nặng 30–200kg`); **từ chối tính toán** nếu `< 18` tuổi, đang mang thai/cho con bú, hoặc tự xác nhận có **bệnh thận / bệnh lý nặng / rối loạn ăn uống** (**không lưu** thông tin sàng lọc này vào DB); nếu sửa cân nặng khiến `BMI < 18.5` khi đang chọn *Giảm cân* thì tự chuyển sang *Giữ dáng* và thông báo. |
| **14** | **Lưu qua nửa đêm, ghi bù ngày cũ, ngày Bỏ bữa & mốc 48h cảm giác sau ăn** | Cố định `Asia/Ho_Chi_Minh` (`+07:00`) cho PHP & MySQL; **Client gửi `log_date` dự định**, Server kiểm hợp lệ trong cửa sổ `7 ngày` gần nhất (tránh lưu trễ qua nửa đêm bị nhảy sang ngày mới), cấm ngày tương lai. Cho ghi trạng thái **"Bỏ bữa (`skipped`)"** (loại khỏi trung bình). Mốc `48 giờ` gắn cảm giác sau ăn **tính từ cuối ngày `log_date`** (23:59:59). |
| **15** | **Khay rỗng, `localStorage` cũ phiên bản hoặc thêm quá nhiều món** | Hiện Empty State dẫn về `/menus` khi Khay rỗng; mỗi dòng Khay định danh theo `(dish_id + modifier_ids)` với `qty` `1..5`, tối đa `15` đơn vị toàn Khay; `localStorage` gắn `schema_version` & `rules_version` để tự làm mới khi đổi luật; bữa ít calo áp dụng **trần tăng tuyến tính mượt `45 → 100` trong khoảng `35%–55% target`**. |
| **16** | **Admin nhập sai số liệu dinh dưỡng hoặc sửa dữ liệu làm mất hiệu lực xác minh dị ứng** | Form Admin kiểm tra khoảng hợp lệ cho 6 chỉ số và **bật cảnh báo mạnh** nếu `kcal` lệch `> 15%` so với công thức `4×carb + 4×protein + 9×fat`. Hệ thống **tự động hạ `allergen_verified = false`** khi Admin sửa bất kỳ trường nào trong 5 trường: `serving_desc`, `serving_weight_g`, `allergens_json`, `add_allergens_json` **hoặc thêm tùy biến mới**; chỉ Admin được bật lại `allergen_verified = true` qua **thao tác xác nhận riêng** (có ghi `admin_audit_logs`). |
| **17** | **Dò mật khẩu đăng nhập, Quên mật khẩu, Spam thống kê, Hàng đợi thư & Bảo mật file thư** | **Rate-limit đăng nhập 2 tầng** cho cả `/auth` lẫn `/admin/login`: trần chặt theo cặp `(email + IP)` có backoff tăng dần + trần lỏng riêng theo `email` (chống xoay IP) và riêng theo `IP` (chống dò nhiều email); quên mật khẩu luôn trả 1 thông báo trung tính; **`POST /api/stats/event` tách riêng 2 key trên `rate_limits`**: `stats:rl:<sha256(sid)>` (giới hạn tốc độ) và `stats:dedupe:<sha256(sid\|dish_id\|event_type\|stat_date)>` (chống đếm trùng từng món/loại sự kiện theo ngày); form có honeypot; kiểm tra trùng `search_text`. SMTP gửi **bất đồng bộ qua hàng đợi** (`send-mail-queue.php` dùng `flock`, kiểm tra lại `users` & `auth_tokens`, phân quyền `0600` & xóa sau khi gửi/hết hạn); cron định kỳ dọn `rate_limits` & `auth_tokens` hết hạn. |
| **18** | **Thực đơn 7 ngày ít món an toàn, bệnh nền Đỏ & đổi hồ sơ dị ứng sau khi khóa ngày** | Tuyệt đối không chèn món dị ứng, món chưa xác minh dị ứng (khi User có dị ứng) hay **món Đỏ theo bệnh nền**; thống nhất quy tắc *"không lặp liên tiếp"*: **`≥ 3` món an toàn** luân phiên đa dạng; **`2` món** luân phiên kèm nhãn *"Ít lựa chọn"*; **`1` món** xếp **cách ngày**; **`0` món** để trống kèm gợi ý `/custom-meal`. Nếu đã khóa đủ `7/7` ngày thì vô hiệu hóa nút *"Đổi món"*. **Tái kiểm tra dị ứng:** mỗi lần mở `/meal-plan`, hệ thống tự đối chiếu lại dị ứng hiện hành lên cả 7 ngày — **ngày đã `locked = true` vẫn hiện cảnh báo Đỏ nổi bật nếu vi phạm dị ứng mới**. |
| **19** | **Mất mạng / lỗi Server (`500`), Xung đột 2 Admin, Hỏng máy chủ chứa Backup & Đa tab** | Giữ nguyên form + Toast *Thử lại*. Duyệt đóng góp & sửa món chạy trong Transaction + `version` lock + `WHERE status = :expected`. `bin/backup-db.sh` **mã hóa và sao chép bản sao lưu ra nơi lưu trữ khác** (off-site, không để duy nhất trên cùng máy chủ). Từ GĐ 2 đồng bộ Khay đa tab qua sự kiện `storage`. |
| **20** | **Lỗi thanh toán / giao dịch tiền tệ** | **Không áp dụng.** Hệ thống cam kết **0đ giao dịch online** và không có bất kỳ luồng thanh toán nào để bảo đảm tính phi thương mại tuyệt đối. |

---

## 9. Định hướng công nghệ và quy chuẩn thiết kế

### 9.1. Định hướng công nghệ (Tech Stack)
| Tầng hệ thống | Công nghệ sử dụng | Vai trò & Lý do lựa chọn |
|---|---|---|
| **Frontend Markup & CSS** | `HTML5` + `Bootstrap 5.3` + `Font Awesome 6` + `assets/css/style.css` | Kế thừa trực tiếp Design System hiện có; dùng PHP View Partials (`header.php`, `footer.php`) render HTML từ server giúp tối ưu SEO (đặc biệt cho `/menus/{slug}`) và tránh giật layout (CLS). |
| **Frontend Interactivity & Engine Client** | **Vanilla JS** + **Alpine.js 3** | **Engine tính dinh dưỡng chạy phía Client** (`nutrition-engine.js`) trên bộ dữ liệu món đã cache (kèm `dataset_version` từ `dataset_meta`) để tra cứu, lọc `*_json`, tùy biến và chấm điểm Khay chạy hoàn toàn cục bộ không gọi mạng (phản hồi tức thì `< 50ms`), không dồn request lúc 7h sáng. **Server luôn tính lại từ ID để kiểm chứng khi lưu DB** (dùng chung 1 nguồn `NutritionRules.php`). |
| **Trực quan hóa dữ liệu** | **Chart.js** *(chỉ nhúng ở `analysis` & `tracker` GĐ 2)* | Vẽ biểu đồ vòng Macro và biểu đồ xu hướng `7 / 30 ngày`, giữ tải nhẹ cho các trang còn lại. |
| **Backend** | **PHP 8.4+ thuần** *(tương thích PHP 8.5)* (mô hình **MVC**) + **Composer PSR-4** | Dùng PHP 8.4+ (hỗ trợ bảo mật tới cuối 2028, tương thích tiến lên PHP 8.5 khi hosting hỗ trợ); gọi **`session_write_close()` sớm** cho các endpoint chỉ đọc để tránh khóa file session xếp hàng; `composer` chỉ dùng cho PSR-4 autoload và thư viện tối thiểu (`PHPMailer` ở Mốc 1B, `HTML Purifier` ở GĐ 3); cố định múi giờ `Asia/Ho_Chi_Minh` (`+07:00`) cho PHP và MySQL. |
| **Cơ sở dữ liệu** | **MySQL 8.4 LTS** (qua **PDO**) | Dùng MySQL 8.4 LTS (không dùng MySQL 8.0 đã hết hỗ trợ); **21 bảng nghiệp vụ + 2 bảng kỹ thuật** (`schema_migrations`, `privacy_tombstones`), **5 file migration** khớp 1:1 với 4 mốc chạy qua `bin/migrate.php`, khóa lạc quan `version`, Transaction và `PDO Prepared Statements`. |
| **Dịch vụ Email & Vận hành** | `MailService` (SMTP bất đồng bộ / PHPMailer) + CLI Scripts | Gửi email xác thực & đặt lại mật khẩu **bất đồng bộ qua hàng đợi** (không block request; `flock`, file `0600`, xóa sau khi gửi/hết hạn); CLI `bin/migrate.php` (chạy migration & kiểm checksum), `bin/create-admin.php`, `bin/reset-admin-password.php`, `bin/user-privacy-cli.php`, `bin/cleanup-expired.php` (cron dọn `rate_limits` & `auth_tokens` hết hạn) và `bin/backup-db.sh` (mã hóa off-site MySQL + **sao lưu kèm thư mục `public/uploads/`** + export `privacy_tombstones` mỗi 15 phút). |
| **Chuẩn API nội bộ** | REST JSON thống nhất + `ETag` | Mọi endpoint `/api/*` trả `{ "success": true|false, "data": ..., "message": "...", "errors": { "code": "..." } }` kèm HTTP status chuẩn (`200`, `201`, `304`, `400`, `401`, `403`, `409`, `419`, `422`, `429`). `GET /api/dishes` trả **`ETag`** theo `dataset_version` + `rules_version` để trả `304 Not Modified`. Với `409 Conflict`, tách rõ `errors.code`: `DUPLICATE_DATE`, `STALE_DATASET`, `VERSION_CONFLICT`. Bổ sung đầy đủ `PUT/PATCH/DELETE /api/logs/{id}`, `POST /api/profile/export`, `POST /api/auth/resend-verification`, `POST /api/auth/change-unverified-email`, `POST /api/stats/event` *(nút báo sai nhanh ở Mốc 1A dùng link Google Form prefill tên món / Email, chưa cần API riêng)*. |
| **Quy chuẩn Bảo mật** | Session + CSRF + PDO + Escape + Chống IDOR + Upload Safe | • 100% truy vấn dùng PDO Prepared Statements.<br>• **Chống IDOR (thay thế RLS):** Mọi truy vấn trên bảng cá nhân bắt buộc kèm `WHERE user_id = :current_user_id` lấy trực tiếp từ `$_SESSION['user_id']` (chỉ bỏ khi qua `AdminMiddleware`).<br>• **Session & Auth:** `password_hash(..., PASSWORD_DEFAULT)`; `session_regenerate_id(true)` ngay sau đăng nhập; Cookie `httponly`, `samesite=Lax`, `secure`; kiểm tra `users.status = 'active'` **và `users.session_version`** trên **mỗi request** (thu hồi ngay phiên cũ khi đổi/đặt lại mật khẩu, khóa tài khoản hoặc liên kết Google); `auth_tokens.email` phải trùng `users.email` và đổi email bắt nhập mật khẩu + hủy token cũ.<br>• **CSRF, Chống dò mật khẩu & Bot:** Xác thực `X-CSRF-Token` (trả `419` nếu hết hạn) + **rate-limit đăng nhập theo cả email và IP** cho `/auth` và `/admin/login` + honeypot + `rate_limits` nguyên tử; xuất JSON và xóa tài khoản bắt nhập lại mật khẩu (hoặc xác thực lại Google ở GĐ 2).<br>• **Escape & Làm sạch HTML:** Mọi output thường qua `e()`; riêng `articles.content_html` (GĐ 3) làm sạch bằng **HTML Purifier**.<br>• **Bảo mật & Vòng đời Upload ảnh (tương thích PHP-FPM):** Ảnh tải lên nằm trong `public/uploads/` kèm `.htaccess` dùng **`<FilesMatch "\.(php|phtml|phar)$"> Require all denied </FilesMatch>`** (không dùng `php_flag` gây lỗi 500 trên PHP-FPM; kiểm thử trên hosting thật), chỉ cho phép định dạng `jpg/png/webp` tối đa `2 MB`, kiểm tra MIME thật và đổi tên file ngẫu nhiên; giao diện dùng ảnh dự phòng `assets/img/dish-placeholder.png` nếu file ảnh lỗi/thiếu; khi Admin thay ảnh mới thì xóa file cũ trong `public/uploads/` sau khi DB `COMMIT` (nếu không còn bản ghi nào tham chiếu) để tránh ảnh mồ côi.<br>• Tách toàn bộ secrets (DB, SMTP, Google OAuth) ra `.env`. |

### 9.2. Quy chuẩn thiết kế UI/UX (*Warm Parchment — Tạp Chí Dinh Dưỡng Sáng Ấm*, đồng bộ `DESIGN.md`)
1. **Nhận diện thị giác tối ưu cho ánh sáng buổi sáng (06:30 – 09:00):**
   - Dùng hệ bề mặt giấy kem ấm (**Parchment** `#fef9ef` làm nền trang, **Aged Paper** `#f5eee1` làm nền thẻ/panel, viền mảnh **Warm Taupe** `#d1c9bf`, chữ mực **Ink** `#2a2b2f` / **Graphite** `#515151` — **không dùng trắng tinh `#ffffff`**), kết hợp 1 màu nhấn đất nung ấm **Terracotta Seal** (`#b05a36`, hover `#8f4526`) cho CTA và trạng thái đang chọn.
   - Bộ chữ tiếng Việt chuẩn: **Newsreader** (phối *roman + italic* cho tiêu đề lớn), **Be Vietnam Pro** (UI, nút bấm, thân bài), **JetBrains Mono** (mã kỹ thuật, số điểm `tabular-nums`); hệ bo góc mềm chữ ký (`40px` nút viên thuốc, `24px` thẻ lớn, `16px` khung cảnh báo/chỉ số, `9999px` input & huy hiệu, `2px` đầu thanh biểu đồ).
   - Giữ nguyên bố cục Navbar 3 cụm (ẩn mục chưa mở theo `enabled_pages`), `loading="lazy"`, Scroll Reveal tôn trọng `prefers-reduced-motion` và Story Modal 4 chương (GĐ 2); tuyệt đối không thêm chứng thực bác sĩ hay yếu tố thương mại (giá tiền, đặt cọc).
2. **Hệ thống màu ngữ nghĩa dinh dưỡng bản Nền Sáng (WCAG AA/AAA):**
   - **Trạng Thái An Toàn (`Food Safety Status`):** Phù hợp Xanh lá (`#15803d`, nền `#dcfce7`, chữ `#14532d`) • Cân nhắc / Chưa xác minh Vàng nghệ (`#b45309`, nền `#fef3c7`, chữ `#78350f`) • Hạn chế / Dị ứng Đỏ (`#dc2626`, nền `#fee2e2`, chữ `#7f1d1d` — tách biệt rõ với Terracotta `#b05a36`) — **luôn hiển thị kèm icon + chữ** và **luôn ưu tiên thị giác cao hơn Điểm Cân Bằng Dinh Dưỡng (`Nutrition Balance Score`)** khi có cảnh báo Đỏ.
   - **Màu phân biệt 5 chỉ số dinh dưỡng trên nền kem:** `Protein` `#0369a1` (Xanh dương đậm) • `Carb` `#b45309` (Vàng hổ phách) • `Fat` `#6d28d9` (Tím đậm) • `Đường tự do` `#be123c` (Đỏ mận) • `Natri` `#475569` (Xám đá phiến).
3. **Nguyên tắc trải nghiệm người dùng thực tế:**
   - **Quy tắc 30 giây & 2 mức mật độ:** Trang đọc (`/`, `/about`, `/privacy`) thoáng kiểu editorial; trang tác nghiệp (`/menus`, `/calculator`, `/analysis`) siết gọn padding để các chỉ số cốt lõi (`Calo`, `Đạm`, `Đường tự do`, `Natri`, huy hiệu mức an toàn) hiển thị ngay trên thẻ món không cần bấm sâu.
   - **Minh bạch khẩu phần:** Dưới mọi con số dinh dưỡng luôn kèm dòng chú thích khẩu phần tham chiếu *(VD: "Ước tính cho: 1 tô chuẩn ~550g · Đánh giá theo ngưỡng 1 bữa sáng")*.
   - **Mobile-first (`375px+`):** Nút chạm tối thiểu `44×44px` (`.min-touch`); trang phân tích, so sánh và bảng quản trị cuộn/xếp thẻ gọn gàng, không tràn ngang.

---

## 10. Cấu trúc thư mục PHP chuẩn MVC

Dự án áp dụng **mô hình MVC chuẩn PHP 8.4 thuần** (`composer.json` cho PSR-4 autoload, `PHPMailer`, `HTML Purifier`) với **Front Controller duy nhất** tại `public/index.php` (chỉ thư mục `public/` mở ra Internet).

```text
breakfast-nutrition/
├── .env                                # Biến môi trường (DB, SMTP, Google OAuth, APP_URL) - KHÔNG commit
├── .env.example                        # Mẫu cấu hình môi trường
├── composer.json                       # PSR-4 autoload ("App\\": "app/") + PHPMailer (1B) + HTML Purifier (GĐ 3)
├── PROJECT_SPEC.md                     # Tài liệu đặc tả dự án này
│
├── bin/                                # Công cụ CLI vận hành (chạy qua terminal/cron, không mở qua web)
│   ├── migrate.php                     # Runner thực thi migration tuần tự & kiểm checksum trên bảng schema_migrations
│   ├── create-admin.php                # Lệnh CLI tạo tài khoản Admin đầu tiên an toàn
│   ├── reset-admin-password.php        # Lệnh CLI đặt lại mật khẩu khẩn cấp cho Admin
│   ├── user-privacy-cli.php            # Lệnh CLI xuất JSON / xóa dữ liệu theo yêu cầu của tài khoản bị locked
│   ├── send-mail-queue.php             # Worker gửi email SMTP bất đồng bộ (flock, kiểm tra user/token, xóa file sau khi gửi/hết hạn)
│   ├── cleanup-expired.php             # Cron dọn rate_limits & auth_tokens đã hết hạn
│   └── backup-db.sh                    # Script sao lưu mã hóa off-site (MySQL 8.4 + thư mục public/uploads/) & khôi phục (export privacy_tombstones mỗi 15 phút qua cron)
│
├── config/
│   ├── app.php                         # Cấu hình chung (timezone Asia/Ho_Chi_Minh, policy_version, 11 mã Dị ứng/Không dung nạp kèm kind & 4 mã rủi ro định tính bệnh nền)
│   └── database.php                    # Khởi tạo PDO singleton (UTF8MB4, SET time_zone = '+07:00')
│
├── routes/
│   ├── web.php                         # Khai báo route giao diện Public, User và Admin (gồm /menus/{slug}, /privacy, /admin/users)
│   └── api.php                         # Khai báo route JSON API (/api/* và /api/admin/*)
│
├── database/
│   ├── migrations/                     # 5 file Migration khớp 1:1 với 4 mốc (21 bảng nghiệp vụ + 2 bảng kỹ thuật)
│   │   ├── 001_create_dataset_and_dishes.sql
│   │   ├── 002_create_users_auth_consents.sql
│   │   ├── 003_create_logs_audit_tombstones.sql
│   │   ├── 004_create_presets_stories_stats.sql
│   │   └── 005_create_community_and_plans.sql
│   ├── dish_recipes_ref.csv            # Bảng định lượng tham chiếu từng món đối chiếu từ Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia) & USDA
│   └── seed.sql                        # Dữ liệu chuẩn hóa ban đầu (25–30 món Mốc 1A sao chiếu từ Viện Dinh dưỡng + tùy biến + Smart Swap)
│
├── tests/
│   └── nutrition-rules.test/           # Bộ test chung kiểm chứng JS & PHP cho ra cùng 1 kết quả
│       ├── fixtures.json               # Tập test case chuẩn (BMR, sàn calo, BMI<18.5, Macro 20/55/25, Natri 2000->1600mg được chấp nhận làm Smart Swap nhờ giảm phạt không cắt trần, đồ uống đường 30->24g không loại swap, trần mượt 35%->55%, Natri 550mg cao huyết áp = Vàng, "không húp nước" đổi huy hiệu, "bỏ ớt" chỉ gỡ stomach_spicy, swap cùng điểm gỡ xung đột, cà phê 1 mình vs cà phê kèm bánh mì, test tự động 100% tổ hợp dị ứng)
│       ├── nutrition-rules.test.js     # Chạy kiểm chứng phía Frontend (Node)
│       └── NutritionRulesTest.php      # Chạy kiểm chứng phía Backend (PHP)
│
├── app/
│   ├── Core/
│   │   ├── Router.php                  # Định tuyến URL -> Controller@method + chạy Middleware
│   │   ├── Controller.php              # Base Controller (render View, jsonResponse, validate)
│   │   ├── Model.php                   # Base Model (truy cập PDO, helper findOwnedById chống IDOR)
│   │   ├── View.php                    # Render layout + partial + truyền biến an toàn
│   │   ├── Session.php                 # Session an toàn (session_regenerate_id), Flash, CSRF token
│   │   └── Helpers.php                 # Hàm dùng chung: e(), normalizeSearchText(), formatNumber(), url()
│   │
│   ├── Middleware/
│   │   ├── AuthMiddleware.php          # Kiểm tra đăng nhập + status='active' + session_version + birth_date IS NOT NULL khi ghi DB (KHÔNG chặn GET /custom-meal, GET /meal-plan)
│   │   ├── AdminMiddleware.php         # Kiểm tra role='admin' + status='active' + session_version cho /admin/* & /api/admin/*
│   │   ├── CsrfMiddleware.php          # Kiểm tra X-CSRF-Token (trả 419 nếu hết hạn) cho mọi POST/PUT/PATCH/DELETE
│   │   └── RateLimitMiddleware.php     # Giới hạn tốc độ nguyên tử dựa trên bảng rate_limits (IP/Email/User)
│   │
│   ├── Models/
│   │   ├── User.php                    # Bảng users (birth_date, email_verified_at, session_version)
│   │   ├── UserConsent.php             # Bảng user_consents (granted/withdrawn, policy_version)
│   │   ├── AuthToken.php               # Bảng auth_tokens (verify_email, reset_password, email)
│   │   ├── HealthProfile.php           # Bảng health_profiles (3 nhóm bệnh nền, 11 mã Dị ứng/Không dung nạp, allergen_declared)
│   │   ├── DatasetMeta.php             # Bảng dataset_meta (dataset_version)
│   │   ├── Dish.php                    # Bảng dishes (free_sugar_g, allergen_verified_at/by, source_verified_at, tags_json[caffeine], 4 mã rủi ro định tính, version), dish_modifiers (add_allergens_json, remove_conditions_json), dish_stories, smart_swaps (status, composite FK, 6 trigger_metric)
│   │   ├── DishDailyStat.php           # Bảng dish_daily_stats
│   │   ├── Ingredient.php              # Bảng ingredients
│   │   ├── CustomMeal.php              # Bảng custom_meals (is_stale) & custom_meal_ingredients
│   │   ├── MealPreset.php              # Bảng meal_presets
│   │   ├── DailyLog.php                # Bảng daily_logs (UNIQUE user_id+log_date, UNIQUE user_id+client_request_id, version, status, balance_score NULLable)
│   │   ├── WeeklyPlan.php              # Bảng weekly_plans (UNIQUE user_id + week_start_date, version)
│   │   ├── Article.php                 # Bảng articles
│   │   ├── Contribution.php            # Bảng contributions (base_dish_version) & contribution_revisions
│   │   └── AuditLog.php                # Bảng admin_audit_logs (ẩn email trong before_json/after_json)
│   │
│   ├── Services/
│   │   ├── NutritionRules.php          # 1 nguồn hằng số duy nhất kèm rules_version, công thức §4.1 (ngưỡng mặc định 6 chỉ số, 4 mã rủi ro định tính, mẫu số limit + phạt không cắt trần U_*, trần mượt 35%->55%, quy ước rounding PHP/JS) & trọng số (xuất JSON cho JS)
│   │   ├── NutritionService.php        # Tính BMR/TDEE/Macro, hợp dị ứng, hiệu rủi ro định tính, chấm điểm 0-100 & khóa trần <= 45
│   │   ├── SmartSwapService.php        # Kiểm tra 4 điều kiện Smart Swap + quy tắc áp dụng vào Khay (6 trigger; condition không giảm điểm; allergen không cần tăng điểm; other không gắn nhãn an toàn)
│   │   ├── DailyLogService.php         # Quản lý nhật ký 7/30 ngày, FOR UPDATE kiểm user_consents, tính lại từ ID, 409 DUPLICATE_DATE/STALE_DATASET/VERSION_CONFLICT & cảm giác 48h
│   │   ├── MealPlanService.php         # Sinh thực đơn 7 ngày không lặp liên tiếp (>=3 luân phiên đa dạng, 2 luân phiên 'Ít lựa chọn', 1 cách ngày, 0 để trống)
│   │   ├── MailService.php             # Gửi email SMTP + hàng đợi thử lại (flock, file 0600, xóa sau khi gửi/hết hạn)
│   │   └── AuthService.php             # Đăng ký/xác thực gắn email/đổi email bắt mật khẩu/quên mật khẩu + session_version (1B), Google OAuth (GĐ 2)
│   │
│   ├── Controllers/
│   │   ├── HomeController.php          # / (index) và /about
│   │   ├── PrivacyController.php       # GET /privacy (trang chính sách quyền riêng tư Luật 91/2025)
│   │   ├── CalculatorController.php    # /calculator
│   │   ├── MenuController.php          # /menus và /menus/{slug}
│   │   ├── CompareController.php       # /compare
│   │   ├── AnalysisController.php      # /analysis
│   │   ├── GalleryController.php       # /gallery
│   │   ├── KnowledgeController.php     # /knowledge và /knowledge/{slug}
│   │   ├── AuthController.php          # /auth (login, register, verify-email, resend/change-email, forgot/reset, logout, AJAX modal, Google OAuth + complete-profile GĐ 2)
│   │   ├── AccountController.php       # /account
│   │   ├── CustomMealController.php    # /custom-meal
│   │   ├── TrackerController.php       # /tracker
│   │   ├── MealPlanController.php      # /meal-plan
│   │   ├── ContributeController.php    # /contribute
│   │   │
│   │   ├── Api/
│   │   │   ├── DishApiController.php           # GET /api/dishes (kèm dataset_version & NutritionRules JSON)
│   │   │   ├── StatsApiController.php          # POST /api/stats/event (ghi ẩn danh view / tray_add vào dish_daily_stats)
│   │   │   ├── AnalysisApiController.php       # POST /api/analyze (tính tổng 6 chỉ số thuần từ ID, không nhận hồ sơ sức khỏe từ Guest; với User đã đăng nhập tự đọc health_profiles từ DB)
│   │   │   ├── AuthApiController.php           # POST /api/auth/login, /register, /resend-verification, /change-unverified-email
│   │   │   ├── ProfileApiController.php        # GET/PUT /api/profile (expected_version), POST /api/profile/consent, POST /api/profile/export (nhập lại mật khẩu/re-auth), DELETE /api/profile
│   │   │   ├── CustomMealApiController.php     # CRUD /api/custom-meals (expected_version)
│   │   │   ├── PresetApiController.php         # CRUD /api/presets
│   │   │   ├── LogApiController.php            # GET/POST(409 Thay-Hủy)/PUT(Thay thế)/PATCH(Cảm giác 48h)/DELETE(expected_version) /api/logs/{id}
│   │   │   ├── MealPlanApiController.php       # POST/PUT /api/meal-plan/save (AuthMiddleware; preview Guest chạy 100% phía Client JS)
│   │   │   └── ContributionApiController.php   # GET/POST/PATCH(withdraw/resubmit) /api/contributions
│   │   │
│   │   └── Admin/
│   │       ├── AdminAuthController.php         # /admin/login
│   │       ├── DashboardController.php         # /admin
│   │       ├── DishAdminController.php         # /admin/dishes (ẩn mềm, validate 4/4/9, reset allergen_verified, tăng dataset_version)
│   │       ├── UserAdminController.php         # /admin/users (danh sách, khóa/mở khóa tài khoản + audit log)
│   │       ├── IngredientAdminController.php   # /admin/ingredients (ẩn mềm, gắn is_stale, audit log)
│   │       ├── ContentAdminController.php      # /admin/content (stories & articles qua HTML Purifier)
│   │       └── ContributionAdminController.php # /admin/contributions (Transaction duyệt + gộp kho, version lock)
│   │
│   └── Views/
│       ├── layouts/
│       │   ├── main.php                # Layout chung Public & User (nhúng CSS, Alpine.js, Partials)
│       │   └── admin.php               # Layout riêng khu vực Quản trị (Sidebar + Topbar)
│       ├── partials/
│       │   ├── header.php              # Navbar 3 cụm (chỉ hiện các trang đã mở theo mốc)
│       │   ├── footer.php              # Footer + tuyên bố miễn trừ y tế & dị ứng
│       │   ├── tray-offcanvas.php      # Khay Bữa Sáng dùng chung (Alpine.js)
│       │   └── auth-modal.php          # Modal đăng nhập nhanh cho Deferred Sign-up & khôi phục phiên 419
│       ├── pages/                      # View tương ứng các màn hình Public & User
│       │   ├── home.php
│       │   ├── calculator.php
│       │   ├── menus.php
│       │   ├── dish-detail.php         # View SEO cho /menus/{slug}
│       │   ├── compare.php
│       │   ├── analysis.php
│       │   ├── gallery.php
│       │   ├── knowledge.php
│       │   ├── article-detail.php
│       │   ├── about.php
│       │   ├── privacy.php
│       │   ├── auth.php
│       │   ├── complete-profile.php    # Bước hoàn tất birth_date & consent sau Google OAuth (GĐ 2)
│       │   ├── account.php
│       │   ├── custom-meal.php
│       │   ├── tracker.php
│       │   ├── meal-plan.php
│       │   └── contribute.php
│       └── admin/                      # View tương ứng 7 màn hình Admin
│           ├── login.php
│           ├── dashboard.php
│           ├── dishes.php
│           ├── users.php
│           ├── ingredients.php
│           ├── content.php
│           └── contributions.php
│
├── storage/
│   ├── notices.json                    # Cấu hình banner đính chính công khai khi có sự cố dữ liệu/dị ứng (E1)
│   ├── logs/                           # Nhật ký lỗi PHP / hệ thống (chặn truy cập web)
│   └── mail-queue/                     # Hàng đợi thử lại email SMTP (chặn truy cập web, chmod 0600, xóa sau khi gửi/hết hạn)
│
└── public/                             # Document Root duy nhất mở ra Internet
    ├── .htaccess                       # Rewrite mọi URL đẹp về index.php (Apache)
    ├── index.php                       # Front Controller: nạp .env, vendor/autoload.php, chạy Router
    ├── uploads/                        # Ảnh món mới / ảnh story được Admin tải lên (web truy cập được)
    │   └── .htaccess                   # BẮT BUỘC (tương thích PHP-FPM): <FilesMatch "\.(php|phtml|phar)$"> Require all denied </FilesMatch> (test trên host thật)
    └── assets/
        ├── css/
        │   └── style.css               # Design System hiện tại + Semantic Nutrition Tokens
        ├── js/
        │   ├── api.js                  # Wrapper fetch() tự gắn X-CSRF-Token & xử lý 401/409/419 giữ nháp
        │   ├── nutrition-engine.js     # Engine tính dinh dưỡng Client (đọc NutritionRules JSON + dataset_version)
        │   ├── tray-store.js           # Alpine.store('tray') + Deferred Sign-up + xóa sạch máy chung
        │   ├── scroll-reveal.js        # IntersectionObserver dùng chung cho [data-reveal-section]
        │   └── pages/                  # Logic Alpine.js riêng theo trang (menus, compare, tracker...)
        └── img/                        # Toàn bộ ảnh món tách nền, nền header và story_bunrieu
```

### Luồng xử lý 1 Request trong mô hình PHP MVC
1. Trình duyệt gửi yêu cầu (ví dụ `GET /menus/pho-bo` hoặc `POST /api/logs`) → `.htaccess` điều hướng qua **Front Controller** `public/index.php` (nạp `vendor/autoload.php` PSR-4 và cố định múi giờ `Asia/Ho_Chi_Minh`).
2. `Router.php` khớp đường dẫn trong `routes/web.php` hoặc `routes/api.php` và kích hoạt chuỗi **Middleware** tương ứng (`CsrfMiddleware`, `AuthMiddleware` kèm kiểm tra `status = 'active'`, `session_version` và `birth_date`, `AdminMiddleware`, `RateLimitMiddleware` nguyên tử).
3. **Controller** nhận input, gọi **Service** (`NutritionRules`, `NutritionService`, `SmartSwapService`, `MealPlanService`, `MailService`) và **Model** (truy vấn MySQL 8.4 LTS qua PDO Prepared Statements, luôn ràng buộc `user_id` từ Session, tính lại chỉ số từ ID để đối chiếu `dataset_version`, và bọc Transaction + khóa lạc quan `version` khi cần).
4. Với route Web, Controller gọi `View::render()` ghép `layouts/main.php` + `partials/*` + `pages/*.php` trả HTML hoàn chỉnh (tốt cho SEO). Với route API, Controller trả JSON chuẩn `{ success, data, message, errors }` (tách rõ `409 Conflict` theo `errors.code`: `DUPLICATE_DATE` / `STALE_DATASET` / `VERSION_CONFLICT`, và `419` cho CSRF hết hạn) để **Alpine.js** cập nhật giao diện tức thì không tải lại trang.
