<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DonHangKhachTest extends TestCase
{
    private int $trang;
    private int $do;

    protected function setUp(): void
    {
        parent::setUp();

        // Mỗi bài chỉ chạy trên SQLite trong bộ nhớ.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertExitCode(0);

        $this->trang = $this->taoMau(12, 'Trắng', 450000, 3);
        $this->do = $this->taoMau(16, 'Đỏ', 600000, 2);
    }

    private function taoMau(int $oz, string $mau, int $gia, int $ton): int
    {
        return DB::table('san_phams')->insertGetId([
            'ten' => "Găng tay boxing {$oz} oz",
            'oz' => $oz, 'mau' => $mau, 'gia' => $gia, 'tonkho' => $ton,
            'hinh_anh' => $oz === 12 ? 'san-pham/trang.webp' : null,
        ]);
    }

    private function nguoiNhan(): array
    {
        return [
            'ho_ten' => 'Người nhận thử',
            'dien_thoai' => '0900000000',
            'dia_chi' => 'Địa chỉ kiểm thử',
        ];
    }

    private function taoTaiKhoan(string $ten): User
    {
        $user = new User();
        $user->name = 'Khách '.$ten;
        $user->email = $ten.'@example.test';
        $user->password = Hash::make('mat-khau-kiem-thu');
        $user->is_admin = false;
        $user->saveOrFail();

        return $user;
    }

    private function taoDon(string $ten, ?int $chuDon, string $trangThai): int
    {
        $id = DB::table('don_hangs')->insertGetId([
            'ho_ten' => $ten, 'dien_thoai' => '0900000000', 'dia_chi' => 'Địa chỉ thử',
            'user_id' => $chuDon, 'trang_thai' => $trangThai, 'tong_tien' => 450000,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $id, 'san_pham_id' => $this->trang,
            'so_luong' => 1, 'don_gia' => 450000,
        ]);

        return $id;
    }

    public function test_gio_trong_quay_lai_gio_va_lich_su_trong(): void
    {
        $this->get('/dat-hang')->assertRedirect('/gio-hang');
        $this->get('/lich-su-don-hang')->assertOk()
            ->assertSee('Chưa có đơn hàng')->assertSee('Chọn găng tay');
    }

    public function test_xac_nhan_cong_dung_hai_mau_va_gui_dung_truong(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 2, $this->do => 1]])
            ->get('/dat-hang')->assertOk()
            ->assertSee('Găng tay boxing 12 oz')->assertSee('Găng tay boxing 16 oz')
            ->assertSee('/storage/san-pham/trang.webp')->assertSee('Chưa có ảnh')
            ->assertSee('900.000 đ')->assertSee('1.500.000 đ')->assertSee('3 đôi')
            ->assertSee('action="'.url('/dat-hang').'"', false)
            ->assertSee('name="_token"', false)->assertSee('name="ho_ten"', false)
            ->assertSee('name="dien_thoai"', false)->assertSee('name="dia_chi"', false)
            ->assertDontSee('name="tong_tien"', false)->assertSee('type="submit"', false);
        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_gio_vuot_ton_kho_khong_cho_xac_nhan(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 4]])
            ->get('/dat-hang')->assertOk()->assertSee('Chọn từ 1 đến 3 đôi')
            ->assertSee('Quay lại giỏ hàng')->assertDontSee('class="nut nut-do dh-gui"', false);
    }

    public function test_so_dien_thoai_sai_giu_lai_thong_tin_va_khong_tao_don(): void
    {
        $duLieu = $this->nguoiNhan();
        $duLieu['dien_thoai'] = '12abc';
        $this->withSession(['gio_hang' => [$this->trang => 1]])
            ->from('/dat-hang')->post('/dat-hang', $duLieu)
            ->assertRedirect('/dat-hang')->assertSessionHasErrors('dien_thoai');
        $this->get('/dat-hang')->assertOk()->assertSee('Người nhận thử')
            ->assertSee('Địa chỉ kiểm thử')->assertSee('aria-invalid="true"', false);
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 3]);
    }

    public function test_khach_dat_hang_tru_kho_va_xem_dung_gia_luc_mua(): void
    {
        $this->withSession(['gio_hang' => [$this->trang => 2, $this->do => 1]])
            ->post('/dat-hang', $this->nguoiNhan())
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionMissing('gio_hang');

        $this->assertDatabaseCount('don_hangs', 1);
        $this->assertDatabaseHas('don_hangs', ['user_id' => null, 'tong_tien' => 1500000]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->trang, 'tonkho' => 1]);
        $this->assertDatabaseHas('san_phams', ['id' => $this->do, 'tonkho' => 1]);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 2);

        $id = DB::table('don_hangs')->value('id');
        $this->get('/lich-su-don-hang')->assertOk()->assertSee('Người nhận thử')
            ->assertSee('Chờ xác nhận')->assertSee('/lich-su-don-hang/'.$id);
        DB::table('san_phams')->where('id', $this->trang)->update(['gia' => 990000]);
        $this->get('/lich-su-don-hang/'.$id)->assertOk()->assertSee('0900000000')
            ->assertSee('Địa chỉ kiểm thử')->assertSee('450.000 đ')->assertDontSee('990.000 đ')
            ->assertSee('900.000 đ')->assertSee('1.500.000 đ');
    }

    public function test_khach_chi_xem_duoc_don_vo_danh_cua_phien_hien_tai(): void
    {
        $cuaToi = $this->taoDon('Đơn trong phiên', null, 'dang_giao');
        $khac = $this->taoDon('Phiên khác', null, 'cho_xac_nhan');
        $coChu = $this->taoDon('Đơn có chủ', $this->taoTaiKhoan('an')->id, 'da_xac_nhan');

        $this->withSession(['don_hang_ids' => [$cuaToi, $coChu]])
            ->get('/lich-su-don-hang')->assertOk()->assertSee('Đơn trong phiên')
            ->assertDontSee('Phiên khác')->assertDontSee('Đơn có chủ');
        $this->get('/lich-su-don-hang/'.$cuaToi)->assertOk()->assertSee('Đang giao');
        $this->get('/lich-su-don-hang/'.$khac)->assertNotFound();
        $this->get('/lich-su-don-hang/'.$coChu)->assertNotFound();
    }

    public function test_dang_nhap_chi_thay_don_cua_dung_tai_khoan(): void
    {
        $toi = $this->taoTaiKhoan('binh');
        $khac = $this->taoTaiKhoan('lam');
        $cuaToi = $this->taoDon('Đơn của tôi', $toi->id, 'hoan_thanh');
        $cuaKhac = $this->taoDon('Đơn người khác', $khac->id, 'cho_xac_nhan');
        $voDanh = $this->taoDon('Đơn vãng lai', null, 'dang_giao');

        $this->actingAs($toi)->withSession(['don_hang_ids' => [$voDanh]])
            ->get('/lich-su-don-hang')->assertOk()->assertSee('Đơn của tôi')
            ->assertSee('Hoàn thành')->assertDontSee('Đơn người khác')->assertDontSee('Đơn vãng lai');
        $this->get('/lich-su-don-hang/'.$cuaToi)->assertOk()->assertSee('aria-current="step"', false);
        $this->get('/lich-su-don-hang/'.$cuaKhac)->assertNotFound();
        $this->get('/lich-su-don-hang/'.$voDanh)->assertNotFound();
    }

    public function test_don_da_huy_khong_hien_tien_do_giao_hang(): void
    {
        $id = $this->taoDon('Đơn đã hủy', null, 'da_huy');
        $this->withSession(['don_hang_ids' => [$id]])->get('/lich-su-don-hang/'.$id)
            ->assertOk()->assertSee('Đã hủy')->assertSee('Đơn hàng này đã bị hủy.')
            ->assertDontSee('class="dh-tien-do"', false)->assertSee('450.000 đ');
    }
}
