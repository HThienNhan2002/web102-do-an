# Cơ sở dữ liệu Boxing Shop

Ứng dụng dùng SQLite. [Các migration Laravel](../CODE/boxing-shop/database/migrations/) tạo bảng khi cài đặt. [schema.sql](schema.sql) là bản mô tả cấu trúc có thể mở trong một cơ sở dữ liệu SQLite trống để xem quan hệ. Tệp này không chứa dữ liệu người dùng, mật khẩu hay lịch sử mua hàng.

## Cài đặt

Làm theo [hướng dẫn cài đặt](../DOCUMENTATION/SETUP.md) trên một bản sao mới. Laravel tạo bảng bằng `php artisan migrate`. Sau đó, `DuLieuMauSeeder` nạp dữ liệu từ [DATA/sample-data](../DATA/sample-data/). **Không nhập thêm schema.sql vào cơ sở dữ liệu của ứng dụng.** Nếu chỉ muốn xem sơ đồ, dùng phần dưới đây.

## Quan hệ giữa các bảng

```mermaid
erDiagram
    users |o--o{ don_hangs : "đặt"
    don_hangs ||--o{ chi_tiet_don_hangs : "gồm"
    san_phams ||--o{ chi_tiet_don_hangs : "xuất hiện trong"
    san_phams ||--o| trung_bay_san_phams : "có cấu hình"
    danh_mucs |o--o{ trung_bay_san_phams : "phân nhóm"
```

Sơ đồ thể hiện năm khóa ngoại. Hai bảng chính sách giá đứng riêng. Khi đặt hàng, ứng dụng chép mức giảm thực tế vào đơn để việc thay đổi chính sách về sau không làm đổi lịch sử mua hàng.

| Bảng | Dữ liệu và quy tắc |
| --- | --- |
| `users` | Email duy nhất. Cột `is_admin` phân biệt khách hàng và quản trị viên. Hồ sơ lưu số điện thoại và địa chỉ tùy chọn. |
| `san_phams` | Mỗi dòng lưu một mẫu, trọng lượng theo oz, màu, giá một đôi, số đôi tồn kho và đường dẫn ảnh. Biểu mẫu quản trị kiểm tra trùng oz. |
| `danh_mucs` | Tên hiển thị và tên chuẩn hóa. Chỉ mục duy nhất trên `ten_chuan` ngăn trùng tên sau khi chuẩn hóa. |
| `trung_bay_san_phams` | `san_pham_id` vừa là khóa chính vừa là khóa ngoại. Mỗi mẫu có tối đa một dòng trưng bày. `danh_muc_id` có thể trống. `dang_ban` điều khiển ẩn hoặc hiện mẫu. |
| `gia_thanh_vien` | Dòng có `id = 1` lưu tỷ lệ giảm theo phần trăm. Khách vãng lai và quản trị viên dùng giá niêm yết. |
| `ma_giam_gias` | Mã duy nhất, số tiền giảm, ngưỡng tối thiểu, trạng thái hoạt động. Mỗi đơn dùng tối đa một mã. |
| `don_hangs` | Lưu người nhận tại thời điểm mua, tài khoản nếu có, trạng thái, thời điểm hoàn thành, ưu đãi, tiền hàng, phí và phương thức thanh toán. |
| `chi_tiet_don_hangs` | Mỗi dòng liên kết một đơn với một mẫu, lưu số đôi và đơn giá tại thời điểm mua sau ưu đãi thành viên. |

Laravel còn dùng `migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches` và `failed_jobs`. Giỏ hàng được lưu trong phiên. Cột `sessions.user_id` có chỉ mục nhưng không khai báo khóa ngoại.

## Quy tắc toàn vẹn

| Khóa ngoại | Nếu bản ghi được tham chiếu bị xóa |
| --- | --- |
| `don_hangs.user_id` | Đặt về NULL, giữ đơn và thông tin người nhận. Đơn vãng lai cũng có thể để trống cột này. |
| `chi_tiet_don_hangs.don_hang_id` | Xóa dòng chi tiết theo đơn. Thao tác hủy đơn trong ứng dụng chỉ chuyển trạng thái và giữ lịch sử. |
| `chi_tiet_don_hangs.san_pham_id` | Chặn xóa mẫu đã có trong đơn. Quản trị viên có thể tạm ẩn mẫu. |
| `trung_bay_san_phams.san_pham_id` | Xóa cấu hình trưng bày theo sản phẩm. |
| `trung_bay_san_phams.danh_muc_id` | Chặn xóa danh mục đang được tham chiếu. |

## Đối chiếu một đơn thành viên

Với bộ dữ liệu mẫu, găng 12 oz giá 450.000 đ một đôi. Mức giảm 10% đưa đơn giá về 405.000 đ. Mua hai đôi, áp dụng BOX49 giảm 50.000 đ và cộng phí giao hàng 30.000 đ.

| Khoản | Giá trị lưu |
| --- | ---: |
| `chi_tiet_don_hangs.so_luong` | 2 |
| `chi_tiet_don_hangs.don_gia` | 405.000 đ |
| `don_hangs.giam_thanh_vien` | 90.000 đ |
| `don_hangs.giam_theo_ma` | 50.000 đ |
| `don_hangs.tong_tien` | 760.000 đ |
| `don_hangs.phi_giao_hang` | 30.000 đ |
| Tổng khách trả, tính từ tiền hàng và phí | 790.000 đ |

Đơn giá chi tiết đã phản ánh ưu đãi thành viên. Khi đối chiếu, lấy tổng số đôi nhân đơn giá của từng dòng, sau đó trừ mã một lần. Thay đổi giỏ không làm giảm kho. Ứng dụng tạo đơn, ghi chi tiết và trừ kho trong cùng một giao dịch.

## Doanh thu

Báo cáo chỉ cộng `don_hangs.tong_tien` của đơn đã hoàn thành. Chỉ mục `don_hangs_thong_ke_idx` gồm trạng thái và thời điểm hoàn thành. Ứng dụng quy đổi biên ngày hoặc tháng tại Việt Nam về múi giờ lưu trữ trước khi truy vấn.

```sql
SELECT COUNT(*) AS so_don, COALESCE(SUM(tong_tien), 0) AS doanh_thu
FROM don_hangs
WHERE trang_thai = 'hoan_thanh'
  AND hoan_thanh_luc >= :tu_utc
  AND hoan_thanh_luc < :den_utc;
```

Hai tham số lần lượt là đầu kỳ và đầu kỳ kế tiếp theo UTC. Truy vấn trực tiếp bảng đơn hàng để mỗi đơn chỉ đóng góp doanh thu một lần, kể cả khi khách mua nhiều mẫu.
