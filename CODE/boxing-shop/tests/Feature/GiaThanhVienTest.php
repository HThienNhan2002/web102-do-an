<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\GiaThanhVien;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GiaThanhVienTest extends TestCase
{
    private int $trang;
    private int $den;
    private const QUAN_LY = '/admin/gia-thanh-vien';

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
        $user->password = Hash::make('MatKhauThu16!');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function nguoiNhan(): array
    {
        return ['ho_ten' => 'Người nhận thử', 'dien_thoai' => '0900000016', 'dia_chi' => 'Địa chỉ kiểm thử'];
    }

    private function baoGia(): string
    {
        $trang = $this->get('/dat-hang')->assertOk();
        $duLieu = $trang->viewData('tinhTien');
        $trang->assertSee('name="bao_gia" value="'.$duLieu['baoGia'].'"', false);

        return $duLieu['baoGia'];
    }

    public function test_khach_vang_lai_mua_gia_niem_yet_ke_ca_khi_gui_kem_gia_khac(): void
    {
        $this->get('/')->assertOk()->assertSee('450.000 đ')->assertDontSee('427.500 đ');
        $this->withSession(['gio_hang' => [$this->trang => 2]])->get('/gio-hang')
            ->assertOk()->assertSee('900.000 đ')->assertDontSee('855.000 đ');
        $this->get('/dat-hang')->assertOk()->assertSee('900.000 đ');
        $this->post('/dat-hang', $this->nguoiNhan() + [
            'user_id' => 123, 'phan_tram_thanh_vien' => 99, 'don_gia' => 1, 'tong_tien' => 2,
        ])->assertRedirect('/gio-hang')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('don_hangs', [
            'user_id' => null, 'giam_thanh_vien' => 0, 'phan_tram_thanh_vien' => 0, 'tong_tien' => 900000,
        ]);
        $this->assertDatabaseHas('chi_tiet_don_hangs', ['don_gia' => 450000, 'so_luong' => 2]);
    }

    public function test_gia_thanh_vien_tu_danh_sach_den_xac_nhan(): void
    {
        $this->actingAs($this->taiKhoan())->get('/')->assertOk()
            ->assertSee('Giá thành viên · Đã giảm 5%')->assertSee('427.500 đ')
            ->assertSee('data-gia="427500"', false)->assertSee('450.000 đ');
        $this->get('/gang-tay-12-oz?so_luong=2')->assertOk()
            ->assertSee('data-don-gia="427500"', false)->assertSee('427.500 đ')->assertSee('855.000 đ');
        $this->post(route('gio-hang.them', ['id' => $this->trang]), ['so_luong' => 2])
            ->assertRedirect('/gio-hang');
        foreach (['/gio-hang', '/dat-hang'] as $url) {
            $this->get($url)->assertOk()->assertSee('Giảm thành viên (5%)')
                ->assertSee('427.500 đ')->assertSee('900.000 đ')->assertSee('−45.000 đ')->assertSee('855.000 đ');
        }
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'gia' => 450000, 'tonkho' => 3]);
    }

    public function test_loc_gia_ajax_dung_don_gia_dang_hien_thi(): void
    {
        $url = '/?gia_tu=427500&gia_den=427500&con_hang=1';
        $this->get($url)->assertOk()->assertSee('Chưa tìm thấy mẫu găng phù hợp');
        $this->actingAs($this->taiKhoan())->get($url, ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Găng tay boxing 12 oz')->assertDontSee('Găng tay boxing 14 oz')
            ->assertSee('427.500 đ');
    }

    public function test_dang_nhap_sau_khi_them_gio_tinh_lai_gia_khi_sua_so_doi(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 1]])->get('/gio-hang')
            ->assertOk()->assertSee('450.000 đ');
        $this->actingAs($this->taiKhoan())->get('/gio-hang')->assertOk()->assertSee('427.500 đ');
        $this->patch(route('gio-hang.cap-nhat', ['id' => $this->trang]), ['so_luong' => 2])
            ->assertRedirect('/gio-hang');
        $this->get('/gio-hang')->assertOk()->assertSee('855.000 đ')->assertSee('−45.000 đ');
    }

    public function test_mua_nhieu_mau_luu_gia_da_giam_mot_lan_va_tru_dung_kho(): void
    {
        $khach = $this->taiKhoan();
        $this->actingAs($khach)->withSession(['gio_hang' => [$this->den => 1, $this->trang => 2]]);
        $baoGia = $this->baoGia();
        $this->post('/dat-hang', $this->nguoiNhan() + [
            'bao_gia' => $baoGia, 'don_gia' => 1, 'tong_tien' => 3, 'giam_thanh_vien' => 999999,
        ])->assertRedirect('/gio-hang')->assertSessionHasNoErrors()->assertSessionMissing('gio_hang');
        $this->assertDatabaseCount('don_hangs', 1);
        $this->assertDatabaseHas('don_hangs', [
            'user_id' => $khach->id, 'tong_tien' => 1349000, 'giam_thanh_vien' => 71000,
            'phan_tram_thanh_vien' => 5,
        ]);
        $this->assertDatabaseHas('chi_tiet_don_hangs', ['san_pham_id' => $this->trang, 'don_gia' => 427500, 'so_luong' => 2]);
        $this->assertDatabaseHas('chi_tiet_don_hangs', ['san_pham_id' => $this->den, 'don_gia' => 494000, 'so_luong' => 1]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 1]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->den, 'tonkho' => 2]);
    }

    public function test_quan_tri_mua_theo_gia_niem_yet(): void
    {
        $this->actingAs($this->taiKhoan(true))->withSession(['gio_hang' => [$this->trang => 1]]);
        $this->get('/dat-hang')->assertOk()->assertSee('Giá niêm yết')->assertDontSee('427.500 đ');
        $this->post('/dat-hang', $this->nguoiNhan())->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('don_hangs', ['tong_tien' => 450000, 'giam_thanh_vien' => 0]);
    }

    public function test_chi_admin_duoc_cai_dat_muc_giam(): void
    {
        $this->get(self::QUAN_LY)->assertRedirect('/dang-nhap');
        $this->patch(self::QUAN_LY, ['phan_tram' => 50])->assertRedirect('/dang-nhap');
        $this->actingAs($this->taiKhoan())->get(self::QUAN_LY)->assertForbidden();
        $this->patch(self::QUAN_LY, ['phan_tram' => 50])->assertForbidden();
        $this->assertSame(5, GiaThanhVien::mucGiam());
        $this->actingAs($this->taiKhoan(true))->get(self::QUAN_LY)
            ->assertOk()->assertSee('Mức giảm đang áp dụng')->assertSee('427.500 đ');
    }

    public function test_quan_tri_doi_muc_giam_va_tat_uu_dai(): void
    {
        $admin = $this->taiKhoan(true);
        $khach = $this->taiKhoan();
        $this->actingAs($admin)->patch(self::QUAN_LY, ['phan_tram' => 10])
            ->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $this->actingAs($khach)->get('/gang-tay-12-oz')
            ->assertOk()->assertSee('405.000 đ')->assertSee('Đã giảm 10%');
        $this->actingAs($admin)->patch(self::QUAN_LY, ['phan_tram' => 0])
            ->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $this->actingAs($khach)->get('/gang-tay-12-oz')
            ->assertOk()->assertSee('450.000 đ')->assertDontSee('Đã giảm');
        $this->assertDatabaseCount('gia_thanh_vien', 1);
    }

    public function test_tu_choi_muc_giam_khong_hop_le(): void
    {
        $this->actingAs($this->taiKhoan(true));
        foreach ([-1, 100, '2.5', 'abc', ''] as $sai) {
            $this->from(self::QUAN_LY)->patch(self::QUAN_LY, ['phan_tram' => $sai])
                ->assertRedirect(self::QUAN_LY)->assertSessionHasErrors('phan_tram');
        }
        $this->assertSame(5, GiaThanhVien::mucGiam());
    }

    public function test_gia_thay_doi_khi_dang_xac_nhan_phai_xem_lai_truoc_khi_dat(): void
    {
        $this->actingAs($this->taiKhoan())->withSession(['gio_hang' => [$this->trang => 1]]);
        $cu = $this->baoGia();
        DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 10]);
        $this->from('/dat-hang')->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $cu])
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('gio_hang')->assertSessionHas('gio_hang');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
        $moi = $this->baoGia();
        $this->assertNotSame($cu, $moi);
        $this->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $moi])->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('don_hangs', ['tong_tien' => 405000]);
    }

    public function test_don_cu_va_doanh_thu_khong_doi_khi_sua_gia_va_ty_le(): void
    {
        $this->actingAs($this->taiKhoan())->withSession(['gio_hang' => [$this->trang => 2]])
            ->post('/dat-hang', $this->nguoiNhan())->assertRedirect('/gio-hang');
        $id = DB::table('don_hangs')->value('id');
        DB::table('san_phams')->where('id', $this->trang)->update(['gia' => 990000]);
        DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 20]);
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('427.500 đ')
            ->assertSee('Giảm thành viên (5%)')->assertSee('855.000 đ')->assertDontSee('990.000 đ');
        $this->actingAs($this->taiKhoan(true))->get('/admin/don-hang/'.$id)
            ->assertOk()->assertSee('427.500 đ')->assertSee('855.000 đ')->assertSee('Giảm thành viên (5%)');
        DB::table('don_hangs')->where('id', $id)->update(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()]);
        $this->get('/admin/thong-ke')->assertOk()->assertSee('855.000 đ')->assertDontSee('900.000 đ');
    }

    public function test_thieu_hang_khong_tao_don_hoac_tru_kho_mau_khac(): void
    {
        $this->actingAs($this->taiKhoan())->withSession(['gio_hang' => [$this->trang => 1, $this->den => 4]])
            ->from('/dat-hang')->post('/dat-hang', $this->nguoiNhan())
            ->assertSessionHasErrors('gio_hang')->assertSessionHas('gio_hang');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_lam_tron_theo_tung_doi_roi_moi_nhan_so_luong(): void
    {
        $this->assertSame(427510, GiaThanhVien::giaSauGiam(450010, 5));
        $this->assertSame(1, GiaThanhVien::giaSauGiam(1, 99));
        DB::table('san_phams')->where('id', $this->trang)->update(['gia' => 450010]);
        $this->actingAs($this->taiKhoan())->withSession(['gio_hang' => [$this->trang => 2]])
            ->post('/dat-hang', $this->nguoiNhan())->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('chi_tiet_don_hangs', ['don_gia' => 427510]);
        $this->assertDatabaseHas('don_hangs', ['tong_tien' => 855020, 'giam_thanh_vien' => 45000]);
    }
}
