-- Boxing Shop | Web102 | SQLite
-- Lược đồ tham khảo theo các migration trong CODE/boxing-shop/database/migrations.
-- Chỉ mở bằng SQLite trên CSDL trống để xem thiết kế. Không nhập vào CSDL ứng dụng.
-- Khi cài Laravel, dùng php artisan migrate và làm theo DOCUMENTATION/SETUP.md.
-- Tệp chỉ có cấu trúc. Các giá trị khởi tạo do migration và seeder quản lý.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

-- 1. Tài khoản và hồ sơ
CREATE TABLE users (
    id                INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    name              VARCHAR NOT NULL,
    email             VARCHAR NOT NULL,
    email_verified_at DATETIME,
    password          VARCHAR NOT NULL,
    remember_token    VARCHAR,
    created_at        DATETIME,
    updated_at        DATETIME,
    is_admin          TINYINT(1) NOT NULL DEFAULT 0,
    dien_thoai        VARCHAR,
    dia_chi           VARCHAR
);
CREATE UNIQUE INDEX users_email_unique ON users (email);

-- 2. Sản phẩm, danh mục và trạng thái trưng bày
CREATE TABLE san_phams (
    id         INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    ten        VARCHAR NOT NULL,
    oz         INTEGER NOT NULL,
    mau        VARCHAR NOT NULL,
    gia        INTEGER NOT NULL,
    tonkho     INTEGER NOT NULL,
    created_at DATETIME,
    updated_at DATETIME,
    hinh_anh   VARCHAR
);

CREATE TABLE danh_mucs (
    id        INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    ten       VARCHAR NOT NULL,
    ten_chuan VARCHAR NOT NULL
);
CREATE UNIQUE INDEX danh_mucs_ten_chuan_unique ON danh_mucs (ten_chuan);

CREATE TABLE trung_bay_san_phams (
    san_pham_id INTEGER NOT NULL,
    danh_muc_id INTEGER,
    mo_ta       TEXT,
    dang_ban    TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (san_pham_id),
    FOREIGN KEY (san_pham_id) REFERENCES san_phams (id) ON DELETE CASCADE,
    FOREIGN KEY (danh_muc_id) REFERENCES danh_mucs (id) ON DELETE RESTRICT
);
CREATE INDEX trung_bay_san_phams_danh_muc_id_index ON trung_bay_san_phams (danh_muc_id);

-- 3. Chính sách giá áp dụng khi lập đơn
CREATE TABLE gia_thanh_vien (
    id        INTEGER NOT NULL,
    phan_tram INTEGER NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE ma_giam_gias (
    id         INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    ma         VARCHAR NOT NULL,
    so_tien    INTEGER NOT NULL,
    toi_thieu  INTEGER NOT NULL,
    hoat_dong  TINYINT(1) NOT NULL DEFAULT 0
);
CREATE UNIQUE INDEX ma_giam_gias_ma_unique ON ma_giam_gias (ma);

-- 4. Đơn và từng dòng hàng. tong_tien là tiền hàng sau ưu đãi, chưa cộng phí.
CREATE TABLE don_hangs (
    id                     INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    ho_ten                 VARCHAR NOT NULL,
    dien_thoai             VARCHAR NOT NULL,
    dia_chi                VARCHAR NOT NULL,
    tong_tien              INTEGER NOT NULL,
    created_at             DATETIME,
    updated_at             DATETIME,
    user_id                INTEGER,
    trang_thai             VARCHAR NOT NULL DEFAULT 'cho_xac_nhan',
    hoan_thanh_luc         DATETIME,
    phan_tram_thanh_vien   INTEGER NOT NULL DEFAULT 0,
    giam_thanh_vien        INTEGER NOT NULL DEFAULT 0,
    ma_giam_gia            VARCHAR,
    giam_theo_ma           INTEGER NOT NULL DEFAULT 0,
    phi_giao_hang          INTEGER NOT NULL DEFAULT 0,
    phuong_thuc_thanh_toan VARCHAR,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX don_hangs_thong_ke_idx ON don_hangs (trang_thai, hoan_thanh_luc);

CREATE TABLE chi_tiet_don_hangs (
    id          INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    don_hang_id INTEGER NOT NULL,
    san_pham_id INTEGER NOT NULL,
    so_luong    INTEGER NOT NULL,
    don_gia     INTEGER NOT NULL,
    created_at  DATETIME,
    updated_at  DATETIME,
    FOREIGN KEY (don_hang_id) REFERENCES don_hangs (id) ON DELETE CASCADE,
    FOREIGN KEY (san_pham_id) REFERENCES san_phams (id) ON DELETE RESTRICT
);

-- 5. Các bảng hạ tầng Laravel. sessions.user_id có chỉ mục, không có khóa ngoại.
CREATE TABLE password_reset_tokens (
    email      VARCHAR NOT NULL PRIMARY KEY,
    token      VARCHAR NOT NULL,
    created_at DATETIME
);

CREATE TABLE sessions (
    id            VARCHAR NOT NULL PRIMARY KEY,
    user_id       INTEGER,
    ip_address    VARCHAR,
    user_agent    TEXT,
    payload       TEXT NOT NULL,
    last_activity INTEGER NOT NULL
);
CREATE INDEX sessions_user_id_index ON sessions (user_id);
CREATE INDEX sessions_last_activity_index ON sessions (last_activity);

CREATE TABLE cache (
    "key"      VARCHAR NOT NULL PRIMARY KEY,
    value      TEXT NOT NULL,
    expiration INTEGER NOT NULL
);
CREATE INDEX cache_expiration_index ON cache (expiration);

CREATE TABLE cache_locks (
    "key"      VARCHAR NOT NULL PRIMARY KEY,
    owner      VARCHAR NOT NULL,
    expiration INTEGER NOT NULL
);
CREATE INDEX cache_locks_expiration_index ON cache_locks (expiration);

CREATE TABLE jobs (
    id           INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    queue        VARCHAR NOT NULL,
    payload      TEXT NOT NULL,
    attempts     INTEGER NOT NULL,
    reserved_at  INTEGER,
    available_at INTEGER NOT NULL,
    created_at   INTEGER NOT NULL
);
CREATE INDEX jobs_queue_index ON jobs (queue);

CREATE TABLE job_batches (
    id            VARCHAR NOT NULL PRIMARY KEY,
    name          VARCHAR NOT NULL,
    total_jobs    INTEGER NOT NULL,
    pending_jobs  INTEGER NOT NULL,
    failed_jobs   INTEGER NOT NULL,
    failed_job_ids TEXT NOT NULL,
    options       TEXT,
    cancelled_at  INTEGER,
    created_at    INTEGER NOT NULL,
    finished_at   INTEGER
);

CREATE TABLE failed_jobs (
    id         INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    uuid       VARCHAR NOT NULL,
    connection TEXT NOT NULL,
    queue      TEXT NOT NULL,
    payload    TEXT NOT NULL,
    exception  TEXT NOT NULL,
    failed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX failed_jobs_uuid_unique ON failed_jobs (uuid);

-- Bảng Laravel tự tạo để theo dõi các đợt chạy migration.
CREATE TABLE migrations (
    id        INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
    migration VARCHAR NOT NULL,
    batch     INTEGER NOT NULL
);

COMMIT;
