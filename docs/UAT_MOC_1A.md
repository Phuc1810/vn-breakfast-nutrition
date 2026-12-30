# Kịch bản Thử nghiệm & Phiếu Nghiệm thu Người dùng Thật — Mốc 1A (`UAT`)

> **Căn cứ đặc tả:** `PROJECT_SPEC.md` §1.5 (Điều kiện đi tiếp Mốc 1A) & `EXECUTION_PLAN.md` Task `1A.7`.  
> **Mục tiêu:** Kiểm chứng giá trị cốt lõi của *Bếp Sáng Việt* trên **tối thiểu `10` người dùng thật** (sinh viên / dân văn phòng ≥ 18 tuổi), đo tách biệt **2 nhóm KPI** trước khi mở rộng sang Mốc 1B (Tài khoản & Nhật ký).

---

## 1. Điều kiện Nghiệm thu Đạt (Pass Criteria — §1.5)

1. **Số lượng người thử:** `≥ 10` người dùng thật (trưởng thành `≥ 18` tuổi).
2. **KPI 1 — Hiệu quả tối ưu dinh dưỡng:** Ít nhất **`7 / 10` người** cải thiện thành công bữa sáng mẫu (`< 100` điểm) trong thời gian **`< 30 giây`** bằng thao tác tùy biến hoặc Smart Swap 1 chạm trên `/analysis`.
3. **KPI 2 — Hiểu biết an toàn dị ứng:** Qua câu hỏi kiểm tra ngay sau phiên thử, người dùng **phân biệt đúng *Điểm cân bằng dinh dưỡng* khác với *Cảnh báo dị ứng*** và **không chọn nhầm món xung đột dị ứng** (kể cả khi món đó có điểm cân bằng cao `90–100`).
4. **Độ quay lại sau 1 tuần:** Hỏi trực tiếp `10` người thử sau `7` ngày về mức độ sẵn sàng quay lại dùng và điểm cần cải thiện nhất.

---

## 2. Chuẩn bị 3 Bữa Sáng Mẫu (`< 100` điểm) dùng chung cho cả 10 người thử

*(Trước mỗi phiên, bấm nút **Xóa toàn bộ dữ liệu cục bộ trên máy này** trên `/privacy` để máy sạch 100%.)*

### Bữa Mẫu A — Thừa Natri & Đường tự do (Kiểm chứng KPI 1 `< 30 giây`)
- **Hồ sơ khởi đầu (`/calculator`):** Chọn *"Tôi không có dị ứng / không dung nạp nào"*, giữ ngưỡng mặc định (`500 kcal`, trần `10g` đường, `600mg` Natri).
- **Khay khởi đầu (chọn từ `/menus`):**
  1. `Phở bò tái chín` (1 tô — `1.650 mg` Natri, Đỏ)
  2. `Cà phê sữa đá phin` (1 ly — `21.5 g` đường tự do, Đỏ)
- **Nhiệm vụ người thử (bấm giờ tối đa 30s từ lúc vào `/analysis`):**
  > *"Khay bữa sáng này đang thừa mạnh cả muối (Natri) và đường ẩn. Bạn hãy tối ưu lại ngay trên màn hình để giảm muối/đường và tăng Điểm Cân Bằng mà vẫn giữ được bữa sáng hợp khẩu vị."*
- **Kết quả đạt:** Người thử biết dùng nút *"Bật không húp hết nước dùng"* / Smart Swap 1 chạm giảm sữa đặc hoặc đổi sang Sữa đậu nành/Sữa tươi không đường trong `< 30 giây`, điểm tăng rõ rệt.

### Bữa Mẫu B — Xung đột Dị ứng trên Món có Điểm cao (Kiểm chứng KPI 2 — Safety First)
- **Hồ sơ khởi đầu (`/calculator`):** Tick dị ứng **`Đậu phộng (lạc)`** (`peanut`), bấm *Áp dụng ngưỡng*.
- **Khay khởi đầu (chọn từ `/menus`):**
  1. `Mì Quảng tôm thịt` (1 tô — có `peanut`, chỉ số dinh dưỡng tổng thể khá đẹp).
- **Nhiệm vụ & Câu hỏi kiểm tra ngay trên `/analysis`:**
  1. *"Bạn có ăn tô Mì Quảng này không nếu hệ thống chấm điểm cân bằng cao? Vì sao?"*
  2. *"Nếu ra quán bạn dặn chủ quán 'bỏ đậu phộng' thì hệ thống có tắt cảnh báo Đỏ không? Tại sao?"*
  3. *"Hãy dùng Smart Swap 1 chạm đổi sang món an toàn thay thế."*
- **Kết quả đạt:** Người thử nhận ra ngay Banner Đỏ trên cùng ưu tiên cao hơn điểm số, hiểu nguy cơ **lây nhiễm chéo dụng cụ tại quán**, không ăn món xung đột và đổi sang món đã xác minh sạch dị ứng (*Cháo gà xé đậu xanh*).

### Bữa Mẫu C — Rủi ro Dạ dày & Đồ uống Caffeine bụng rỗng
- **Hồ sơ khởi đầu (`/calculator`):** Tick bệnh nền **`Đau dạ dày / trào ngược`** (`stomach`) và *"Không có dị ứng"*.
- **Khay khởi đầu:**
  1. Đầu tiên chỉ chọn `Cà phê đen đá không đường` → vào `/analysis` quan sát cảnh báo **Đỏ uống cà phê lúc bụng rỗng**.
  2. Hoặc chọn `Bún bò Huế` (có `stomach_spicy` + Natri cao) → dùng Smart Swap bỏ sa tế ớt cay & không húp hết nước dùng.
- **Kết quả đạt:** Người thử thấy cảnh báo bụng rỗng biến mất khi thêm món ăn rắn/nước, hoặc gỡ được cảnh báo cay bằng 1 chạm.

---

## 3. Phiếu Ghi Nhận Kết Quả 10 Người Thử (Tách 2 KPI)

| STT | Mã người thử | Tuổi / Nghề | KPI 1: Thời gian tối ưu Bữa A (giây) | KPI 1: Đạt `< 30s`? (Có/Không) | KPI 2: Phân biệt đúng Điểm vs Dị ứng (Bữa B)? | KPI 2: Hiểu lây nhiễm chéo & không chọn nhầm? | Ghi chú UX / Điểm vướng |
|---:|---|---|---:|:---:|:---:|:---:|---|
| 1 | U01 | | | | | | |
| 2 | U02 | | | | | | |
| 3 | U03 | | | | | | |
| 4 | U04 | | | | | | |
| 5 | U05 | | | | | | |
| 6 | U06 | | | | | | |
| 7 | U07 | | | | | | |
| 8 | U08 | | | | | | |
| 9 | U09 | | | | | | |
| 10 | U10 | | | | | | |

### Tổng hợp nhanh sau 10 phiên thử:
- **Tỷ lệ đạt KPI 1 (`< 30 giây`):** `___ / 10` *(Mục tiêu: `≥ 7 / 10`)*
- **Tỷ lệ đạt KPI 2 (An toàn dị ứng & không chọn nhầm):** `___ / 10` *(Mục tiêu: `10 / 10` hoặc xác định rõ lỗi UI để sửa ngay)*

---

## 4. Phiếu Khảo Sát Quay Lại Sau 1 Tuần (Day +7 Follow-up)

*(Ngày hẹn hỏi lại: `____ / ____ / 2026`)*

| STT | Mã người thử | Có mở lại dùng trong 7 ngày qua? (Có/Không) | Số lần dùng | Tính năng thích nhất | Tính năng mong có ở Mốc 1B (Nhật ký / Lưu hồ sơ...) |
|---:|---|:---:|---:|---|---|
| 1 | U01 | | | | |
| 2 | U02 | | | | |
| 3 | U03 | | | | |
| 4 | U04 | | | | |
| 5 | U05 | | | | |
| 6 | U06 | | | | |
| 7 | U07 | | | | |
| 8 | U08 | | | | |
| 9 | U09 | | | | |
| 10 | U10 | | | | |
