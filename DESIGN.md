---
name: Bếp Sáng Việt — Tạp Chí Dinh Dưỡng Sáng Ấm
description: Hệ thống thiết kế nền giấy kem ấm (Warm Parchment) kết hợp sắc đất nung Terracotta và bộ màu an toàn dinh dưỡng tương phản cao cho bữa sáng Việt.
colors:
  terracotta-seal: "#b05a36"
  terracotta-deep: "#8f4526"
  terracotta-soft: "#d4a68e"
  parchment: "#fef9ef"
  aged-paper: "#f5eee1"
  warm-taupe: "#d1c9bf"
  ink: "#2a2b2f"
  charcoal: "#333333"
  graphite: "#515151"
  ash: "#808988"
  safe-herb: "#15803d"
  safe-herb-bg: "#dcfce7"
  safe-herb-ink: "#14532d"
  caution-turmeric: "#b45309"
  caution-turmeric-bg: "#fef3c7"
  caution-turmeric-ink: "#78350f"
  danger-chili: "#dc2626"
  danger-chili-bg: "#fee2e2"
  danger-chili-ink: "#7f1d1d"
  macro-protein: "#0369a1"
  macro-carb: "#b45309"
  macro-fat: "#6d28d9"
  micro-sugar: "#be123c"
  micro-sodium: "#475569"
typography:
  display:
    fontFamily: "'Newsreader', Georgia, 'Times New Roman', serif"
    fontSize: "clamp(2.25rem, 4.4vw, 4rem)"
    fontWeight: 400
    lineHeight: 1.05
    letterSpacing: "0em"
  headline:
    fontFamily: "'Newsreader', Georgia, 'Times New Roman', serif"
    fontSize: "clamp(1.65rem, 2.6vw, 2.5rem)"
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: "0em"
  title:
    fontFamily: "'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 600
    lineHeight: 1.35
    letterSpacing: "-0.02em"
  body:
    fontFamily: "'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.55
    letterSpacing: "-0.015em"
  subtitle:
    fontFamily: "'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.45
    letterSpacing: "-0.015em"
  label:
    fontFamily: "'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.25
    letterSpacing: "-0.01em"
  mono:
    fontFamily: "'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace"
    fontSize: "0.8125rem"
    fontWeight: 500
    lineHeight: 1.3
    letterSpacing: "0em"
rounded:
  xs: "2px"
  sm: "12px"
  md: "16px"
  lg: "24px"
  button: "40px"
  pill: "9999px"
spacing:
  xs: "8px"
  sm: "16px"
  md: "24px"
  lg: "32px"
  xl: "48px"
  2xl: "64px"
components:
  button-primary:
    backgroundColor: "{colors.terracotta-seal}"
    textColor: "{colors.parchment}"
    typography: "{typography.body}"
    rounded: "{rounded.button}"
    padding: "12px 24px"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.terracotta-deep}"
    textColor: "{colors.parchment}"
  button-outline:
    backgroundColor: "transparent"
    textColor: "{colors.terracotta-seal}"
    typography: "{typography.body}"
    rounded: "{rounded.button}"
    padding: "12px 24px"
    height: "44px"
  button-outline-hover:
    backgroundColor: "{colors.aged-paper}"
    textColor: "{colors.terracotta-deep}"
  badge-safe:
    backgroundColor: "{colors.safe-herb-bg}"
    textColor: "{colors.safe-herb-ink}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "4px 12px"
  badge-warn:
    backgroundColor: "{colors.caution-turmeric-bg}"
    textColor: "{colors.caution-turmeric-ink}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "4px 12px"
  badge-danger:
    backgroundColor: "{colors.danger-chili-bg}"
    textColor: "{colors.danger-chili-ink}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "4px 12px"
  card-surface:
    backgroundColor: "{colors.aged-paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.lg}"
    padding: "24px"
  input-field:
    backgroundColor: "{colors.parchment}"
    textColor: "{colors.ink}"
    typography: "{typography.body}"
    rounded: "{rounded.pill}"
    padding: "10px 20px"
    height: "44px"
  nav-bar:
    backgroundColor: "{colors.parchment}"
    textColor: "{colors.ink}"
    padding: "12px 16px"
    height: "68px"
  progress-bar-track:
    backgroundColor: "{colors.aged-paper}"
    rounded: "{rounded.xs}"
    height: "10px"
  alert-danger-banner:
    backgroundColor: "{colors.danger-chili-bg}"
    textColor: "{colors.danger-chili-ink}"
    rounded: "{rounded.md}"
    padding: "20px"
---

# Design System: Bếp Sáng Việt — Tạp Chí Dinh Dưỡng Sáng Ấm

## Overview

**Creative North Star: "Tạp Chí Dinh Dưỡng Sáng Ấm" (Warm Apothecary Breakfast Journal)**

Bếp Sáng Việt được thiết kế đúng cho bối cảnh sử dụng thực tế vào **06:30 – 09:00 sáng** dưới ánh sáng tự nhiên ban ngày: mở trang web giống như lật một cuốn tạp chí ẩm thực – sức khỏe in trên giấy kem ấm (`#fef9ef` **Parchment** và `#f5eee1` **Aged Paper**), không bao giờ dùng màu trắng tinh lạnh lẽo (`#ffffff`). Một sắc nhấn đất nung ấm **Terracotta Seal** (`#b05a36`) đóng dấu cho hành động chính và trạng thái đang chọn, còn kiểu chữ Serif **Newsreader** phối hợp nhịp điệu *roman + italic* trong cùng một dòng tiêu đề mang lại cảm giác tin cậy, điềm tĩnh và tôn trọng người đọc.

Chuyển dịch từ phong cách Editorial Wellness của *Function* sang bài toán kiểm soát bữa sáng Việt, hệ thống giữ trọn độ ấm và sự sang trọng của bề mặt giấy kem, đồng thời bản địa hóa trọn vẹn tiếng Việt (**Newsreader + Be Vietnam Pro + JetBrains Mono**), tích hợp bộ màu ngữ nghĩa an toàn (`Xanh / Vàng / Đỏ`) và 5 màu chỉ số dinh dưỡng tương phản cao (WCAG AA/AAA) trên nền sáng, cùng mật độ gọn vừa đủ để sinh viên và dân văn phòng hoàn tất phân tích + Smart Swap trong `< 30 giây`. Hệ thống từ chối dứt khoát nền trắng y tế lạnh lẽo, từ chối giao diện quán ăn đêm nền đen, và tuyệt đối không có yếu tố thương mại (giá tiền, đặt cọc) hay chứng thực bác sĩ giả (dự án không có bác sĩ nội bộ).

**Key Characteristics:**
- **Giấy kem ấm cho ánh sáng ban ngày:** Hai lớp bề mặt **Parchment** (`#fef9ef`) và **Aged Paper** (`#f5eee1`) phân cấp tự nhiên bằng sắc độ và đường viền **Warm Taupe** (`#d1c9bf`), đọc cực rõ ngoài nắng 7h sáng.
- **Nhịp điệu Serif Roman + Italic:** Tiêu đề chính dùng **Newsreader** kết hợp chữ thường (`400`) và một từ khóa nhấn nghiêng (`400 italic`) tạo bản sắc riêng biệt; toàn bộ giao diện & số liệu dùng **Be Vietnam Pro** sắc nét dấu tiếng Việt.
- **An toàn dị ứng tách biệt rõ với Terracotta:** Cảnh báo Đỏ dị ứng (`#dc2626` trên nền `#fee2e2`) tách hẳn sắc độ với nâu đất nung thương hiệu (`#b05a36`), luôn đặt phía trên cùng trước Điểm Cân Bằng và tắt mọi lời khen tích cực.
- **Hai mức mật độ linh hoạt:** Thoáng kiểu editorial (`48–64px` section gap, bo `24px`) trên `/`, `/about`, `/privacy` và gọn tay chuẩn 30 giây (`16–20px` padding, vùng chạm `44×44px`) trên `/menus`, `/calculator`, `/analysis`.

---

## Colors

Bảng màu trung tính ấm thuộc họ giấy kem và mực than, kết hợp sắc đất nung **Terracotta Seal** cho tương tác thương hiệu và bộ màu ngữ nghĩa dinh dưỡng bản đậm tối ưu riêng cho nền sáng.

### Primary
- **Terracotta Seal** (`#b05a36`): Màu nhấn thương hiệu duy nhất cho nút CTA chính, viền nút phụ, trạng thái đang chọn, dấu chấm ngăn cách `·` và chi tiết nhận diện. Không dùng làm màu thân bài viết dài hay tô nền diện rộng.
- **Terracotta Deep** (`#8f4526`): Sắc đậm cho trạng thái `:hover` và `:active` của nút chính/phụ, bảo đảm độ tương phản chữ `#fef9ef` đạt chuẩn AAA (`> 7:1`).
- **Terracotta Soft** (`#d4a68e`): Sắc chuyển mềm trong gradient trang trí nhẹ `linear-gradient(116deg, rgb(176, 90, 54), rgb(212, 166, 142))` (chỉ dùng cho điểm nhấn thị giác nhỏ, không làm nền văn bản).

### Secondary (Semantic Safety & Nutrition — Light Mode WCAG AA/AAA)
- **Safe Herb** (`#15803d`), nền **Safe Herb Bg** (`#dcfce7`), chữ **Safe Herb Ink** (`#14532d`): Mức **Xanh lá** cho món/khay phù hợp ngưỡng và đã xác minh dị ứng.
- **Caution Turmeric** (`#b45309`), nền **Caution Turmeric Bg** (`#fef3c7`), chữ **Caution Turmeric Ink** (`#78350f`): Mức **Vàng nghệ** cho vượt nhẹ `> 100%`, chưa xác minh dị ứng, khách chưa khai dị ứng hoặc chọn `other`.
- **Danger Chili** (`#dc2626`), nền **Danger Chili Bg** (`#fee2e2`), chữ **Danger Chili Ink** (`#7f1d1d`): Mức **Đỏ cảnh báo** tách biệt rõ với Terracotta (`#b05a36`), dành riêng cho xung đột dị ứng, rủi ro dạ dày mức Đỏ và vượt trần `> 150%`.
- **Macro Protein** (`#0369a1`): Xanh dương đậm cho Chất đạm (`Protein`) trên biểu đồ và thanh tiến độ.
- **Macro Carb** (`#b45309`): Vàng hổ phách đậm cho Tinh bột (`Carb`).
- **Macro Fat** (`#6d28d9`): Tím đậm cho Chất béo (`Fat`).
- **Micro Sugar** (`#be123c`): Đỏ mận đậm cảnh báo **Đường tự do (`free_sugar_g`)**.
- **Micro Sodium** (`#475569`): Xám đá phiến đậm đại diện cho **Natri / Muối (`sodium_mg`)**.

### Neutral
- **Parchment** (`#fef9ef`): Nền trang chủ đạo (canvas) và nền ô nhập liệu — tuyệt đối không dùng trắng tinh `#ffffff`.
- **Aged Paper** (`#f5eee1`): Nền thẻ dữ liệu, bảng phân tích, Offcanvas và phân khu xen kẽ — sâu hơn 1 bậc so với Parchment để tạo chiều sâu không cần bóng đổ.
- **Warm Taupe** (`#d1c9bf`): Viền mảnh `1px`, đường kẻ phân cách bảng và viền đáy Navbar.
- **Ink** (`#2a2b2f`): Mực đen ấm cho tiêu đề lớn, số liệu chính và chữ nút phụ trên nền kem.
- **Charcoal** (`#333333`): Chữ nội dung thân bài độ tương phản dễ chịu cho đoạn đọc dài.
- **Graphite** (`#515151`): Chữ mô tả phụ, khẩu phần tham chiếu và nhãn đơn vị (luôn ≥ `12–14px` để giữ tương phản AA/AAA trên `#fef9ef`).
- **Ash** (`#808988`): Viền ô nhập liệu trạng thái nghỉ, viền trạng thái vô hiệu hóa và chữ gợi ý (placeholder).

### Named Rules
**The Parchment-Never-Pure-White Rule.** Toàn bộ bề mặt trang bắt đầu từ **Parchment** (`#fef9ef`) và phân lớp bằng **Aged Paper** (`#f5eee1`) + viền **Warm Taupe** (`#d1c9bf`); không bao giờ dùng `#ffffff` làm nền trang để tránh cảm giác lâm sàng lạnh lẽo.

**The Safety-First Priority Rule.** Khi Khay có cảnh báo Đỏ về dị ứng hoặc bệnh nền (`suppress_score_praise = true`), khối **Danger Chili** (`#fee2e2` / viền `#dc2626`) luôn đứng trên cùng trước Vòng Điểm Cân Bằng và tắt hoàn toàn lời khen tích cực; màu đỏ cảnh báo `#dc2626` luôn tách biệt với màu đất nung `#b05a36`.

**The No-Color-Only Rule.** Mọi huy hiệu an toàn (`Xanh / Vàng / Đỏ`) và thanh chỉ số bắt buộc ghép **biểu tượng (icon) + nhãn chữ tường minh** đạt tương phản WCAG AA trên nền sáng.

---

## Typography

**Display / Body / Label-Mono Fonts:** **Newsreader** (Google Fonts — hỗ trợ đầy đủ dấu tiếng Việt, `400` roman & `400 italic`) đảm nhiệm toàn bộ tiêu đề chính và tiêu đề phân khu, tái hiện trọn vẹn nhịp điệu *roman + italic* trong cùng một dòng tiêu đề (VD: *"Trợ lý kiểm soát *bữa sáng Việt* chuẩn xác"*). **Be Vietnam Pro** (`300`, `400`, `500`, `600`, `700`, tracking chặt `-0.015em` đến `-0.02em`) đảm nhiệm toàn bộ giao diện, nút bấm, thẻ món và văn bản đọc. **JetBrains Mono** (`400`, `500`, `600`) dành riêng cho mã khóa kỹ thuật, phiên bản quy tắc và số liệu cột cần căn thẳng (`tabular-nums`).

### Hierarchy
- **Display** (`Newsreader`, `400` roman + `400 italic` từ nhấn, `clamp(2.25rem, 4.4vw, 4rem)`, line-height `1.05`, tracking `0em`): Tiêu đề Hero trang chủ và banner trang lớn.
- **Headline** (`Newsreader`, `400`, `clamp(1.65rem, 2.6vw, 2.5rem)`, line-height `1.15`, tracking `0em`): Tiêu đề phân khu lớn (*An toàn dị ứng*, *Từ Điển Món Sáng*, *Phân tích Khay*).
- **Title** (`Be Vietnam Pro`, `600`, `1.125rem`, line-height `1.35`, tracking `-0.02em`): Tên món trên thẻ, tiêu đề Widget 10 giây, tiêu đề khối Smart Swap và Modal tùy biến.
- **Body** (`Be Vietnam Pro`, `400`, `1rem`, line-height `1.55`, tracking `-0.015em`, measure `60–70ch`): Văn bản giải thích, công thức, chính sách quyền riêng tư.
- **Subtitle** (`Be Vietnam Pro`, `400`, `0.875rem`, line-height `1.45`, tracking `-0.015em`): Khẩu phần tham chiếu bên dưới con số dinh dưỡng, mô tả phụ.
- **Label** (`Be Vietnam Pro`, `600`, `0.75rem`, line-height `1.25`, tracking `-0.01em`): Huy hiệu an toàn `Xanh/Vàng/Đỏ`, nhãn vùng miền/loại món, nhãn 4 chỉ số trên thẻ.
- **Mono** (`JetBrains Mono`, `500`, `0.8125rem`, line-height `1.3`): Số điểm `/100`, phiên bản `v1.0`, tên khóa `bsv_guest_profile`, `free_sugar_g`.

---

## Layout

Lưới 12 cột Bootstrap 5 căn giữa trong `max-width: 1280px` (các trang đọc như `/about`, `/privacy` giới hạn `900px–960px`), chống tràn ngang tuyệt đối bằng `overflow-x: clip`.

- **Nhịp xen kẽ bề mặt:** Các phân khu luân phiên êm dịu giữa **Parchment** (`#fef9ef`) và **Aged Paper** (`#f5eee1`), ngăn cách bằng đường viền mảnh **Warm Taupe** (`#d1c9bf`).
- **2 chế độ mật độ có chủ đích:**
  - *Editorial / Reading (`/`, `/about`, `/privacy`):* Khoảng cách section `48–64px`, card padding `24–32px`, khoảng trắng rộng rãi dễ thở.
  - *Operate 30s (`/menus`, `/calculator`, `/analysis`):* Card padding gọn `16–20px`, lưới 3 cột desktop / 2 cột tablet / 1 cột mobile `375px+`, mọi nút bấm và input đạt `.min-touch` (`44×44px`).
- **Navbar 3 cụm dính đầu trang (`68px`):** Nền **Parchment** (`#fef9ef`) + viền đáy `1px` **Warm Taupe** (`#d1c9bf`); Trái = dấu ấn Terracotta + wordmark *Bếp Sáng Việt* màu Ink; Giữa = đúng **5 mục Mốc 1A** (*Trang chủ, Tính ngưỡng, Từ điển món, Phân tích, Giới thiệu*, ẩn hoàn toàn GĐ 2/3); Phải = nút *Khay sáng* bo viên thuốc (`40px`) kèm huy hiệu số món.

---

## Elevation & Depth

Chiều sâu được xây dựng chủ yếu bằng **3 bậc màu giấy kem** (`Parchment #fef9ef` → `Aged Paper #f5eee1` → `Warm Taupe #d1c9bf`), chỉ sử dụng bóng đổ cực tiết chế cho 2 tầng duy nhất:

### Shadow Vocabulary
- **Subtle Focus Glow (`shadow-focus`):** `0 0 20px rgba(42, 43, 47, 0.08)` — dùng nhẹ khi hover thẻ món hoặc mở khung tìm kiếm/gợi ý nhanh.
- **Floating Modal / Drawer (`shadow-modal`):** `12px 32px 80px rgba(42, 43, 47, 0.12)` — chỉ dùng cho Modal Tùy biến, Offcanvas Khay sáng và hộp thoại xác nhận.

### Named Rules
**The Paper-Before-Shadow Rule.** Luôn phân tầng bề mặt bằng chuyển bậc **Parchment → Aged Paper** và viền `1px` **Warm Taupe** trước khi nghĩ tới `box-shadow`; tuyệt đối không dùng bóng đổ sắc hoặc đen gắt trên thẻ dữ liệu.

---

## Shapes

Hệ bo góc mềm mại nhất quán tạo cảm giác thân thiện nhưng vẫn chính xác về mặt dữ liệu:
- **Nút bấm (`40px`):** Mọi nút chính/phụ/toggle đều bo tròn `40px` dạng viên thuốc — không dùng nút chữ nhật góc vuông.
- **Thẻ & Panel lớn (`24px`):** Thẻ món, khung Widget 10 giây, bảng Phân tích và Modal dùng bo góc rộng `24px`.
- **Khung phụ & Cảnh báo (`16px`):** Banner cảnh báo Đỏ, khung tóm tắt chỉ số bên trong thẻ và ô tóm tắt Khay dùng bo `16px`.
- **Thanh điều hướng / Ảnh nhỏ (`12px`):** Ảnh thu nhỏ `56×56px` trong Khay và menu thả xuống mobile dùng bo `12px`.
- **Ô nhập liệu & Huy hiệu (`9999px`):** Ô tìm kiếm, select lọc và toàn bộ huy hiệu `Xanh/Vàng/Đỏ` bo tròn hoàn toàn `9999px`.
- **Thanh biểu đồ (`2px`):** Đầu thanh tiến độ dinh dưỡng và thanh biểu đồ dùng bo gọn `2px` để tạo đối lập tinh tế với các nút bo tròn viên thuốc.

---

## Components

### Primary & Outlined Pill Buttons
- **Primary (`button-primary`):** Nền **Terracotta Seal** (`#b05a36`), chữ **Parchment** (`#fef9ef`), `Be Vietnam Pro 600`, bo `40px`, padding `12px 24px`, `min-height: 44px`, không viền, không bóng đổ. Hover chuyển **Terracotta Deep** (`#8f4526`); focus-visible hiện vòng `0 0 0 3px rgba(176, 90, 54, 0.25)`.
- **Outline (`button-outline`):** Nền trong suốt, viền `1.5px solid #b05a36`, chữ `#b05a36`, cùng chiều cao `44px` và bo `40px`. Hover phủ nền **Aged Paper** (`#f5eee1`) và chữ `#8f4526`.

### Semantic Safety Badges (`badge-nutri-safe` / `warn` / `danger`) & Subtle Signal Pill (`bsv-signal-pill`)
Huy hiệu viên thuốc (`9999px`) luôn ghép **icon/chấm màu + nhãn chữ**, độ tương phản đạt chuẩn WCAG AA/AAA trên nền kem, phân tách theo đúng ngữ cảnh:
- **Trên trang tác nghiệp (`/menus`, `/analysis`) & Cổng 1 cảnh báo dị ứng:** Dùng mảng màu nổi bật để ra quyết định trong `< 30 giây`:
  - **Xanh lá (`badge-nutri-safe`):** Nền `#dcfce7`, chữ `#14532d`, viền `1px solid rgba(21, 128, 61, 0.35)`.
  - **Vàng nghệ (`badge-nutri-warn`):** Nền `#fef3c7`, chữ `#78350f`, viền `1px solid rgba(180, 83, 9, 0.35)`.
  - **Đỏ dị ứng / Hạn chế (`badge-nutri-danger`):** Nền `#fee2e2`, chữ `#7f1d1d`, viền `1px solid rgba(220, 38, 38, 0.45)`.
  - **Trung tính — Chưa lọc dị ứng (`badge-nutri-neutral`):** Nền Parchment `rgba(254, 249, 239, 0.94)`, chữ Ink `#2a2b2f`, viền `1px solid #d1c9bf` kèm biểu tượng lá chắn — dùng riêng cho món đạt chuẩn dinh dưỡng nhưng bị khóa Xanh vì khách chưa khai dị ứng (luôn đi kèm đúng 1 thanh nhắc cấp trang `.bsv-menus-allergy-strip` ở đầu `/menus`, không lặp dòng *"Chưa kiểm tra dị ứng"* 55 lần xuống từng thẻ).
- **Trên lưới món trưng bày ở Trang chủ (`/`):** Dùng **Subtle Signal Pill (`bsv-signal-pill`)** nền Parchment `#fef9ef`, viền `1px Warm Taupe`, chữ Ink `#2a2b2f` kèm chấm màu ngữ nghĩa `7px` (`.bsv-signal-dot`) và nhãn đời thực (*Lưu ý muối nước dùng*, *Nhiều đường tự do*, *Chưa lọc dị ứng*) để tránh Alert Fatigue và giữ trọn sức nặng cho cảnh báo Đỏ dị ứng.

### Nutrition Dish Card
Thẻ món trên `/` và `/menus` tuân thủ **Quy tắc 30 giây**:
- Bề mặt **Aged Paper** (`#f5eee1`), viền `1px solid #d1c9bf`, bo `24px`, ảnh món tỉ lệ `3:2` đặt sát viền trên (`loading="lazy"`, `data-fallback-dish`, gắn `data-dish-type`).
- **2 chế độ Auto-Fit Media Stage (`dish-media-fit.js`) giữ nguyên khung `3:2`:**
  - **Warm Parchment Studio Stage (`.dish-card-media.is-drink-studio`):** Áp dụng đồng nhất cho toàn bộ `17/17` đồ uống PNG trong suốt (`data-dish-type="drink"`): nền kem studio sáng `radial-gradient(#fef9ef → #f5eee1)`, **tắt lớp `::before` làm mờ** để tránh quầng xám tối quanh ly cà phê đen, hiển thị trọn ly bằng `object-fit: contain` (padding `0.7rem 0.85rem`) + `drop-shadow` mềm ôm chân ly.
  - **Portrait Ambient Frame (`.dish-card-media.is-portrait-fit`):** Áp dụng cho ảnh món ăn chụp dọc nền đặc (`dish_type ≠ drink`, `ratio < 0.92`, vd: `yen_mach_trung.jpg`): `object-fit: contain` kèm hậu cảnh mờ `blur(22px)` trên **Aged Paper** `#f5eee1`. Các tô/bát đồ ăn vuông và ảnh ngang (`≥ 0.92`) giữ full-bleed `object-fit: cover`.
- Thứ tự từ trên xuống: hàng meta (`Loại món · Vùng miền` + Badge an toàn kèm icon) → tên món (`Be Vietnam Pro 600` màu Ink `#2a2b2f`) → khối 4 chỉ số cốt lõi trên nền **Parchment** (`#fef9ef`, viền `#d1c9bf`, bo `16px`, `.bsv-tabular`) → **dòng chú thích khẩu phần tham chiếu ngay bên dưới con số dinh dưỡng** (`0.8125rem–0.875rem` màu Graphite `#515151`) → nút CTA chính rộng 100% (`Tùy biến & Thêm` / `Xem & Thêm vào Khay` trên `/menus`; `Chi tiết` + `+ Khay sáng` trên `/`, bo `40px`, `min-touch` `44px`).

### Pill Inputs, 2-Tier Filter Bar & Compact Allergen Chips (`bsv-allergen-chip`)
- Ô tìm kiếm & bộ lọc nền **Parchment** (`#fef9ef`), viền `1px solid #808988` (Ash), bo `9999px`, padding `10px 20px`, `min-height: 44px`, chữ Ink `#2a2b2f`, placeholder Graphite `#515151`. Focus chuyển viền `#b05a36` + vòng `0 0 0 3px rgba(176, 90, 54, 0.2)`.
- Trên `/menus`, 4 nhóm `category` dùng hàng **Category Pill Tabs (`.bsv-cat-tabs` / `.bsv-cat-tab`, `min-height: 44px`)** hiển thị số lượng trực tiếp (`Tất cả · Bún/Phở/Mì · Bánh mì/Xôi/Cháo · Đồ uống sáng`), tách bạch với dropdown **Dạng món** chỉ còn `Món nước` / `Món khô` (tự reset & khóa nhẹ khi chọn tab Đồ uống để loại bỏ hoàn toàn trạng thái lọc chéo ra 0 món).
- Danh sách 11 nhóm dị ứng trên `/calculator` dùng **Compact Pill Chips (`.bsv-allergen-chip`, `min-height: 44px`)** xếp gọn ~3 hàng kèm chấm phân loại (`Dị ứng` / `Không dung nạp` / `Khác`), tự thu gọn khi chọn *"Tôi không có"* và chỉ hiển thị ví dụ món thường chứa cho đúng các chất đang chọn (*Progressive Disclosure*).

### 3-Cluster Parchment Navigation & Breakfast Tray Offcanvas
- Navbar nền **Parchment** (`#fef9ef`), viền đáy `1px` **Warm Taupe** (`#d1c9bf`), mục đang chọn nổi bật bằng màu **Terracotta Seal** (`#b05a36`) và gạch chân mảnh `2px`.
- Offcanvas Khay sáng nền **Parchment** (`#fef9ef`), từng dòng món đặt trên thẻ **Aged Paper** (`#f5eee1`) bo `16px`, toàn bộ nút đóng / Hoàn tác / xóa món / `− / +` / Xóa hết Khay đạt tối thiểu `44×44px` (`.min-touch`).

### Signature Components
- **Hero Video Banner & Split-Transition Quick Filter (`home.php` + `header.php`):** Khung video lặp 10 giây (`public/assets/video/hero_banner.mp4`, poster `pho_bo.png`) tràn viền 100% toàn màn hình (`100svh`, `padding: 0`, `border-radius: 0` loại bỏ hoàn toàn khoảng trắng ở 4 góc) kèm dải chuyển sắc mờ nhẹ `40px` ở mép đáy hòa êm sang nền giấy kem Parchment `#fef9ef`. Thanh Header thích ứng 2 trạng thái dùng chung cho Trang chủ (`/`) và Từ điển (`/menus`, cô lập bằng cờ `useAdaptiveHeader` không ảnh hưởng `/menus/{slug}`): trong suốt chữ kem sáng `#fef9ef` khi nằm trên đỉnh ảnh/video → tự chuyển mượt về nền kem Parchment khi cuộn xuống (`> 56px`, tắt khi `< 24px` chống giật) hoặc mở menu mobile.
- **Full-Bleed Editorial Masthead & Overlap Filter Bar (`menus.php`):** Ảnh flat-lay bữa sáng Việt (`anh_nen_tu_dien.jpg`, `1600×720`, `≤ 320 KB`, `fetchpriority="high"`) tràn sau Adaptive Header kèm Scrim 3 tầng (tối ấm phía trên/trái giữ chữ AAA + hòa sắc kem `#fef9ef` ở mép đáy), khối `.bsv-menus-overlap-body` nổi chồng nhẹ `-46px` kèm chuỗi animation vào khung thuần GPU (`bsvMenusPhotoSettle`, `bsvMenusCopyIn`, `bsvMenusRise`, mở mượt Tầng 2 `.bsv-adv-collapse`, tắt hoàn toàn với `prefers-reduced-motion`).
- **Public Health Stats + Editorial Micro-Charts, Editorial Spec Ledger & Closing CTA (`home.php`):** Khối 3 chỉ số sức khỏe người trưởng thành (`Newsreader`, ngăn cách viền `1px Warm Taupe`) kết hợp **3 Editorial Micro-Charts thuần HTML/CSS (`0 KB` JS, đầu thanh bo `2px`, không nạp `Chart.js` lên trang chủ)** đối chiếu số liệu thật (*STEPS Bộ Y tế & WHO 2021*, *WHO Sugars Guideline & 1 ly Cà phê sữa đá phin `21,5 g` từ `seed.sql`*, *phân đoạn Macro `20/55/25`* dùng đúng 3 màu token Macro); khối Nền tảng Phương pháp luận theo bố cục **Editorial Spec Ledger 2 cột (4/8)** siêu gọn gồm 3 hàng có mỏ neo lớn (`55 món · ≥ BMR · 100%`, chữ thẳng *Be Vietnam Pro* dễ quét, bỏ `blockquote` in nghiêng dài, kèm ghi chú minh bạch không bảo trợ — thay thế an toàn cho Doctor Testimonial); và khối **Closing CTA** căn giữa nền Parchment `#fef9ef` nối liền mạch (`mt-0`) vào Footer Aged Paper.
- **Red Safety-First Analysis Banner (`#analysisRedSafetyBanner`) & Interactive 2-Gate Flow (`home.php`):** Nền `#fee2e2`, viền `1.5px solid #dc2626`, bo `16px`, chữ `#7f1d1d` — luôn đặt phía trên cùng trước Vòng Điểm Cân Bằng và kèm khung lưu ý lây nhiễm chéo. Trên trang chủ, minh họa trực quan bằng sơ đồ dọc 3 bước kết hợp thẻ gạt thử 1 chạm (*Đã khai: Không dị ứng* ↔ *Dị ứng Đậu phộng*) chứng minh điểm `92/100` độc lập với cảnh báo Đỏ.
- **Bar Progress & Macro Tracks:** Rãnh nền **Aged Paper** (`#f5eee1`), thanh chạy đầu vuông bo `2px` (`#0369a1` Đạm, `#b45309` Carb, `#6d28d9` Béo, `#be123c` Đường tự do, `#475569` Natri), tự đổi sang `#dc2626` khi vượt ngưỡng Đỏ.
- **Editorial Headline Rhythm:** Tiêu đề `Newsreader 400` kết hợp cụm từ khóa nhấn `<em>` (`italic` màu `#b05a36` hoặc `#2a2b2f`) chỉ dùng cho tiêu đề cỡ `≥ 26px`.

---

## Do's and Don'ts

### Do:
- **Do** sử dụng nền **Parchment** (`#fef9ef`) và **Aged Paper** (`#f5eee1`) kèm viền **Warm Taupe** (`#d1c9bf`) cho toàn bộ trang, giữ độ ấm giấy kem dễ đọc dưới ánh nắng buổi sáng.
- **Do** dùng **Newsreader** (phối *roman + italic* trong cùng 1 dòng) cho tiêu đề lớn `≥ 26px` và **Be Vietnam Pro** cho toàn bộ giao diện, nhãn nút và số liệu tiếng Việt.
- **Do** giữ nguyên hệ bo góc chữ ký (`40px` nút bấm, `24px` thẻ lớn, `16px` khung cảnh báo/chỉ số, `9999px` input & huy hiệu, `2px` thanh biểu đồ) và vùng chạm tối thiểu `44×44px` (`.min-touch`).
- **Do** luôn đặt Banner cảnh báo Đỏ (`#dc2626` trên `#fee2e2`) phía trên Vòng Điểm Cân Bằng, tắt mọi lời khen khi `suppress_score_praise = true` và luôn ghép icon + nhãn chữ cho mọi huy hiệu trạng thái.
- **Do** hiển thị rõ dòng chú thích khẩu phần tham chiếu (*"Ước tính cho..."*) ngay bên dưới con số dinh dưỡng trên mỗi thẻ món.
- **Do** dùng đúng màu sắc phân biệt giữa **Terracotta Seal** (`#b05a36` — thương hiệu/CTA) và **Danger Chili** (`#dc2626` — cảnh báo dị ứng/vượt ngưỡng Đỏ).

### Don't:
- **Don't** dùng màu trắng tinh (`#ffffff`) làm nền trang hay quay lại nền đen `#212529` làm mất chất giấy kem ấm buổi sáng.
- **Don't** dùng font serif (`Newsreader`) hay chữ nghiêng `italic` cho thân bài dài, nhãn nút hoặc con số bảng biểu.
- **Don't** hiển thị huy hiệu Xanh lá (`#dcfce7` / `#14532d`) cho khách chưa khai dị ứng, món `allergen_verified = false`, hoặc hồ sơ có chọn `other`.
- **Don't** thêm khối chứng thực bác sĩ (*Doctor Testimonial*) hay yếu tố bán hàng (giá tiền, mã giảm giá, đặt cọc) vì trái phạm vi dự án phi lợi nhuận 0đ không có bác sĩ nội bộ.
- **Don't** giữ chữ nhỏ mờ dưới `12px` hoặc màu neon sáng của Dark Mode (`#86efac`, `#fde68a`, `#38bdf8`) trực tiếp làm chữ trên nền kem `#fef9ef` gây mất tương phản WCAG AA.
