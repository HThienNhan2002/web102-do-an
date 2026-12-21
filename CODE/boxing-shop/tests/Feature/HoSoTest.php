<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HoSoTest extends TestCase
{
    private const MAT_KHAU_THU = 'HoSo!KiemThu15';

    protected function setUp(): void
    {
        parent::setUp();

        // Tạo bảng và dữ liệu thử trên SQLite trong bộ nhớ cho từng bài.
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
    }

    private function taoKhach(string $email = 'an@example.test'): User
    {
        $khach = new User();
        $khach->name = 'Nguyễn An';
        $khach->email = $email;
        $khach->email_verified_at = now();
        $khach->password = Hash::make(self::MAT_KHAU_THU);
        $khach->is_admin = false;
        $khach->saveOrFail();

        return $khach;
    }

    private function duLieu(): array
    {
        return [
            'name' => 'Nguyễn An Bình',
            'email' => 'an@example.test',
            'dien_thoai' => '0900000015',
            'dia_chi' => '15 Đường Mẫu, phường Kiểm Thử',
        ];
    }

    private function taoGio(): array
    {
        $ma = DB::table('san_phams')->insertGetId([
            'ten' => 'Găng tay boxing 12 oz', 'oz' => 12, 'mau' => 'Trắng',
            'gia' => 450000, 'tonkho' => 3, 'hinh_anh' => null,
        ]);

        return ['gio_hang' => [$ma => 1]];
    }

    public function test_khach_chua_dang_nhap_khong_xem_hoac_sua_ho_so(): void
    {
        $khach = $this->taoKhach();
        $this->get('/')->assertOk()->assertDontSee('Hồ sơ của tôi');
        $this->get('/ho-so')->assertRedirect('/dang-nhap');
        $this->patch('/ho-so', $this->duLieu())->assertRedirect('/dang-nhap');
        $this->assertDatabaseHas('users', ['id' => $khach->id, 'dien_thoai' => null, 'dia_chi' => null]);
    }

    public function test_menu_va_bieu_mau_chi_hien_tai_khoan_dang_nhap(): void
    {
        $toi = $this->taoKhach();
        $nguoiKhac = $this->taoKhach('khac@example.test');
        $this->actingAs($toi)->get('/')->assertOk()
            ->assertSee('Hồ sơ của tôi')->assertSee('href="'.url('/ho-so').'"', false);
        $this->get('/ho-so?id='.$nguoiKhac->id)->assertOk()
            ->assertSee('action="'.url('/ho-so').'"', false)
            ->assertSee('name="_token"', false)->assertSee('value="PATCH"', false)
            ->assertSee('value="Nguyễn An"', false)->assertSee('value="an@example.test"', false)
            ->assertSee('name="dien_thoai"', false)->assertSee('name="dia_chi"', false)
            ->assertSee('/boxing/ho-so.css')->assertSee('/boxing/ho-so.js')
            ->assertDontSee($nguoiKhac->email)->assertDontSee($toi->password);
    }

    public function test_luu_dung_nguoi_giu_so_khong_dau_va_khong_doi_quyen(): void
    {
        $toi = $this->taoKhach();
        $khac = $this->taoKhach('khac@example.test');
        $this->actingAs($toi)->patch('/ho-so', $this->duLieu() + [
            'id' => $khac->id, 'user_id' => $khac->id, 'is_admin' => 1, 'password' => 'gia-tri-khac',
        ])->assertRedirect('/ho-so')->assertSessionHasNoErrors()->assertSessionHas('thong_bao');

        $this->assertDatabaseHas('users', ['id' => $toi->id] + $this->duLieu());
        $this->assertDatabaseHas('users', ['id' => $khac->id, 'name' => 'Nguyễn An', 'dien_thoai' => null]);
        $daLuu = $toi->fresh();
        $this->assertFalse((bool) $daLuu->is_admin);
        $this->assertNotNull($daLuu->email_verified_at);
        $this->assertTrue(Hash::check(self::MAT_KHAU_THU, $daLuu->password));
    }

    public function test_tu_choi_du_lieu_sai_va_khong_luu_mot_phan(): void
    {
        $toi = $this->taoKhach();
        $this->actingAs($toi)->from('/ho-so')->patch('/ho-so', [
            'name' => str_repeat('a', 101), 'email' => 'sai-email', 'current_password' => self::MAT_KHAU_THU,
            'dien_thoai' => '09000000ab', 'dia_chi' => str_repeat('a', 256),
        ])->assertRedirect('/ho-so')->assertSessionHasErrors(['name', 'email', 'dien_thoai', 'dia_chi']);
        $this->assertDatabaseHas('users', ['id' => $toi->id, 'name' => 'Nguyễn An', 'dien_thoai' => null]);

        foreach (['012345678', '01234567890'] as $so) {
            $this->from('/ho-so')->patch('/ho-so', ['dien_thoai' => $so] + $this->duLieu())
                ->assertSessionHasErrors('dien_thoai');
        }
        $this->assertNull($toi->fresh()->dia_chi);
    }

    public function test_email_da_co_nguoi_dung_khong_duoc_luu(): void
    {
        $toi = $this->taoKhach();
        $khac = $this->taoKhach('khac@example.test');
        $this->actingAs($toi)->from('/ho-so')->patch('/ho-so', [
            'email' => $khac->email, 'current_password' => self::MAT_KHAU_THU,
        ] + $this->duLieu())->assertRedirect('/ho-so')->assertSessionHasErrors('email');
        $this->assertSame('an@example.test', $toi->fresh()->email);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_doi_email_can_mat_khau_dung_va_khong_dien_lai_mat_khau(): void
    {
        $toi = $this->taoKhach();
        $duLieu = ['email' => 'moi@example.test'] + $this->duLieu();
        $this->actingAs($toi)->from('/ho-so')->patch('/ho-so', $duLieu)
            ->assertRedirect('/ho-so')->assertSessionHasErrors('current_password');
        $this->from('/ho-so')->patch('/ho-so', $duLieu + ['current_password' => 'SaiMatKhau!15'])
            ->assertRedirect('/ho-so')->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password');
        $this->get('/ho-so')->assertOk()->assertSee('value="moi@example.test"', false)
            ->assertDontSee('SaiMatKhau!15');
        $this->assertDatabaseHas('users', ['id' => $toi->id, 'email' => 'an@example.test', 'dia_chi' => null]);
    }

    public function test_doi_email_va_dang_nhap_lai_bang_email_moi(): void
    {
        $toi = $this->taoKhach();
        $this->actingAs($toi)->patch('/ho-so', [
            'email' => 'moi@example.test', 'current_password' => self::MAT_KHAU_THU,
        ] + $this->duLieu())->assertRedirect('/ho-so')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $toi->id, 'email' => 'moi@example.test', 'email_verified_at' => null]);

        $this->post('/dang-xuat')->assertRedirect();
        $this->assertGuest();
        $this->post('/dang-nhap', ['email' => 'moi@example.test', 'password' => self::MAT_KHAU_THU])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($toi->fresh());
    }

    public function test_cho_phep_xoa_dien_thoai_va_dia_chi_da_luu(): void
    {
        $toi = $this->taoKhach();
        $this->actingAs($toi)->patch('/ho-so', $this->duLieu())->assertSessionHasNoErrors();
        $this->get('/ho-so')->assertOk()->assertSee('0900000015')->assertSee($this->duLieu()['dia_chi']);

        $this->patch('/ho-so', ['dien_thoai' => '', 'dia_chi' => ''] + $this->duLieu())
            ->assertRedirect('/ho-so')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $toi->id, 'dien_thoai' => null, 'dia_chi' => null]);
    }

    public function test_thong_tin_da_luu_duoc_dien_san_khi_dat_hang(): void
    {
        $toi = $this->taoKhach();
        $this->actingAs($toi)->patch('/ho-so', $this->duLieu())->assertSessionHasNoErrors();
        $this->withSession($this->taoGio())->get('/dat-hang')->assertOk()
            ->assertSee('value="Nguyễn An Bình"', false)->assertSee('value="0900000015"', false)
            ->assertSee('>15 Đường Mẫu, phường Kiểm Thử</textarea>', false);
        $this->assertDatabaseCount('don_hangs', 0);
    }

    public function test_dat_hang_sai_giu_nguoi_nhan_vua_nhap_thay_vi_dung_ho_so(): void
    {
        $toi = $this->taoKhach();
        $this->actingAs($toi)->patch('/ho-so', $this->duLieu())->assertSessionHasNoErrors();
        $this->withSession($this->taoGio())->from('/dat-hang')->post('/dat-hang', [
            'ho_ten' => 'Người nhận mới', 'dien_thoai' => '12abc', 'dia_chi' => 'Địa chỉ khác',
        ])->assertRedirect('/dat-hang')->assertSessionHasErrors('dien_thoai');
        $this->get('/dat-hang')->assertOk()->assertSee('value="Người nhận mới"', false)
            ->assertSee('value="12abc"', false)->assertSee('>Địa chỉ khác</textarea>', false)
            ->assertDontSee('0900000015');
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertDatabaseHas('users', ['id' => $toi->id] + $this->duLieu());
    }

    public function test_sua_nguoi_nhan_khong_doi_ho_so_va_sua_ho_so_khong_doi_don_cu(): void
    {
        $toi = $this->taoKhach();
        $this->actingAs($toi)->patch('/ho-so', $this->duLieu())->assertSessionHasNoErrors();
        $nguoiNhan = [
            'ho_ten' => 'Người nhận quà', 'dien_thoai' => '0900000099', 'dia_chi' => 'Nơi nhận quà',
        ];
        $this->withSession($this->taoGio())->post('/dat-hang', $nguoiNhan)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $toi->id] + $this->duLieu());
        $this->assertDatabaseHas('don_hangs', ['user_id' => $toi->id] + $nguoiNhan);

        $this->patch('/ho-so', ['dia_chi' => 'Địa chỉ mặc định mới'] + $this->duLieu())
            ->assertRedirect('/ho-so')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $toi->id, 'dia_chi' => 'Địa chỉ mặc định mới']);
        $this->assertDatabaseHas('don_hangs', ['user_id' => $toi->id] + $nguoiNhan);
    }

    public function test_khach_vang_lai_van_dat_hang_khong_can_ho_so(): void
    {
        $this->taoKhach();
        $this->withSession($this->taoGio())->get('/dat-hang')->assertOk()
            ->assertDontSee('Nguyễn An')->assertDontSee('Hồ sơ của tôi');
        $this->post('/dat-hang', [
            'ho_ten' => 'Khách vãng lai', 'dien_thoai' => '0900000000', 'dia_chi' => 'Địa chỉ thử',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('don_hangs', ['user_id' => null, 'ho_ten' => 'Khách vãng lai']);
    }
}
