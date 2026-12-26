# Cài đặt Boxing Shop trên máy mới

Dùng một thư mục vừa giải nén hoặc vừa tải từ GitHub. Giữ cả CODE và DATA trong cùng một thư mục gốc. Các lệnh dưới đây dùng PowerShell trên Windows.

## 1. Chuẩn bị

Dự án dùng Laravel 13, PHP 8.4.1 trở lên theo các gói đã khóa trong Composer, Composer 2 và SQLite. Máy phát triển dùng PHP 8.5.13. Bật pdo_sqlite, sqlite3, mbstring và fileinfo. Trang web dùng CSS, JavaScript và phông chữ có sẵn trong public/boxing.

Mở PowerShell ở thư mục chứa CODE, DATA và DOCUMENTATION. Nếu một lệnh báo lỗi, dừng và xử lý lỗi trước khi chạy lệnh sau.

```powershell
Set-Location .\CODE\boxing-shop
php -v
composer --version
php -m | Select-String 'pdo_sqlite|sqlite3|mbstring|fileinfo'
composer install
composer check-platform-reqs
```

## 2. Khởi tạo ứng dụng và SQLite

Chỉ dùng khối sau trong bản cài mới. Nếu đã có tệp cấu hình hoặc cơ sở dữ liệu, giữ nguyên và chuyển sang thư mục cài mới riêng.

```powershell
if ((Test-Path .env) -or (Test-Path database\database.sqlite)) {
    throw 'Thu muc da co cau hinh hoac du lieu. Hay dung ban cai moi.'
}
Copy-Item .env.example .env
New-Item -ItemType File -Path database\database.sqlite
php artisan key:generate
```

Giữ APP_ENV=local và DB_CONNECTION=sqlite trong .env. Đặt APP_URL=http://127.0.0.1:8000 và để DB_DATABASE ở trạng thái chú thích để dùng tệp database/database.sqlite. Ứng dụng cần quyền ghi vào storage, bootstrap/cache và database.

```powershell
php artisan config:clear
php artisan migrate
php artisan storage:link
php artisan db:seed --class=DuLieuMauSeeder
```

Chỉ gọi DuLieuMauSeeder trên cơ sở dữ liệu vừa tạo bảng. Lệnh này tự xếp găng vào danh mục, chép ảnh mẫu vào kho công khai và tạo tài khoản thử. Nếu đã có tài khoản, sản phẩm, danh mục hay đơn hàng, seeder giữ nguyên cửa hàng. Không cần chạy seeder mặc định hoặc nhập thêm SQL.

## 3. Đăng nhập và mở cửa hàng

Lưu hai mật khẩu in ở cuối lần nạp đầu tiên. Mỗi bản cài có mật khẩu riêng. Không đưa mật khẩu, tệp .env hoặc dữ liệu khách hàng lên Git.

| Vai trò | Cách thử |
| --- | --- |
| Khách vãng lai | Dùng cửa sổ ẩn danh, bỏ qua đăng nhập |
| Khách đã đăng ký, còn gọi là thành viên | Dùng khach@example.test và mật khẩu do seeder cấp |
| Quản trị viên | Dùng quantri@example.test và mật khẩu do seeder cấp |

```powershell
php artisan serve
```

Mở [cửa hàng](http://127.0.0.1:8000/), [đăng nhập](http://127.0.0.1:8000/dang-nhap) hoặc vào [quản trị](http://127.0.0.1:8000/admin) sau khi đăng nhập đúng quyền. Lần đầu có bốn mẫu găng, hai danh mục và chưa có đơn hàng. Nếu ảnh bị mất, kiểm tra public/storage có trỏ tới storage/app/public và có bốn ảnh trong storage/app/public/san-pham/demo.

## 4. Trình diễn

Dùng dữ liệu người nhận giả lập, số điện thoại gồm 10 chữ số liền nhau theo biểu mẫu. Chọn găng 12 oz màu trắng để đối chiếu các trường hợp dưới đây.

| Người mua | Số đôi | Mã | Tiền hàng sau ưu đãi | Phí giao hàng | Tổng phải trả |
| --- | ---: | --- | ---: | ---: | ---: |
| Khách vãng lai | 1 | BOX49 | 400.000 đ | 30.000 đ | 430.000 đ |
| Thành viên | 2 | BOX49 | 760.000 đ | 30.000 đ | 790.000 đ |
| Quản trị viên | 1 | Không dùng | 450.000 đ | 30.000 đ | 480.000 đ |

1. Chọn danh mục Găng 10–12 oz. Kiểm tra danh sách thay đổi ngay khi lọc. Mở giỏ, nhập BOX49 rồi bấm **Áp dụng**. Đặt hàng COD và mở chi tiết đơn trong cùng trình duyệt.
2. Đăng nhập bằng tài khoản thành viên. Kiểm tra giá 405.000 đ mỗi đôi, mua hai đôi và áp dụng BOX49. Thử thanh toán trực tuyến mô phỏng thành công, sau đó mở lịch sử đơn.
3. Đăng nhập tài khoản quản trị trong cửa sổ khác. Xem sản phẩm, mở đơn COD rồi lần lượt chuyển từ **Chờ xác nhận** sang **Đã xác nhận**, **Đang giao** và **Hoàn thành**. Mở báo cáo đúng ngày hoàn thành ở Việt Nam. Đơn thứ nhất đóng góp 400.000 đ doanh thu vì phí giao hàng được tách riêng.
4. Trong Chrome, mở công cụ nhà phát triển và bật chế độ thiết bị. Thử trang chủ, giỏ hàng và xác nhận đặt hàng ở 393 × 852 px.

## 5. Kiểm thử

Mở cửa sổ PowerShell thứ hai tại CODE/boxing-shop. Nhóm DuLieuMauTest dùng SQLite trong bộ nhớ và kho ảnh thử riêng.

```powershell
php artisan test --filter=DuLieuMauTest
php artisan test tests/Feature
```
