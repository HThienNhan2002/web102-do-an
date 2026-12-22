<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminKhachHangTest extends TestCase
{
    private const KHACH = '/admin/khach-hang';
    private const DON = '/admin/don-hang';
    private User $admin;
    private User $an;
    private User $binh;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertExitCode(0);

        $this->admin = $this->taiKhoan('Quản trị thử', 'admin@example.test', true);
        $this->an = $this->taiKhoan('Nguyễn Ánh An', 'an@example.test');
        $this->binh = $this->taiKhoan('Trần Bình', 'binh@example.test');
        $this->an->dien_thoai = '0911111122';
        $this->an->dia_chi = 'Địa chỉ riêng của An';
        $this->an->email_verified_at = now();
        $this->an->saveOrFail();
    }

    private function taiKhoan(string $ten, string $email, bool $quanTri = false): User
    {
        $user = new User();
        $user->name = $ten;
        $user->email = $email;
        $user->is_admin = $quanTri;
        $user->password = Hash::make('DuLieuKiemThu20!');
        $user->saveOrFail();

        return $user;
    }

    private function don(?User $chu, string $ten, string $so = '0987654321', string $trangThai = 'cho_xac_nhan'): int
    {
        return (int) DB::table('don_hangs')->insertGetId([
            'user_id' => $chu?->id, 'ho_ten' => $ten, 'dien_thoai' => $so,
            'dia_chi' => 'Nơi nhận khi mua', 'trang_thai' => $trangThai,
            'tong_tien' => 760000, 'phi_giao_hang' => 30000,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function timDon(string $tuKhoa, ?string $trangThai = null): array
    {
        $url = self::DON.'?'.http_build_query(['tu_khoa' => $tuKhoa, 'trang_thai' => $trangThai]);
        $trang = $this->get($url)->assertOk()->viewData('danhSachDonHang');

        return $trang->getCollection()->pluck('id')->all();
    }

    public function test_khach_khong_duoc_xem_danh_sach_hoac_truy_cap_tung_ho_so(): void
    {
        $cacTrang = [self::KHACH, self::KHACH.'/'.$this->an->id, self::DON.'?tu_khoa=An'];
        foreach ($cacTrang as $url) {
            $this->get($url)->assertRedirect()->assertDontSee('an@example.test');
        }
        $this->actingAs($this->binh);
        foreach ($cacTrang as $url) {
            $phanHoi = $this->get($url);
            $this->assertContains($phanHoi->getStatusCode(), [302, 403, 404]);
            $phanHoi->assertDontSee('an@example.test')->assertDontSee('Địa chỉ riêng của An');
        }
    }

    public function test_danh_sach_chi_co_khach_va_khong_lay_mat_khau_hay_dia_chi(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Tra cứu khách hàng');
        $trang = $this->get(self::KHACH)->assertOk()->assertSee('2 khách hàng')
            ->assertSee($this->an->email)->assertSee($this->binh->email)
            ->assertDontSee($this->admin->email)->assertDontSee($this->an->dia_chi)
            ->assertDontSee($this->an->password, false);
        $khach = $trang->viewData('danhSachKhach')->items()[0];
        foreach (['password', 'remember_token', 'dia_chi'] as $cot) {
            $this->assertArrayNotHasKey($cot, $khach->getAttributes());
        }
    }

    public function test_tim_khach_theo_ten_khong_dau_email_va_dien_thoai_bat_dau_bang_khong(): void
    {
        $this->actingAs($this->admin);
        foreach (['NGUYEN ANH', '  ánh an  ', 'AN@EXAMPLE', '0911111'] as $tu) {
            $this->get(self::KHACH.'?'.http_build_query(['tu_khoa' => $tu]))->assertOk()
                ->assertSee('1 khách hàng')->assertSee($this->an->email)->assertDontSee($this->binh->email);
        }
        $this->get(self::KHACH.'?tu_khoa=admin')->assertOk()->assertSee('Không có khách hàng phù hợp.');
    }

    public function test_loc_xac_minh_ket_hop_tu_khoa_va_bo_qua_quan_tri_vien(): void
    {
        $this->actingAs($this->admin);
        $this->get(self::KHACH.'?tu_khoa=example&xac_minh=da')->assertOk()
            ->assertSee('Đã xác minh email')->assertSee($this->an->email)->assertDontSee($this->binh->email);
        $this->get(self::KHACH.'?tu_khoa=example&xac_minh=cho')->assertOk()
            ->assertSee('Chưa xác minh email')->assertSee($this->binh->email)
            ->assertDontSee($this->an->email)->assertDontSee($this->admin->email);
        $this->get(self::KHACH.'?tu_khoa=binh&xac_minh=da')->assertOk()->assertSee('0 khách hàng');
    }

    public function test_mo_ho_so_dung_nguoi_va_chan_id_quan_tri_hoac_khong_ton_tai(): void
    {
        $this->actingAs($this->admin);
        $trang = $this->get(self::KHACH.'/'.$this->an->id)->assertOk()
            ->assertSee($this->an->name)->assertSee($this->an->dien_thoai)
            ->assertSee($this->an->dia_chi)->assertSee('Đã xác minh email')->assertDontSee($this->binh->email);
        $this->assertArrayNotHasKey('password', $trang->viewData('khach')->getAttributes());
        $this->get(self::KHACH.'/'.$this->admin->id)->assertNotFound();
        $this->get(self::KHACH.'/999999')->assertNotFound();
        $this->get(self::KHACH.'/abc')->assertNotFound();
    }

    public function test_ho_so_chua_co_thong_tin_lien_he_va_chua_mua_hang(): void
    {
        $this->actingAs($this->admin)->get(self::KHACH.'/'.$this->binh->id)->assertOk()
            ->assertSee('Chưa cập nhật')->assertSee('Chưa xác minh email')
            ->assertSee('Tài khoản này chưa có đơn hàng.');
        $this->get(self::DON)->assertOk()->assertSee('Không có đơn hàng phù hợp.');
    }

    public function test_dem_va_xem_don_theo_user_id_ke_ca_khi_trung_so_dien_thoai(): void
    {
        $this->don($this->an, 'Người nhận quà');
        $this->don($this->an, 'Đơn đã hủy', '0901111200', 'da_huy');
        $this->don(null, 'Khách trùng số', $this->an->dien_thoai);
        $this->don($this->binh, 'Người khác trùng số', $this->an->dien_thoai);
        $this->actingAs($this->admin);
        $ds = $this->get(self::KHACH)->assertOk()->viewData('danhSachKhach');
        $dem = $ds->getCollection()->pluck('so_don', 'id');
        $this->assertSame(2, (int) $dem[$this->an->id]);
        $this->assertSame(1, (int) $dem[$this->binh->id]);
        $this->get(self::KHACH.'/'.$this->an->id.'?user_id='.$this->binh->id)->assertOk()
            ->assertSee('Đơn hàng của tài khoản (2)')->assertSee('Người nhận quà')
            ->assertSee('Đơn đã hủy')->assertSee('790.000 đ')->assertSee('760.000 đ')
            ->assertDontSee('Khách trùng số')->assertDontSee('Người khác trùng số');
    }

    public function test_chi_tiet_don_phan_biet_chu_tai_khoan_voi_nguoi_nhan_va_don_vang_lai(): void
    {
        $cuaAn = $this->don($this->an, 'Người được tặng');
        $vangLai = $this->don(null, 'Khách không đăng nhập', $this->an->dien_thoai);
        $quanTri = $this->don($this->admin, 'Người nhận khác');
        $this->actingAs($this->admin);
        $this->get(self::DON.'/'.$cuaAn)->assertOk()->assertSee('Người được tặng')
            ->assertSee('Nơi nhận khi mua')->assertSee($this->an->name)
            ->assertSee(route('admin.khach-hang.show', $this->an->id))->assertDontSee($this->an->dia_chi);
        $this->get(self::DON.'/'.$vangLai)->assertOk()->assertSee('Đơn vãng lai')
            ->assertDontSee('Xem hồ sơ')->assertDontSee($this->an->name);
        $this->get(self::DON.'/'.$quanTri)->assertOk()->assertDontSee('Xem hồ sơ')->assertDontSee('Đơn vãng lai');
    }

    public function test_tim_chinh_xac_ma_don_khong_nham_voi_so_dien_thoai(): void
    {
        $id = $this->don(null, 'Mẫu đầu tiên');
        $this->don(null, 'Mẫu khác', str_pad((string) $id, 10, '0', STR_PAD_LEFT));
        $this->actingAs($this->admin);
        $this->assertSame([$id], $this->timDon('#'.$id));
        $this->assertSame([], $this->timDon('#'.$id, 'da_huy'));
        foreach (['#', '#abc', '#0', '#'.str_repeat('9', 50)] as $sai) {
            $this->assertSame([], $this->timDon($sai));
        }
    }

    public function test_tim_don_vang_lai_theo_nguoi_nhan_dien_thoai_va_trang_thai(): void
    {
        $id = $this->don(null, 'Đặng Ngọc Thảo', '0903333333');
        $huy = $this->don(null, 'Đặng Ngọc Lan', '0904444444', 'da_huy');
        $this->actingAs($this->admin);
        $this->assertSame([$huy, $id], $this->timDon('dang ngoc'));
        $this->assertSame([$id], $this->timDon('THẢO'));
        $this->assertSame([$huy], $this->timDon('0904444'));
        $this->assertSame([$id], $this->timDon('Đặng', 'cho_xac_nhan'));
    }

    public function test_tim_bang_ho_so_van_phai_khop_trang_thai_va_khong_lan_don_vang_lai(): void
    {
        $id = $this->don($this->an, 'Nhận hộ');
        $huy = $this->don($this->an, 'Nhận hộ lần hai', '0987654321', 'da_huy');
        $this->don(null, 'Khác tài khoản');
        $this->actingAs($this->admin);
        $this->assertSame([$huy, $id], $this->timDon('an@example.test'));
        $this->assertSame([$huy], $this->timDon('nguyen anh', 'da_huy'));
        $this->assertSame([$id], $this->timDon($this->an->dien_thoai, 'cho_xac_nhan'));
        $this->assertSame([], $this->timDon('an@example.test', 'dang_giao'));
    }

    public function test_phan_tram_gach_duoi_va_cham_than_la_ky_tu_thuong(): void
    {
        $id = $this->don(null, 'Nhóm 50%_A!');
        $this->don(null, 'Nhóm 500A');
        $this->actingAs($this->admin);
        foreach (['%', '_', '!', '50%_A!'] as $tu) {
            $this->assertSame([$id], $this->timDon($tu));
        }
        $this->get(self::KHACH.'?tu_khoa=%25')->assertOk()->assertSee('0 khách hàng');
    }

    public function test_phan_trang_don_giu_tu_khoa_va_trang_thai(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->don($this->an, "Đợt mua {$i}");
        }
        $this->don($this->an, 'Đợt mua hủy', '0902222222', 'da_huy');
        $this->don(null, 'Đơn khác');
        $this->actingAs($this->admin);
        $trang = $this->get(self::DON.'?tu_khoa=dot&trang_thai=cho_xac_nhan')->assertOk()
            ->assertSee('11 đơn hàng')->assertSee('Trang sau')->viewData('danhSachDonHang');
        $this->assertCount(10, $trang->items());
        $this->assertStringContainsString('tu_khoa=dot', $trang->nextPageUrl());
        $this->assertStringContainsString('trang_thai=cho_xac_nhan', $trang->nextPageUrl());
        $this->get($trang->nextPageUrl())->assertOk()->assertSee('Trang 2 / 2')
            ->assertSee('Đợt mua 1')->assertDontSee('Đợt mua hủy')->assertDontSee('Đơn khác');
        $this->get(self::KHACH.'/'.$this->an->id.'?page=2')->assertOk()
            ->assertSee('Trang 2 / 2')->assertSee('Đợt mua 1')->assertDontSee('Đơn khác');
    }

    public function test_phan_trang_khach_giu_tu_khoa_va_loc_xac_minh(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->taiKhoan("Học viên {$i}", "hoc{$i}@example.test");
        }
        $this->actingAs($this->admin);
        $ds = $this->get(self::KHACH.'?tu_khoa=hoc&xac_minh=cho')->assertOk()
            ->assertSee('11 khách hàng')->viewData('danhSachKhach');
        $this->assertCount(10, $ds->items());
        $this->assertStringContainsString('tu_khoa=hoc', $ds->nextPageUrl());
        $this->assertStringContainsString('xac_minh=cho', $ds->nextPageUrl());
        $this->get($ds->nextPageUrl())->assertOk()->assertSee('Trang 2 / 2')
            ->assertSee('hoc1@example.test')->assertDontSee('hoc11@example.test')->assertDontSee($this->an->email);
    }

    public function test_tu_choi_bo_loc_sai_dinh_dang(): void
    {
        $this->actingAs($this->admin);
        $this->getJson(self::KHACH.'?tu_khoa[]=a&xac_minh=khac&page=0')
            ->assertStatus(422)->assertJsonValidationErrors(['tu_khoa', 'xac_minh', 'page']);
        $this->getJson(self::DON.'?tu_khoa='.str_repeat('a', 256).'&trang_thai=sai')
            ->assertStatus(422)->assertJsonValidationErrors(['tu_khoa', 'trang_thai']);
        $this->getJson(self::KHACH.'/'.$this->an->id.'?page=-1')
            ->assertStatus(422)->assertJsonValidationErrors('page');
    }

    public function test_hien_thi_ten_dia_chi_va_tu_khoa_duoi_dang_van_ban(): void
    {
        $this->an->name = 'Thành viên <b>An</b>';
        $this->an->dia_chi = '<i>Nơi nhận</i>';
        $this->an->saveOrFail();
        $this->actingAs($this->admin);
        $this->get(self::KHACH.'/'.$this->an->id)->assertOk()
            ->assertSee($this->an->name)->assertSee($this->an->dia_chi)
            ->assertDontSee('<b>An</b>', false)->assertDontSee('<i>Nơi nhận</i>', false);
        $this->get(self::DON.'?tu_khoa='.rawurlencode('"<b>test</b>'))->assertOk()
            ->assertSee('"<b>test</b>')->assertDontSee('<b>test</b>', false);
    }
}
