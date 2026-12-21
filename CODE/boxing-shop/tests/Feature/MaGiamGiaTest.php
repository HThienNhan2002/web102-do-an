<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MaGiamGiaTest extends TestCase
{
    private int $trang;
    private int $den;
    private const QUAN_LY = '/admin/ma-giam-gia';
    private const AP_DUNG = '/ma-giam-gia/ap-dung';
    private const BO = '/ma-giam-gia/bo';

    protected function setUp(): void
    {
        parent::setUp();

        // Không dùng dữ liệu thật của cửa hàng.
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

        $this->trang = $this->taoMau(12, 'Trắng', 450000);
        $this->den = $this->taoMau(14, 'Đen', 520000);
    }

    private function taoMau(int $oz, string $mau, int $gia): int
    {
        return DB::table('san_phams')->insertGetId([
            'ten' => "Găng tay boxing {$oz} oz", 'oz' => $oz, 'mau' => $mau,
            'gia' => $gia, 'tonkho' => 3, 'hinh_anh' => null,
        ]);
    }

    private function taiKhoan(bool $quanTri = false): User
    {
        $user = new User();
        $user->name = $quanTri ? 'Quản trị thử' : 'Thành viên thử';
        $user->email = $quanTri ? 'quantri@example.test' : 'khach@example.test';
        $user->password = Hash::make('MatKhauThu17!');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function nguoiNhan(): array
    {
        return ['ho_ten' => 'Người nhận thử', 'dien_thoai' => '0900000017', 'dia_chi' => 'Địa chỉ kiểm thử'];
    }

    private function baoGia(): string
    {
        $trang = $this->get('/dat-hang')->assertOk();
        $duLieu = $trang->viewData('tinhTien');
        $trang->assertSee('name="bao_gia" value="'.$duLieu['baoGia'].'"', false);

        return $duLieu['baoGia'];
    }

    private function themMa(int $soDoi = 2): void
    {
        $this->withSession(['gio_hang' => [$this->trang => $soDoi]])
            ->post(self::AP_DUNG, ['ma_nhap' => ' box50 '])
            ->assertRedirect('/gio-hang#ma-giam-gia')->assertSessionHas('ma_giam_gia', 'BOX50');
    }

    private function quyTac(): array
    {
        return ['ma' => 'Tet_27', 'so_tien' => 30000, 'toi_thieu' => 400000, 'hoat_dong' => 1];
    }

    public function test_khach_vang_lai_nhap_ma_va_dat_hang_khong_can_tai_khoan(): void
    {
        $this->themMa();
        foreach (['/gio-hang', '/dat-hang'] as $url) {
            $this->get($url)->assertOk()->assertSee('Mã BOX50')
                ->assertSee('900.000 đ')->assertSee('−50.000 đ')->assertSee('850.000 đ')
                ->assertSee('Bỏ mã')->assertDontSee('Giảm thành viên (');
        }
        $this->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $this->baoGia()])
            ->assertRedirect('/gio-hang')->assertSessionMissing('gio_hang')->assertSessionMissing('ma_giam_gia');
        $this->assertDatabaseHas('don_hangs', [
            'user_id' => null, 'ma_giam_gia' => 'BOX50', 'giam_theo_ma' => 50000, 'tong_tien' => 850000,
        ]);
        $this->assertDatabaseHas('chi_tiet_don_hangs', ['don_gia' => 450000, 'so_luong' => 2]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 1]);
        $id = DB::table('don_hangs')->value('id');
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('Mã BOX50')->assertSee('850.000 đ');
    }

    public function test_giam_thanh_vien_truoc_ma_giam_gia_sau(): void
    {
        DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 10]);
        $khach = $this->taiKhoan();
        $this->actingAs($khach);
        $this->themMa(3);
        foreach (['/gio-hang', '/dat-hang'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('1.350.000 đ')->assertSee('−135.000 đ')->assertSee('1.215.000 đ')
                ->assertSee('−50.000 đ')->assertSee('1.165.000 đ');
        }
        $this->post('/dat-hang', $this->nguoiNhan() + [
            'bao_gia' => $this->baoGia(), 'tong_tien' => 1, 'giam_theo_ma' => 999999,
        ])->assertRedirect('/gio-hang')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('don_hangs', [
            'user_id' => $khach->id, 'giam_thanh_vien' => 135000, 'phan_tram_thanh_vien' => 10,
            'ma_giam_gia' => 'BOX50', 'giam_theo_ma' => 50000, 'tong_tien' => 1165000,
        ]);
        $this->assertDatabaseHas('chi_tiet_don_hangs', ['don_gia' => 405000, 'so_luong' => 3]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 0]);
    }

    public function test_kiem_tra_nguong_sau_gia_thanh_vien_va_cho_phep_dung_nguong(): void
    {
        // 520.000 đ giảm 5% còn 494.000 đ.
        $this->actingAs($this->taiKhoan())->withSession(['gio_hang' => [$this->den => 1]])
            ->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('loi_ma')
            ->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('Còn thiếu 6.000 đ')->assertSee('494.000 đ');
        DB::table('ma_giam_gias')->where('ma', 'BOX50')->update(['toi_thieu' => 494000]);
        $this->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('ma_giam_gia', 'BOX50');
        $this->get('/dat-hang')->assertOk()->assertSee('444.000 đ');
    }

    public function test_gio_trong_hoac_ma_khong_hop_le_khong_duoc_giam(): void
    {
        $this->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])
            ->assertRedirect('/gio-hang')->assertSessionMissing('ma_giam_gia');
        $this->withSession(['gio_hang' => [$this->trang => 4]])
            ->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])
            ->assertSessionHas('loi_ma')->assertSessionMissing('ma_giam_gia');
        $this->withSession(['gio_hang' => [$this->trang => 2]]);
        foreach (['', 'MA_SAI', 'BOX 50', 'A', ['BOX50'], str_repeat('X', 21)] as $ma) {
            $this->post(self::AP_DUNG, ['ma_nhap' => $ma])
                ->assertSessionHas('loi_ma')->assertSessionMissing('ma_giam_gia');
        }
        DB::table('ma_giam_gias')->where('ma', 'BOX50')->update(['hoat_dong' => false]);
        $this->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])
            ->assertSessionHas('loi_ma')->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('900.000 đ')->assertDontSee('850.000 đ');
    }

    public function test_nhap_lai_hay_thay_ma_khong_cong_don_tien_giam(): void
    {
        $this->themMa();
        $this->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('ma_giam_gia', 'BOX50');
        $this->get('/gio-hang')->assertOk()->assertSee('850.000 đ')->assertDontSee('800.000 đ');
        DB::table('ma_giam_gias')->insert(array_replace($this->quyTac(), ['ma' => 'TET_27']));
        $this->post(self::AP_DUNG, ['ma_nhap' => 'TET_27'])->assertSessionHas('ma_giam_gia', 'TET_27');
        $this->get('/dat-hang')->assertOk()->assertSee('870.000 đ')->assertDontSee('820.000 đ');
        $this->post(self::BO)->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('900.000 đ')->assertDontSee('Mã TET_27');
    }

    public function test_ma_ap_dung_mot_lan_cho_gio_nhieu_mau(): void
    {
        $this->withSession(['gio_hang' => [$this->den => 1, $this->trang => 2]])
            ->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('1.420.000 đ')->assertSee('1.370.000 đ');
        $this->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $this->baoGia()])->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('don_hangs', ['tong_tien' => 1370000, 'giam_theo_ma' => 50000]);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 2);
    }

    public function test_ap_dung_va_bo_ma_khi_dat_hang_giu_lai_nguoi_nhan(): void
    {
        $duLieu = $this->nguoiNhan() + ['trang_ma' => 'dat-hang', 'ma_nhap' => 'BOX50'];
        $this->withSession(['gio_hang' => [$this->trang => 2]])->get('/dat-hang')
            ->assertOk()->assertSee('formaction="'.route('ma-giam-gia.ap-dung').'"', false);
        $this->post(self::AP_DUNG, $duLieu)->assertRedirect('/dat-hang#ma-giam-gia')
            ->assertSessionHas('ma_giam_gia', 'BOX50');
        $this->get('/dat-hang')->assertOk()->assertSee('Người nhận thử')->assertSee('0900000017')
            ->assertSee('Địa chỉ kiểm thử')->assertSee('850.000 đ');
        $this->post(self::BO, $duLieu)->assertRedirect('/dat-hang#ma-giam-gia')
            ->assertSessionMissing('ma_giam_gia');
        $this->get('/dat-hang')->assertOk()->assertSee('Địa chỉ kiểm thử')->assertSee('900.000 đ');
        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_khong_dat_neu_chi_go_ma_ma_chua_bam_ap_dung(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 2]])
            ->post('/dat-hang', $this->nguoiNhan() + ['ma_nhap' => 'BOX50'])
            ->assertRedirect('/dat-hang#ma-giam-gia')->assertSessionHas('loi_ma');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_giam_so_doi_duoi_nguong_phai_bo_ma_hoac_sua_gio(): void
    {
        $this->themMa();
        $this->patch(route('gio-hang.cap-nhat', ['id' => $this->trang]), ['so_luong' => 1])
            ->assertRedirect('/gio-hang');
        $this->get('/gio-hang')->assertOk()->assertSee('Còn thiếu 50.000 đ')
            ->assertSee('450.000 đ')->assertDontSee('Tiến hành đặt hàng');
        $this->get('/dat-hang')->assertOk()->assertDontSee('class="nut nut-do dh-gui"', false);
        $this->post('/dat-hang', $this->nguoiNhan())->assertSessionHasErrors('gio_hang');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->post(self::BO)->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('Tiến hành đặt hàng');
    }

    public function test_gio_bi_xoa_het_thi_xoa_ma(): void
    {
        $this->themMa();
        $this->delete(route('gio-hang.xoa', ['id' => $this->trang]))
            ->assertRedirect('/gio-hang')->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('Giỏ hàng trống')->assertDontSee('BOX50');
    }

    public function test_tat_ma_khi_khach_dang_xac_nhan_khong_lam_mat_gio_hoac_tru_kho(): void
    {
        $this->themMa();
        $cu = $this->baoGia();
        DB::table('ma_giam_gias')->where('ma', 'BOX50')->update(['hoat_dong' => false]);
        $this->from('/dat-hang')->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $cu])
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('gio_hang')->assertSessionHas('gio_hang');
        $this->get('/dat-hang')->assertOk()->assertSee('đã ngừng áp dụng')
            ->assertDontSee('class="nut nut-do dh-gui"', false);
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_doi_so_tien_giam_can_xac_nhan_lai_bao_gia(): void
    {
        $this->themMa();
        $cu = $this->baoGia();
        DB::table('ma_giam_gias')->where('ma', 'BOX50')->update(['so_tien' => 20000]);
        $this->from('/dat-hang')->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $cu])
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('gio_hang');
        $this->assertDatabaseCount('don_hangs', 0);
        $moi = $this->baoGia();
        $this->assertNotSame($cu, $moi);
        $this->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $moi])->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('don_hangs', ['giam_theo_ma' => 20000, 'tong_tien' => 880000]);
    }

    public function test_gui_kem_tien_giam_khong_the_tu_tao_uu_dai(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 1]])
            ->post('/dat-hang', $this->nguoiNhan() + [
                'ma_giam_gia' => 'BOX50', 'giam_theo_ma' => 50000, 'tong_tien' => 400000,
            ])->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('don_hangs', ['ma_giam_gia' => null, 'giam_theo_ma' => 0, 'tong_tien' => 450000]);
    }

    public function test_lich_su_va_doanh_thu_giu_gia_cu_sau_khi_sua_ma(): void
    {
        $this->actingAs($this->taiKhoan());
        $this->themMa();
        $this->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $this->baoGia()])->assertRedirect('/gio-hang');
        $id = DB::table('don_hangs')->value('id');
        DB::table('ma_giam_gias')->where('ma', 'BOX50')->update(['ma' => 'MOI', 'so_tien' => 20000]);
        DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 25]);
        DB::table('san_phams')->where('id', $this->trang)->update(['gia' => 990000]);
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('Mã BOX50')->assertSee('−50.000 đ')
            ->assertSee('900.000 đ')->assertSee('855.000 đ')->assertSee('805.000 đ')->assertDontSee('Mã MOI');
        $this->get('/lich-su-don-hang')->assertOk()->assertSee('805.000 đ');
        $this->actingAs($this->taiKhoan(true))->get('/admin/don-hang/'.$id)
            ->assertOk()->assertSee('Mã BOX50')->assertSee('900.000 đ')->assertSee('805.000 đ');
        $chuaGiao = $this->get('/admin/thong-ke')->assertOk();
        $this->assertSame(0, $chuaGiao->viewData('tongHop')['tat_ca']['doanh_thu']);
        DB::table('don_hangs')->where('id', $id)->update(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()]);
        $daGiao = $this->get('/admin/thong-ke')->assertOk()->assertSee('805.000 đ');
        $this->assertSame(805000, $daGiao->viewData('tongHop')['tat_ca']['doanh_thu']);
    }

    public function test_chi_quan_tri_vien_duoc_quan_ly_ma(): void
    {
        $this->get(self::QUAN_LY)->assertRedirect('/dang-nhap');
        $this->post(self::QUAN_LY, $this->quyTac())->assertRedirect('/dang-nhap');
        $this->actingAs($this->taiKhoan())->get(self::QUAN_LY)->assertForbidden();
        $this->post(self::QUAN_LY, $this->quyTac())->assertForbidden();
        $this->patch(self::QUAN_LY.'/1', $this->quyTac())->assertForbidden();
        $this->assertDatabaseCount('ma_giam_gias', 1);
        $this->actingAs($this->taiKhoan(true))->get(self::QUAN_LY)->assertOk()
            ->assertSee('BOX50')->assertSee('50.000 đ')->assertSee('500.000 đ');
        $this->withSession(['gio_hang' => [$this->trang => 2]])
            ->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('loi_ma')
            ->assertSessionMissing('ma_giam_gia');
    }

    public function test_quan_tri_tao_doi_va_tat_ma(): void
    {
        $this->actingAs($this->taiKhoan(true))->post(self::QUAN_LY, $this->quyTac())
            ->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ma_giam_gias', ['ma' => 'TET_27', 'hoat_dong' => 1]);
        $id = DB::table('ma_giam_gias')->where('ma', 'TET_27')->value('id');
        $this->get(self::QUAN_LY.'?sua='.$id)->assertOk()->assertSee('Sửa mã TET_27')
            ->assertSee('value="PATCH"', false);
        $this->patch(self::QUAN_LY.'/'.$id, array_replace($this->quyTac(), [
            'so_tien' => '40000', 'toi_thieu' => '600000', 'hoat_dong' => '0',
        ]))->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ma_giam_gias', [
            'ma' => 'TET_27', 'so_tien' => 40000, 'toi_thieu' => 600000, 'hoat_dong' => 0,
        ]);
        $this->assertDatabaseCount('ma_giam_gias', 2);
        $this->patch(self::QUAN_LY.'/99999', $this->quyTac())->assertNotFound();
    }

    public function test_tu_choi_ma_trung_tien_am_va_nguong_sai(): void
    {
        $this->actingAs($this->taiKhoan(true));
        foreach ([
            ['ma', 'box50'], ['ma', 'A B'], ['ma', ''], ['ma', ['BOX50']],
            ['so_tien', 0], ['so_tien', -1], ['so_tien', '2.5'],
            ['toi_thieu', 30000], ['toi_thieu', 29000], ['hoat_dong', 2],
        ] as [$truong, $giaTri]) {
            $this->from(self::QUAN_LY)->post(self::QUAN_LY, array_replace($this->quyTac(), [$truong => $giaTri]))
                ->assertRedirect(self::QUAN_LY)->assertSessionHasErrors($truong);
        }
        $this->assertDatabaseCount('ma_giam_gias', 1);
    }
}
