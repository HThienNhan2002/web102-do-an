<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DoanhThu;
use App\Support\TrangThaiDonHang;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTongQuanTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.timezone' => 'UTC',
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertExitCode(0);

        $this->admin = $this->taiKhoan('quantri@example.test', true);
    }

    private function taiKhoan(string $email, bool $quanTri = false): User
    {
        $user = new User();
        $user->name = $quanTri ? 'Quản trị thử' : 'Khách thử';
        $user->email = $email;
        $user->password = Hash::make('DuLieuThuNghiem21!');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function mau(int $oz): int
    {
        return (int) DB::table('san_phams')->insertGetId([
            'ten' => "Găng tay {$oz} oz", 'oz' => $oz, 'mau' => 'Đen',
            'tonkho' => 5, 'gia' => 450000,
        ]);
    }

    private function don(int $tien, string $trangThai, ?string $luc = null, string $ten = 'Nhận thử'): int
    {
        return (int) DB::table('don_hangs')->insertGetId([
            'ho_ten' => $ten, 'dien_thoai' => '0900000021', 'dia_chi' => 'Địa chỉ riêng tư',
            'tong_tien' => $tien, 'phi_giao_hang' => 30000, 'trang_thai' => $trangThai,
            'hoan_thanh_luc' => $luc, 'created_at' => '2026-10-01 00:00:00',
            'updated_at' => '2026-12-20 02:00:00',
        ]);
    }

    private function moc(string $ngay = '2026-12-22'): CarbonImmutable
    {
        return CarbonImmutable::parse($ngay, 'Asia/Ho_Chi_Minh');
    }

    public function test_chi_quan_tri_vien_xem_duoc_tong_quan(): void
    {
        $this->don(760000, 'cho_xac_nhan', null, 'Người nhận chỉ admin thấy');
        $this->get('/admin')->assertRedirect()->assertDontSee('Người nhận chỉ admin thấy');
        $khach = $this->taiKhoan('khach@example.test');
        $r = $this->actingAs($khach)->get('/admin');
        $this->assertContains($r->getStatusCode(), [302, 403, 404]);
        $r->assertDontSee('Người nhận chỉ admin thấy');
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Tổng quan cửa hàng')->assertSee('Người nhận chỉ admin thấy');
    }

    public function test_giu_lien_ket_quan_tri_cua_hang_va_dang_xuat(): void
    {
        $trang = $this->actingAs($this->admin)->get('/admin')->assertOk();
        foreach (['san-pham.index', 'danh-muc.index', 'don-hang.index', 'khach-hang.index',
            'thong-ke.index', 'gia-thanh-vien.edit', 'ma-giam-gia.index'] as $ten) {
            $trang->assertSee('href="'.route('admin.'.$ten).'"', false);
        }
        $trang->assertSee('Tra cứu khách hàng')->assertSee('Danh mục và hiển thị sản phẩm')
            ->assertSee('href="'.url('/').'"', false)->assertSee('action="'.route('dang-xuat').'"', false)
            ->assertSee('method="POST"', false)->assertSee('name="_token"', false)
            ->assertSee('boxing/admin-tong-quan.css')->assertSee('Xem số liệu từng ngày');
    }

    public function test_kho_trong_chua_co_don_va_khong_chia_cho_khong(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Chưa có đơn hàng.')->assertSee('7 ngày qua chưa có đơn hoàn thành.')
            ->assertSee('0 đ')->assertDontSee('NaN%')->assertDontSee('INF%');
        $ngay = DoanhThu::bayNgay($this->moc());
        $this->assertCount(7, $ngay);
        $this->assertSame(0, array_sum(array_column($ngay, 'so_don')));
        $this->assertSame(0, array_sum(array_column($ngay, 'doanh_thu')));
    }

    public function test_dem_khach_khong_tinh_admin_dem_mau_ke_ca_tam_an(): void
    {
        $this->taiKhoan('admin2@example.test', true);
        $this->taiKhoan('khach1@example.test');
        $this->taiKhoan('khach2@example.test');
        $this->mau(12);
        $an = $this->mau(14);
        DB::table('trung_bay_san_phams')->insert(['san_pham_id' => $an, 'dang_ban' => false]);
        $this->don(450000, 'cho_xac_nhan');
        $this->don(540000, 'da_huy');
        $this->don(405000, 'hoan_thanh', '2026-12-21 06:00:00');
        $r = $this->actingAs($this->admin)->get('/admin')->assertOk();
        $this->assertSame(2, (int) $r->viewData('tongKhachHang'));
        $this->assertSame(2, (int) $r->viewData('tongSanPham'));
        $this->assertSame(3, (int) $r->viewData('tongDonHang'));
    }

    public function test_chi_tinh_doanh_thu_don_hoan_thanh_va_khong_cong_phi(): void
    {
        foreach (['cho_xac_nhan', 'da_xac_nhan', 'dang_giao', 'da_huy'] as $ma) {
            $this->don(450000, $ma, '2026-12-22 03:00:00');
        }
        $id = $this->don(760000, 'hoan_thanh', '2026-12-22 03:00:00');
        DB::table('don_hangs')->where('id', $id)->update([
            'giam_thanh_vien' => 90000, 'giam_theo_ma' => 50000,
        ]);
        $tong = DoanhThu::tongHop(DoanhThu::cacKy($this->moc()));
        foreach ($tong as $giaTri) {
            $this->assertSame(['so_don' => 1, 'doanh_thu' => 760000], $giaTri);
        }
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('760.000 đ')->assertSee('790.000 đ')->assertSee('1 đơn hoàn thành');
    }

    public function test_nhieu_dong_san_pham_khong_lam_nhan_doi_doanh_thu(): void
    {
        $id = $this->don(970000, 'hoan_thanh', '2026-12-22 01:30:00');
        foreach ([12 => 450000, 14 => 520000] as $oz => $gia) {
            DB::table('chi_tiet_don_hangs')->insert([
                'don_hang_id' => $id, 'san_pham_id' => $this->mau($oz),
                'so_luong' => 1, 'don_gia' => $gia,
            ]);
        }
        DB::table('san_phams')->update(['gia' => 999000]);
        $ngay = DoanhThu::bayNgay($this->moc());
        $this->assertSame(970000, $ngay['2026-12-22']['doanh_thu']);
        $this->assertSame(1, $ngay['2026-12-22']['so_don']);
        $r = $this->actingAs($this->admin)->get('/admin/thong-ke?ky=ngay&ngay=2026-12-22');
        $r->assertOk()->assertViewHas('soDoi', 2);
        $this->assertSame(970000, $r->viewData('tongHop')['ngay']['doanh_thu']);
    }

    public function test_phan_ngay_dung_moc_nua_dem_viet_nam_va_dien_ngay_trong(): void
    {
        // 17 giờ UTC là 0 giờ hôm sau ở Việt Nam.
        $this->don(10000, 'hoan_thanh', '2026-12-15 16:59:59');
        $this->don(20000, 'hoan_thanh', '2026-12-15 17:00:00');
        $this->don(30000, 'hoan_thanh', '2026-12-21 16:59:59');
        $this->don(40000, 'hoan_thanh', '2026-12-21 17:00:00');
        $this->don(50000, 'hoan_thanh', '2026-12-22 16:59:59');
        $this->don(60000, 'hoan_thanh', '2026-12-22 17:00:00');
        $ds = DoanhThu::bayNgay($this->moc());
        $this->assertSame('2026-12-16', array_key_first($ds));
        $this->assertSame('2026-12-22', array_key_last($ds));
        $this->assertSame([20000, 0, 0, 0, 0, 30000, 90000], array_column($ds, 'doanh_thu'));
        $this->assertSame([1, 0, 0, 0, 0, 1, 2], array_column($ds, 'so_don'));
    }

    public function test_qua_nam_moi_bieu_do_khop_bao_cao_ngay_va_thang(): void
    {
        $this->don(120000, 'hoan_thanh', '2026-12-31 16:59:59');
        $this->don(340000, 'hoan_thanh', '2026-12-31 17:00:00');
        $this->don(560000, 'hoan_thanh', '2027-01-01 17:00:00');
        $moc = $this->moc('2027-01-02');
        $ds = DoanhThu::bayNgay($moc);
        $this->assertSame('2026-12-27', array_key_first($ds));
        $this->assertSame(1020000, array_sum(array_column($ds, 'doanh_thu')));
        $r = $this->actingAs($this->admin)->get('/admin/thong-ke?ky=thang&ngay=2027-01-02')->assertOk();
        $this->assertSame(900000, $r->viewData('tongHop')['thang']['doanh_thu']);
        $this->assertSame($ds['2027-01-02']['doanh_thu'], $r->viewData('tongHop')['ngay']['doanh_thu']);
    }

    public function test_don_cu_thieu_thoi_diem_chi_cong_vao_tat_ca_thoi_gian(): void
    {
        $this->don(430000, 'hoan_thanh');
        $tong = DoanhThu::tongHop(DoanhThu::cacKy($this->moc()));
        $this->assertSame(['so_don' => 1, 'doanh_thu' => 430000], $tong['tat_ca']);
        $this->assertSame(0, $tong['ngay']['so_don']);
        $this->assertSame(0, $tong['thang']['doanh_thu']);
        $this->assertSame(0, array_sum(array_column(DoanhThu::bayNgay($this->moc()), 'doanh_thu')));
    }

    public function test_hien_thi_dung_nam_trang_thai_va_duong_dan_loc(): void
    {
        foreach (array_keys(TrangThaiDonHang::TEN) as $ma) {
            $this->don(450000, $ma);
        }
        $this->don(510000, 'cho_xac_nhan');
        $trang = $this->actingAs($this->admin)->get('/admin')->assertOk();
        foreach (TrangThaiDonHang::TEN as $ma => $ten) {
            $soDon = $ma === 'cho_xac_nhan' ? 2 : 1;
            $url = route('admin.don-hang.index', ['trang_thai' => $ma]);
            $trang->assertSee($url);
            $this->assertMatchesRegularExpression(
                '~<span>'.preg_quote($ten, '~').'</span>\s*<strong>'.$soDon.'</strong>~u',
                $trang->getContent()
            );
            $ds = $this->get($url)->assertOk()->viewData('danhSachDonHang');
            $this->assertSame($soDon, $ds->total());
        }
    }

    public function test_chi_nam_don_moi_nhat_ten_duoc_escape_khong_lo_dia_chi(): void
    {
        $this->don(100000, 'da_huy', null, 'Đơn cũ nhất');
        for ($i = 1; $i <= 4; $i++) {
            $this->don(400000, 'cho_xac_nhan', null, 'Khách số '.$i);
        }
        $moi = $this->don(500000, 'cho_xac_nhan', null, 'Người nhận <b>Mới</b>');
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSeeInOrder(['Người nhận <b>Mới</b>', 'Khách số 4', 'Khách số 3', 'Khách số 2', 'Khách số 1'])
            ->assertDontSee('Đơn cũ nhất')->assertDontSee('<b>Mới</b>', false)
            ->assertDontSee('0900000021')->assertDontSee('Địa chỉ riêng tư')
            ->assertSee(route('admin.don-hang.show', $moi))->assertSee('530.000 đ');
    }

    public function test_don_khong_dong_van_dem_khi_hoan_thanh(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 22)->setTime(3, 0));
        try {
            $this->don(0, 'hoan_thanh', '2026-12-22 03:00:00');
            $this->actingAs($this->admin)->get('/admin')->assertOk()
                ->assertSee('1 đơn hoàn thành')->assertSee('tiền hàng bằng 0 đ')
                ->assertDontSee('7 ngày qua chưa có đơn hoàn thành.');
        } finally {
            $this->travelBack();
        }
    }

    public function test_lien_ket_tung_ngay_theo_gio_viet_nam(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 21)->setTime(17, 5));
        try {
            $trang = $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('22/12/2026');
            foreach (range(16, 22) as $ngay) {
                $trang->assertSee(route('admin.thong-ke.index', ['ky' => 'ngay', 'ngay' => '2026-12-'.$ngay]));
            }
            $trang->assertSee(route('admin.thong-ke.index', ['ky' => 'thang', 'ngay' => '2026-12-22']));
        } finally {
            $this->travelBack();
        }
    }

    public function test_hoan_thanh_don_thi_doanh_thu_cap_nhat_khong_tru_them_kho(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 22)->setTime(10, 30));
        try {
            $id = $this->don(760000, 'dang_giao');
            $mau = $this->mau(12);
            DB::table('chi_tiet_don_hangs')->insert([
                'don_hang_id' => $id, 'san_pham_id' => $mau,
                'so_luong' => 2, 'don_gia' => 380000,
            ]);
            $this->actingAs($this->admin)->get('/admin')->assertOk()
                ->assertSee('790.000 đ')->assertDontSee('760.000 đ');
            $this->patch('/admin/don-hang/'.$id, [
                'trang_thai_cu' => 'dang_giao', 'trang_thai' => 'hoan_thanh',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->get('/admin')->assertOk()->assertSee('790.000 đ')
                ->assertSee('760.000 đ')->assertSee('1 đơn hoàn thành')
                ->assertDontSee('7 ngày qua chưa có đơn hoàn thành.');
            $this->get('/admin/thong-ke?ky=ngay&ngay=2026-12-22')->assertOk()->assertSee('760.000 đ');
            $this->assertDatabaseHas('san_phams', ['id' => $mau, 'tonkho' => 5]);
        } finally {
            $this->travelBack();
        }
    }
}
