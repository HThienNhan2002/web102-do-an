<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DanhMucSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DanhMucTest extends TestCase
{
    private int $trang;
    private int $den;
    private int $do;
    private int $nho;
    private int $lon;
    private const QUAN_LY = '/admin/danh-muc';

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
            'thanh_toan.phi_giao_hang' => 30000,
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertExitCode(0);

        $this->trang = $this->taoMau(12, 'Trắng', 450000);
        $this->den = $this->taoMau(14, 'Đen', 520000);
        $this->do = $this->taoMau(16, 'Đỏ', 600000);
        $this->seed(DanhMucSeeder::class);
        $this->nho = (int) DB::table('danh_mucs')->where('ten', 'Găng 10–12 oz')->value('id');
        $this->lon = (int) DB::table('danh_mucs')->where('ten', 'Găng 14–16 oz')->value('id');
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
        $user->password = Hash::make('MatKhauThu19!');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function nguoiNhan(): array
    {
        return ['ho_ten' => 'Người nhận thử', 'dien_thoai' => '0900000019', 'dia_chi' => 'Địa chỉ kiểm thử'];
    }

    private function baoGia(): string
    {
        $trang = $this->get('/dat-hang')->assertOk();
        $duLieu = $trang->viewData('tinhTien');
        $trang->assertSee('name="bao_gia" value="'.$duLieu['baoGia'].'"', false);

        return $duLieu['baoGia'];
    }

    private function duLieu(?int $danhMuc, bool $ban = true, string $moTa = ''): array
    {
        return ['danh_muc_id' => $danhMuc, 'dang_ban' => (int) $ban, 'mo_ta' => $moTa];
    }

    private function luuMau(int $id, array $duLieu): void
    {
        $this->patch(self::QUAN_LY.'/san-pham/'.$id, $duLieu)
            ->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
    }

    private function tamAn(int $id): void
    {
        DB::table('trung_bay_san_phams')->where('san_pham_id', $id)->update(['dang_ban' => false]);
    }

    public function test_du_lieu_mau_dung_nhom_va_chay_lai_khong_ghi_de(): void
    {
        $this->assertGreaterThan(0, $this->nho);
        $this->assertGreaterThan(0, $this->lon);
        $this->assertDatabaseHas('trung_bay_san_phams', ['san_pham_id' => $this->trang, 'danh_muc_id' => $this->nho]);
        $this->assertDatabaseHas('trung_bay_san_phams', ['san_pham_id' => $this->den, 'danh_muc_id' => $this->lon]);
        $this->actingAs($this->taiKhoan(true));
        $this->luuMau($this->trang, $this->duLieu(null, false, 'Giữ mô tả đã nhập.'));
        $this->seed(DanhMucSeeder::class);
        $this->assertDatabaseCount('danh_mucs', 2);
        $this->assertDatabaseCount('trung_bay_san_phams', 3);
        $this->assertDatabaseHas('trung_bay_san_phams', [
            'san_pham_id' => $this->trang, 'danh_muc_id' => null, 'dang_ban' => 0, 'mo_ta' => 'Giữ mô tả đã nhập.',
        ]);
    }

    public function test_khach_loc_theo_danh_muc_va_quay_lai_tu_chi_tiet(): void
    {
        $this->get('/')->assertOk()->assertSee('name="danh_muc"', false)
            ->assertSee('Găng 10–12 oz')->assertSee('Găng 14–16 oz')->assertSee('3 mẫu găng');
        $this->get('/?danh_muc='.$this->nho)->assertOk()->assertSee('1 mẫu găng')
            ->assertSee('Găng tay boxing 12 oz')->assertDontSee('Găng tay boxing 14 oz')
            ->assertDontSee('Găng tay boxing 16 oz')->assertSee('450.000 đ');
        $this->get('/gang-tay-12-oz')->assertOk()->assertSee('Găng 10–12 oz')
            ->assertSee('?danh_muc='.$this->nho.'#san-pham')->assertSee('Mô tả sản phẩm');
    }

    public function test_ajax_ket_hop_danh_muc_tu_khoa_gia_thanh_vien_va_ton_kho(): void
    {
        DB::table('san_phams')->where('id', $this->do)->update(['tonkho' => 0]);
        $this->actingAs($this->taiKhoan());
        $headers = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'];
        $url = '/?danh_muc='.$this->lon.'&tu_khoa=boxing&gia_tu=494000&gia_den=570000&con_hang=1';
        $this->get($url, $headers)->assertOk()->assertSee('id="ket-qua"', false)
            ->assertSee('Găng tay boxing 14 oz')->assertSee('494.000 đ')->assertSee('1 mẫu găng')
            ->assertDontSee('Găng tay boxing 12 oz')->assertDontSee('Găng tay boxing 16 oz');
        $this->get('/?danh_muc='.$this->nho.'&tu_khoa=16', $headers)
            ->assertOk()->assertSee('Chưa tìm thấy mẫu găng phù hợp')->assertSee('Xóa bộ lọc');
        $this->get('/?danh_muc='.$this->lon.'&gia_den=493999', $headers)
            ->assertOk()->assertSee('0 mẫu găng')->assertDontSee('Găng tay boxing 14 oz');
    }

    public function test_mau_het_hang_van_xem_duoc_va_goi_y_dung_trang_thai(): void
    {
        DB::table('san_phams')->where('id', $this->trang)->update(['tonkho' => 0]);
        $this->get('/?danh_muc='.$this->nho)->assertOk()->assertSee('Găng tay boxing 12 oz')->assertSee('Hết hàng');
        $this->get('/?danh_muc='.$this->nho.'&con_hang=1')->assertOk()->assertSee('0 mẫu găng');
        $this->get('/gang-tay-12-oz')->assertOk()->assertSee('Hết hàng')->assertDontSee('data-them-gio', false);
    }

    public function test_danh_muc_sai_khong_tra_nham_toan_bo_san_pham(): void
    {
        foreach (['0', '-1', 'abc', '99999', '1.5'] as $giaTri) {
            $this->get('/?danh_muc='.$giaTri)->assertOk()->assertSee('data-loi-loc', false)
                ->assertDontSee('data-san-pham', false);
        }
        $this->get('/?danh_muc%5B%5D=1')->assertOk()->assertSee('data-loi-loc', false)
            ->assertDontSee('data-san-pham', false);
    }

    public function test_mau_chua_phan_loai_van_xem_va_them_vao_gio_duoc(): void
    {
        $xanh = $this->taoMau(10, 'Xanh', 400000);
        $this->get('/')->assertOk()->assertSee('4 mẫu găng')->assertSee('Găng tay boxing 10 oz');
        $this->get('/?danh_muc='.$this->nho)->assertOk()->assertDontSee('Găng tay boxing 10 oz');
        $this->get('/gang-tay-10-oz')->assertOk()->assertSee('400.000 đ')->assertSee('Mô tả sản phẩm');
        $this->post('/gio-hang/'.$xanh, ['so_luong' => 1])->assertRedirect('/gio-hang');
        $this->get('/gio-hang')->assertOk()->assertSee('430.000 đ')->assertSee('Tiến hành đặt hàng');
        $this->actingAs($this->taiKhoan(true));
        $this->get(self::QUAN_LY)->assertOk()->assertSee('Chưa phân loại');
        $this->luuMau($xanh, $this->duLieu($this->nho));
        $this->get('/?danh_muc='.$this->nho)->assertOk()->assertSee('Găng tay boxing 10 oz');
    }

    public function test_chi_quan_tri_vien_duoc_xem_va_quan_ly_danh_muc(): void
    {
        $url = self::QUAN_LY;
        $mau = $url.'/san-pham/'.$this->trang;
        $this->get($url)->assertRedirect('/dang-nhap');
        $this->post($url, ['ten' => 'Nhóm mới'])->assertRedirect('/dang-nhap');
        $this->patch($mau, $this->duLieu(null, false))->assertRedirect('/dang-nhap');
        $this->actingAs($this->taiKhoan());
        $this->get($url)->assertForbidden();
        $this->post($url, ['ten' => 'Nhóm mới'])->assertForbidden();
        $this->patch($url.'/'.$this->nho, ['ten' => 'Đã sửa'])->assertForbidden();
        $this->delete($url.'/'.$this->nho)->assertForbidden();
        $this->patch($mau, $this->duLieu(null, false))->assertForbidden();
        $this->assertDatabaseCount('danh_mucs', 2);
        $this->assertDatabaseHas('trung_bay_san_phams', ['san_pham_id' => $this->trang, 'dang_ban' => 1]);
        $this->actingAs($this->taiKhoan(true))->get('/admin')->assertOk()->assertSee('Danh mục và hiển thị sản phẩm');
        $this->get($url)->assertOk()->assertSee('Găng tay boxing 12 oz')->assertSee('Găng 10–12 oz')
            ->assertSee('name="dang_ban"', false)->assertSee('name="mo_ta"', false);
    }

    public function test_quan_tri_tao_doi_ten_va_xoa_danh_muc_trong(): void
    {
        $this->actingAs($this->taiKhoan(true));
        $this->post(self::QUAN_LY, ['ten' => '  Găng   thử  '])->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $id = DB::table('danh_mucs')->where('ten', 'Găng thử')->value('id');
        $this->assertNotNull($id);
        $this->get('/')->assertOk()->assertDontSee('Găng thử');
        $this->patch(self::QUAN_LY.'/'.$id, ['ten' => 'Nhóm mới'])->assertRedirect(self::QUAN_LY);
        $this->assertDatabaseHas('danh_mucs', ['id' => $id, 'ten' => 'Nhóm mới']);
        $this->delete(self::QUAN_LY.'/'.$id)->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('danh_mucs', ['id' => $id]);
        $this->delete(self::QUAN_LY.'/99999')->assertNotFound();
        $this->patch(self::QUAN_LY.'/99999', ['ten' => 'Cũ'])->assertNotFound();
    }

    public function test_chan_ten_trung_sai_dinh_dang_va_ten_danh_rieng(): void
    {
        $this->actingAs($this->taiKhoan(true));
        foreach (['', '   ', 'A', '!!!', 'TẤT CẢ', 'Chưa phân loại', ['Lỗi'], str_repeat('A', 61), 'GĂNG   10–12 OZ'] as $ten) {
            $this->from(self::QUAN_LY)->post(self::QUAN_LY, ['ten' => $ten])
                ->assertRedirect(self::QUAN_LY)->assertSessionHasErrors('ten');
        }
        $this->patch(self::QUAN_LY.'/'.$this->lon, ['ten' => 'Găng 10–12 oz'])->assertSessionHasErrors('ten');
        $this->assertDatabaseCount('danh_mucs', 2);
        $this->assertDatabaseHas('danh_mucs', ['id' => $this->lon, 'ten' => 'Găng 14–16 oz']);
    }

    public function test_gan_mau_va_sua_mo_ta_khong_lam_doi_gia_anh_hay_kho(): void
    {
        $this->actingAs($this->taiKhoan(true));
        $noiDung = 'Găng trắng <b>12 oz</b> & phụ kiện.';
        $this->luuMau($this->trang, $this->duLieu($this->lon, true, $noiDung) + [
            'san_pham_id' => $this->den, 'tonkho' => 999, 'gia' => 1, 'hinh_anh' => 'anh-khac.png',
        ]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'gia' => 450000, 'tonkho' => 3, 'hinh_anh' => null]);
        $this->assertDatabaseHas('trung_bay_san_phams', [
            'san_pham_id' => $this->trang, 'danh_muc_id' => $this->lon, 'mo_ta' => $noiDung,
        ]);
        $this->get('/gang-tay-12-oz')->assertOk()->assertSee('Găng 14–16 oz')->assertSee($noiDung)
            ->assertDontSee('<b>12 oz</b>', false)->assertSee('450.000 đ');
        $this->get('/?danh_muc='.$this->lon)->assertOk()->assertSee('3 mẫu găng')->assertSee('Găng tay boxing 12 oz');
        $this->luuMau($this->trang, $this->duLieu(null));
        $this->get('/gang-tay-12-oz')->assertOk()->assertDontSee($noiDung)->assertSee('Mỗi đôi gồm hai găng tay');
    }

    public function test_khong_duoc_xoa_danh_muc_con_mau_ke_ca_tam_an(): void
    {
        $this->actingAs($this->taiKhoan(true));
        $url = self::QUAN_LY.'/'.$this->nho;
        $this->from(self::QUAN_LY)->delete($url)->assertSessionHasErrors('danh_muc_id');
        $this->tamAn($this->trang);
        $this->delete($url)->assertSessionHasErrors('danh_muc_id');
        $this->assertDatabaseHas('danh_mucs', ['id' => $this->nho]);
        $this->get(self::QUAN_LY)->assertOk()->assertSee('Tạm ẩn');
        $this->luuMau($this->trang, $this->duLieu(null, false));
        $this->delete($url)->assertRedirect(self::QUAN_LY)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('danh_mucs', ['id' => $this->nho]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_du_lieu_trung_bay_sai_khong_cap_nhat_mot_phan(): void
    {
        $this->actingAs($this->taiKhoan(true));
        $url = self::QUAN_LY.'/san-pham/';
        $hopLe = $this->duLieu($this->lon, false, 'Mô tả mới.');
        foreach ([
            ['danh_muc_id', 99999], ['danh_muc_id', -1], ['danh_muc_id', [1]],
            ['dang_ban', 2], ['dang_ban', 'sai'], ['mo_ta', str_repeat('x', 1001)], ['mo_ta', ['sai']],
        ] as [$truong, $giaTri]) {
            $this->from(self::QUAN_LY)->patch($url.$this->trang, array_replace($hopLe, [$truong => $giaTri]))
                ->assertRedirect(self::QUAN_LY)->assertSessionHasErrors($truong);
        }
        $this->patch($url.'99999', $hopLe)->assertNotFound();
        $this->assertDatabaseHas('trung_bay_san_phams', [
            'san_pham_id' => $this->trang, 'danh_muc_id' => $this->nho, 'dang_ban' => 1, 'mo_ta' => null,
        ]);
    }

    public function test_an_mau_chan_lien_ket_cu_va_them_truc_tiep_bat_lai_mua_duoc(): void
    {
        $this->tamAn($this->trang);
        $this->get('/')->assertOk()->assertDontSee('Găng tay boxing 12 oz')->assertDontSee('Găng 10–12 oz');
        $this->get('/gang-tay-12-oz')->assertNotFound();
        $this->post('/gio-hang/'.$this->trang, ['so_luong' => 1])->assertNotFound()->assertSessionMissing('gio_hang');
        $this->actingAs($this->taiKhoan(true));
        $this->luuMau($this->trang, $this->duLieu($this->nho));
        $this->get('/gang-tay-12-oz')->assertOk()->assertSee('Thêm vào giỏ');
        $this->post('/gio-hang/'.$this->trang, ['so_luong' => 1])->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_gio_cu_co_mau_bi_an_chan_sua_so_doi_ap_ma_va_dat_nhung_cho_xoa(): void
    {
        $gio = [$this->trang => 1, $this->den => 1];
        $this->withSession(['gio_hang' => $gio]);
        $this->tamAn($this->trang);
        $this->get('/gio-hang')->assertOk()->assertSee('Mẫu này tạm ngừng bán')
            ->assertDontSee('/gang-tay-12-oz')->assertDontSee('Tiến hành đặt hàng')
            ->assertSee('Xóa Găng tay boxing 12 oz');
        $this->get('/dat-hang')->assertOk()->assertSee('Mẫu này tạm ngừng bán')
            ->assertDontSee('class="nut nut-do dh-gui"', false);
        $this->patch('/gio-hang/'.$this->trang, ['so_luong' => 2])->assertNotFound()
            ->assertSessionHas('gio_hang', $gio);
        $this->post('/ma-giam-gia/ap-dung', ['ma_nhap' => 'BOX50'])->assertSessionHas('loi_ma')
            ->assertSessionMissing('ma_giam_gia');
        $this->delete('/gio-hang/'.$this->trang)->assertRedirect('/gio-hang');
        $this->get('/gio-hang')->assertOk()->assertSee('Tiến hành đặt hàng')->assertSee('550.000 đ');
        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_an_mau_sau_khi_mo_xac_nhan_khong_tao_don_hay_tru_kho(): void
    {
        $gio = [$this->trang => 2, $this->den => 1];
        $this->withSession(['gio_hang' => $gio])->post('/ma-giam-gia/ap-dung', ['ma_nhap' => 'BOX50'])
            ->assertSessionHas('ma_giam_gia', 'BOX50');
        $baoGia = $this->baoGia();
        $this->tamAn($this->den);

        foreach (['cod', 'mo_phong'] as $phuongThuc) {
            $this->from('/dat-hang')->post('/dat-hang', $this->nguoiNhan() + [
                'bao_gia' => $baoGia, 'phuong_thuc' => $phuongThuc, 'ket_qua_mo_phong' => 'thanh_cong',
            ])->assertRedirect('/dat-hang')->assertSessionHasErrors('gio_hang')
                ->assertSessionHas('gio_hang', $gio)->assertSessionHas('ma_giam_gia', 'BOX50');
        }
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->den, 'tonkho' => 3]);
    }

    public function test_an_san_pham_khong_mat_don_cu_va_khong_can_hoan_kho_thu_cong(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 1]]);
        $this->post('/dat-hang', $this->nguoiNhan() + ['bao_gia' => $this->baoGia(), 'phuong_thuc' => 'cod'])
            ->assertRedirect('/gio-hang')->assertSessionHasNoErrors();
        $id = DB::table('don_hangs')->value('id');
        $this->tamAn($this->trang);
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('Găng tay boxing 12 oz')
            ->assertSee('450.000 đ')->assertSee('480.000 đ');
        $this->actingAs($this->taiKhoan(true))->get('/admin/don-hang/'.$id)->assertOk()->assertSee('480.000 đ');
        $this->patch('/admin/don-hang/'.$id, ['trang_thai_cu' => 'cho_xac_nhan', 'trang_thai' => 'da_huy'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('don_hangs', ['id' => $id, 'trang_thai' => 'da_huy', 'tong_tien' => 450000]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
        $this->assertDatabaseHas('trung_bay_san_phams', ['san_pham_id' => $this->trang, 'dang_ban' => 0]);
    }
}
