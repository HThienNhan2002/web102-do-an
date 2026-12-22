<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ThanhToanTest extends TestCase
{
    private int $trang;
    private int $den;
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
            'thanh_toan.phi_giao_hang' => 30000,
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
        $user->password = Hash::make('MatKhauThu18!');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function nguoiNhan(): array
    {
        return ['ho_ten' => 'Người nhận thử', 'dien_thoai' => '0900000018', 'dia_chi' => 'Địa chỉ kiểm thử'];
    }

    private function baoGia(): string
    {
        $trang = $this->get('/dat-hang')->assertOk();
        $duLieu = $trang->viewData('tinhTien');
        $trang->assertSee('name="bao_gia" value="'.$duLieu['baoGia'].'"', false);

        return $duLieu['baoGia'];
    }

    private function duLieu(string $phuongThuc = 'cod', string $ketQua = 'thanh_cong'): array
    {
        return $this->nguoiNhan() + [
            'bao_gia' => $this->baoGia(),
            'phuong_thuc' => $phuongThuc,
            'ket_qua_mo_phong' => $ketQua,
        ];
    }

    private function datMotDoi(string $phuongThuc = 'cod'): int
    {
        $this->withSession(['gio_hang' => [$this->trang => 1]]);
        $this->post('/dat-hang', $this->duLieu($phuongThuc))
            ->assertRedirect('/gio-hang')->assertSessionHasNoErrors()->assertSessionMissing('gio_hang');

        return (int) DB::table('don_hangs')->value('id');
    }

    private function chuyen(int $id, string $cu, string $moi): void
    {
        $this->patch('/admin/don-hang/'.$id, ['trang_thai_cu' => $cu, 'trang_thai' => $moi])
            ->assertRedirect('/admin/don-hang/'.$id)->assertSessionHasNoErrors();
    }

    public function test_gio_trong_khong_thu_phi(): void
    {
        $gio = $this->get('/gio-hang')->assertOk()->assertSee('Giỏ hàng trống')->assertDontSee('Phí giao hàng');
        $this->assertSame(0, $gio->viewData('tinhTien')['phiGiaoHang']);
        $this->assertSame(0, $gio->viewData('tinhTien')['canTra']);
        $this->get('/dat-hang')->assertRedirect('/gio-hang');
    }

    public function test_nhieu_mau_va_nhieu_doi_chi_cong_mot_lan_phi(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 2, $this->den => 1]]);
        foreach (['/gio-hang', '/dat-hang'] as $url) {
            $trang = $this->get($url)->assertOk()->assertSee('1.420.000 đ')->assertSee('Phí giao hàng')
                ->assertSee('30.000 đ')->assertSee('Tổng thanh toán')->assertSee('1.450.000 đ');
            $this->assertSame(30000, $trang->viewData('tinhTien')['phiGiaoHang']);
            $this->assertSame(1450000, $trang->viewData('tinhTien')['canTra']);
        }
        $this->get('/dat-hang')->assertSee('name="phuong_thuc"', false)
            ->assertSee('value="cod"', false)->assertSee('value="mo_phong"', false)
            ->assertDontSee('name="phi_giao_hang"', false)->assertDontSee('name="can_tra"', false);
    }

    public function test_khach_vang_lai_dat_cod_thay_bien_nhan_mot_lan(): void
    {
        $id = $this->datMotDoi();
        $this->assertDatabaseHas('don_hangs', [
            'id' => $id, 'user_id' => null, 'tong_tien' => 450000,
            'phi_giao_hang' => 30000, 'phuong_thuc_thanh_toan' => 'cod',
        ]);
        $this->get('/gio-hang')->assertOk()->assertSee('Đặt hàng thành công')
            ->assertSee('Đơn hàng #'.$id)->assertSee('Chờ thu tiền')->assertSee('480.000 đ')
            ->assertSee('/lich-su-don-hang/'.$id)->assertDontSee('Giỏ hàng trống');
        $this->get('/gio-hang')->assertOk()->assertSee('Giỏ hàng trống')->assertDontSee('Xem chi tiết đơn hàng');
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertSee('Chờ thu tiền')->assertSee('480.000 đ');
    }

    public function test_giam_thanh_vien_roi_tru_ma_roi_cong_phi(): void
    {
        DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 10]);
        $khach = $this->taiKhoan();
        $this->actingAs($khach)->withSession(['gio_hang' => [$this->trang => 2]])
            ->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('ma_giam_gia', 'BOX50');
        foreach (['/gio-hang', '/dat-hang'] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder([
                '900.000 đ', '−90.000 đ', '810.000 đ', '−50.000 đ', '760.000 đ', '30.000 đ', '790.000 đ',
            ]);
        }
        $this->post('/dat-hang', $this->duLieu('mo_phong'))->assertRedirect('/gio-hang')
            ->assertSessionMissing('gio_hang')->assertSessionMissing('ma_giam_gia');
        $this->assertDatabaseHas('don_hangs', [
            'user_id' => $khach->id, 'giam_thanh_vien' => 90000, 'giam_theo_ma' => 50000,
            'tong_tien' => 760000, 'phi_giao_hang' => 30000, 'phuong_thuc_thanh_toan' => 'mo_phong',
        ]);
        $id = DB::table('don_hangs')->value('id');
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('Đã thanh toán (mô phỏng)')
            ->assertSee('Mã BOX50')->assertSee('760.000 đ')->assertSee('790.000 đ');
    }

    public function test_phi_giao_hang_khong_giup_dat_nguong_dung_ma(): void
    {
        // Một đôi giá 520.000 đ giảm 5% chỉ còn 494.000 đ tiền hàng, dù cộng phí thành 524.000 đ.
        $this->actingAs($this->taiKhoan())->withSession(['gio_hang' => [$this->den => 1]])
            ->post(self::AP_DUNG, ['ma_nhap' => 'BOX50'])->assertSessionHas('loi_ma')
            ->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('Còn thiếu 6.000 đ')
            ->assertSee('494.000 đ')->assertSee('524.000 đ');
    }

    public function test_ap_dung_va_bo_ma_giu_cach_thanh_toan_va_nguoi_nhan(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 2]]);
        $duLieu = $this->nguoiNhan() + [
            'trang_ma' => 'dat-hang', 'ma_nhap' => 'BOX50',
            'phuong_thuc' => 'mo_phong', 'ket_qua_mo_phong' => 'tu_choi',
        ];
        foreach ([self::AP_DUNG => '880.000 đ', self::BO => '930.000 đ'] as $url => $tong) {
            $this->post($url, $duLieu)->assertRedirect('/dat-hang#ma-giam-gia')
                ->assertSessionHas('_old_input.phuong_thuc', 'mo_phong')
                ->assertSessionHas('_old_input.ket_qua_mo_phong', 'tu_choi');
            $this->get('/dat-hang')->assertOk()->assertSee('Người nhận thử')
                ->assertSee('Địa chỉ kiểm thử')->assertSee($tong)
                ->assertSee('value="mo_phong" checked', false)->assertSee('value="tu_choi" selected', false);
        }
        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_tu_choi_giu_gio_ma_va_kho_thu_lai_chi_tao_mot_don(): void
    {
        $gio = [$this->trang => 2];
        $this->withSession(['gio_hang' => $gio])->post(self::AP_DUNG, ['ma_nhap' => 'BOX50']);
        $duLieu = $this->duLieu('mo_phong', 'tu_choi');
        $this->from('/dat-hang')->post('/dat-hang', $duLieu)
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('thanh_toan')
            ->assertSessionHas('gio_hang', $gio)->assertSessionHas('ma_giam_gia', 'BOX50')
            ->assertSessionHas('_old_input.ho_ten', 'Người nhận thử')->assertSessionMissing('don_vua_dat');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);

        $this->get('/dat-hang')->assertOk()->assertSee('Người nhận thử')->assertSee('880.000 đ');
        $duLieu['ket_qua_mo_phong'] = 'thanh_cong';
        $this->post('/dat-hang', $duLieu)->assertRedirect('/gio-hang')
            ->assertSessionMissing('gio_hang')->assertSessionMissing('ma_giam_gia');
        $this->get('/gio-hang')->assertOk()->assertSee('Đã thanh toán (mô phỏng)')->assertSee('880.000 đ');
        $this->post('/dat-hang', $duLieu)->assertRedirect('/gio-hang');
        $this->assertDatabaseCount('don_hangs', 1);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 1);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 1]);
    }

    public function test_chan_phuong_thuc_va_ket_qua_khong_hop_le(): void
    {
        $this->withSession(['gio_hang' => [$this->den => 1]]);
        $coBan = $this->nguoiNhan() + ['bao_gia' => $this->baoGia()];
        foreach (['', 'da_tra', ['cod']] as $giaTri) {
            $this->from('/dat-hang')->post('/dat-hang', $coBan + ['phuong_thuc' => $giaTri])
                ->assertSessionHasErrors('phuong_thuc');
        }
        $this->post('/dat-hang', $coBan + ['phuong_thuc' => 'mo_phong'])
            ->assertSessionHasErrors('ket_qua_mo_phong');
        foreach (['', 'bat_ky', ['thanh_cong']] as $giaTri) {
            $this->post('/dat-hang', $coBan + ['phuong_thuc' => 'mo_phong', 'ket_qua_mo_phong' => $giaTri])
                ->assertSessionHasErrors('ket_qua_mo_phong');
        }
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->den, 'tonkho' => 3]);
    }

    public function test_phi_thay_doi_hoac_thieu_bao_gia_phai_xac_nhan_lai(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 1]]);
        $cu = $this->duLieu();
        config(['thanh_toan.phi_giao_hang' => 40000]);
        $this->from('/dat-hang')->post('/dat-hang', $cu)
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('gio_hang')->assertSessionHas('gio_hang');
        $this->post('/dat-hang', $this->nguoiNhan() + ['phuong_thuc' => 'cod'])
            ->assertSessionHasErrors('gio_hang');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
        $moi = $this->duLieu();
        $this->assertNotSame($cu['bao_gia'], $moi['bao_gia']);
        $this->post('/dat-hang', $moi)->assertRedirect('/gio-hang');
        $this->assertDatabaseHas('don_hangs', ['tong_tien' => 450000, 'phi_giao_hang' => 40000]);
        $this->get('/gio-hang')->assertOk()->assertSee('490.000 đ');
    }

    public function test_cod_bo_qua_tien_va_trang_thai_gui_tu_trinh_duyet(): void
    {
        $this->withSession(['gio_hang' => [$this->den => 1]]);
        $this->post('/dat-hang', $this->duLieu('cod', 'tu_choi') + [
            'tong_tien' => 1, 'phi_giao_hang' => 0, 'can_tra' => 1, 'trang_thai' => 'hoan_thanh',
            'phuong_thuc_thanh_toan' => 'mo_phong', 'trang_thai_thanh_toan' => 'da_thu',
        ])->assertRedirect('/gio-hang')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('don_hangs', [
            'tong_tien' => 520000, 'phi_giao_hang' => 30000,
            'phuong_thuc_thanh_toan' => 'cod', 'trang_thai' => 'cho_xac_nhan',
        ]);
        $this->get('/gio-hang')->assertOk()->assertSee('Chờ thu tiền')->assertSee('550.000 đ');
    }

    public function test_lich_su_va_quan_tri_dung_phi_luc_dat_ke_ca_khi_mien_phi_ve_sau(): void
    {
        $id = $this->datMotDoi();
        config(['thanh_toan.phi_giao_hang' => 0]);
        $this->get('/lich-su-don-hang')->assertOk()->assertSee('450.000 đ')->assertSee('480.000 đ');
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('30.000 đ')->assertSee('480.000 đ');
        $moi = $this->withSession(['gio_hang' => [$this->trang => 1]])->get('/dat-hang')->assertOk();
        $this->assertSame(0, $moi->viewData('tinhTien')['phiGiaoHang']);
        $this->assertSame(450000, $moi->viewData('tinhTien')['canTra']);
        $this->actingAs($this->taiKhoan(true))->get('/admin/don-hang')->assertOk()->assertSee('480.000 đ');
        $this->get('/admin/don-hang/'.$id)->assertOk()->assertSee('30.000 đ')->assertSee('480.000 đ')
            ->assertSee('Chờ thu tiền');
    }

    public function test_don_cu_khong_bi_cong_phi_hay_gan_phuong_thuc(): void
    {
        $id = DB::table('don_hangs')->insertGetId($this->nguoiNhan() + [
            'user_id' => null, 'trang_thai' => 'cho_xac_nhan', 'tong_tien' => 450000,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertDatabaseHas('don_hangs', [
            'id' => $id, 'phi_giao_hang' => 0, 'phuong_thuc_thanh_toan' => null,
        ]);
        $this->withSession(['don_hang_ids' => [$id]])->get('/lich-su-don-hang/'.$id)
            ->assertOk()->assertSee('Đơn cũ chưa ghi nhận phương thức thanh toán.')
            ->assertSee('450.000 đ')->assertDontSee('480.000 đ')->assertDontSee('Chờ thu tiền');
        $this->actingAs($this->taiKhoan(true))->get('/admin/don-hang/'.$id)
            ->assertOk()->assertSee('450.000 đ')->assertDontSee('480.000 đ');
    }

    public function test_cod_hoan_thanh_moi_thu_tien_doanh_thu_khong_cong_phi(): void
    {
        $id = $this->datMotDoi();
        $this->actingAs($this->taiKhoan(true));
        $this->chuyen($id, 'cho_xac_nhan', 'da_xac_nhan');
        $this->chuyen($id, 'da_xac_nhan', 'dang_giao');
        $this->get('/admin/don-hang/'.$id)->assertOk()->assertSee('Chờ thu tiền');
        $truoc = $this->get('/admin/thong-ke')->assertOk();
        $this->assertSame(0, $truoc->viewData('tongHop')['tat_ca']['doanh_thu']);
        $this->chuyen($id, 'dang_giao', 'hoan_thanh');
        $this->get('/admin/don-hang/'.$id)->assertOk()->assertSee('Đã thu tiền')->assertSee('480.000 đ');
        $sau = $this->get('/admin/thong-ke')->assertOk()->assertSee('chưa gồm phí giao hàng');
        $this->assertSame(450000, $sau->viewData('tongHop')['tat_ca']['doanh_thu']);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 2]);
    }

    public function test_huy_cod_khong_thu_tien_va_hoan_kho(): void
    {
        $id = $this->datMotDoi();
        $this->actingAs($this->taiKhoan(true));
        $this->chuyen($id, 'cho_xac_nhan', 'da_huy');
        $this->get('/admin/don-hang/'.$id)->assertOk()->assertSee('Đã hủy, không thu tiền')
            ->assertDontSee('Đã hoàn tiền (mô phỏng)');
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_huy_don_truc_tuyen_mo_phong_hoan_tien_va_khong_ghi_doanh_thu(): void
    {
        $khach = $this->taiKhoan();
        $this->actingAs($khach);
        $id = $this->datMotDoi('mo_phong');
        $this->actingAs($this->taiKhoan(true))->get('/admin/don-hang/'.$id)
            ->assertOk()->assertSee('Đã thanh toán (mô phỏng)');
        $this->chuyen($id, 'cho_xac_nhan', 'da_huy');
        $this->get('/admin/don-hang/'.$id)->assertOk()->assertSee('Đã hoàn tiền (mô phỏng)');
        $baoCao = $this->get('/admin/thong-ke')->assertOk();
        $this->assertSame(0, $baoCao->viewData('tongHop')['tat_ca']['doanh_thu']);
        $this->actingAs($khach)->get('/lich-su-don-hang/'.$id)->assertOk()
            ->assertSee('Đã hoàn tiền (mô phỏng)')->assertSee('457.500 đ');
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_bien_nhan_chi_thuoc_phien_hoac_tai_khoan_dat_don(): void
    {
        $id = $this->datMotDoi('mo_phong');
        $this->actingAs($this->taiKhoan())->withSession(['don_vua_dat' => $id])
            ->get('/gio-hang')->assertOk()->assertSee('Giỏ hàng trống')->assertDontSee('480.000 đ')
            ->assertDontSee('Đặt hàng thành công')->assertDontSee('Xem chi tiết đơn hàng');
        $this->get('/lich-su-don-hang/'.$id)->assertNotFound();
    }

    public function test_mo_phong_thanh_cong_van_phai_kiem_tra_du_hang(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 1, $this->den => 2]]);
        $duLieu = $this->duLieu('mo_phong');
        DB::table('san_phams')->where('id', $this->den)->update(['tonkho' => 1]);
        $this->from('/dat-hang')->post('/dat-hang', $duLieu)
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('gio_hang')->assertSessionHas('gio_hang');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->den, 'tonkho' => 1]);
    }
}
