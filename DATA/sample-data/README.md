# Dữ liệu mẫu của Boxing Shop

Bản cài mới dùng danh sách [gang-tay.json](gang-tay.json) và bốn ảnh gốc trong [anh/](anh/). Mỗi mẫu bắt đầu với 20 đôi để có thể trình diễn nhiều lần. Đây là số lượng giả lập.

| Cỡ | Màu | Danh mục | Giá niêm yết | Giá thành viên |
| --- | --- | --- | ---: | ---: |
| 12 oz | Trắng | Găng 10–12 oz | 450.000 đ | 405.000 đ |
| 14 oz | Đen | Găng 14–16 oz | 520.000 đ | 468.000 đ |
| 16 oz | Đỏ | Găng 14–16 oz | 600.000 đ | 540.000 đ |
| 10 oz | Xanh | Găng 10–12 oz | 400.000 đ | 360.000 đ |

[DuLieuMauSeeder](../../CODE/boxing-shop/database/seeders/DuLieuMauSeeder.php) nạp sản phẩm trước khi gọi DanhMucSeeder. Seeder đặt mức giảm thành viên 10% và thêm BOX49. Migration đã tạo BOX50. Mỗi đơn dùng tối đa một mã, xét ngưỡng sau khi trừ ưu đãi thành viên, trước phí giao hàng.

- BOX49 giảm 50.000 đ khi tiền hàng từ 100.000 đ.
- BOX50 giảm 50.000 đ khi tiền hàng từ 500.000 đ.

Seeder tạo hai tài khoản dùng thử với mật khẩu ngẫu nhiên, không tạo đơn hàng. Dữ liệu của khách và đơn cũ không nằm trong bộ mẫu. Khi sửa sản phẩm qua trang quản trị, ứng dụng thao tác trên bản sao ảnh trong kho công khai của Laravel.

Xem [hướng dẫn cài đặt](../../DOCUMENTATION/SETUP.md) để nạp dữ liệu và chạy thử.
