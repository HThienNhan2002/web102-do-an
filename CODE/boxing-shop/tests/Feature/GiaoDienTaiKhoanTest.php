<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GiaoDienTaiKhoanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Chỉ tạo dữ liệu thử trong bộ nhớ.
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

    private function duLieuDangKy(): array
    {
        return [
            'name' => 'Khách kiểm thử',
            'email' => 'khach@example.test',
            'password' => 'MatKhauThu!123',
            'password_confirmation' => 'MatKhauThu!123',
        ];
    }

    private function khachHang(): User
    {
        $duLieu = $this->duLieuDangKy();
        $khach = new User();
        $khach->name = $duLieu['name'];
        $khach->email = $duLieu['email'];
        $khach->password = Hash::make($duLieu['password']);
        $khach->is_admin = false;
        $khach->saveOrFail();

        return $khach;
    }

    public function test_dang_nhap_co_email_mat_khau_va_lien_ket_dang_ky(): void
    {
        $this->get('/dang-nhap')->assertOk()
            ->assertSee('/boxing/tai-khoan.css')->assertSee('/boxing/tai-khoan.js')
            ->assertSee('action="'.url('/dang-nhap').'"', false)
            ->assertSee('name="_token"', false)->assertSee('name="email"', false)
            ->assertSee('name="password"', false)->assertSee('autocomplete="current-password"', false)
            ->assertDontSee('name="password_confirmation"', false)
            ->assertSee('Chưa có tài khoản?')->assertSee('/dang-ky');
    }

    public function test_dang_ky_giu_ten_email_va_khong_dien_lai_mat_khau(): void
    {
        $this->withSession(['_old_input' => $this->duLieuDangKy()])
            ->get('/dang-ky')->assertOk()
            ->assertSee('action="'.url('/dang-ky').'"', false)
            ->assertSee('name="_token"', false)->assertSee('name="name"', false)
            ->assertSee('name="email"', false)->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('Khách kiểm thử')->assertSee('khach@example.test')
            ->assertDontSee('MatKhauThu!123')->assertSee('Đã có tài khoản?');
    }

    public function test_dang_ky_tao_khach_hang_va_bam_mat_khau(): void
    {
        $duLieu = $this->duLieuDangKy();
        $this->post('/dang-ky', $duLieu)->assertSessionHasNoErrors()->assertRedirect('/dang-nhap');
        $this->assertDatabaseCount('users', 1);
        $khach = User::where('email', $duLieu['email'])->firstOrFail();
        $this->assertSame($duLieu['name'], $khach->name);
        $this->assertFalse((bool) $khach->is_admin);
        $this->assertTrue(Hash::check($duLieu['password'], $khach->password));
    }

    public function test_hai_mat_khau_khac_nhau_khong_tao_tai_khoan(): void
    {
        $duLieu = $this->duLieuDangKy();
        $duLieu['password_confirmation'] = 'MatKhauKhac!456';
        $this->from('/dang-ky')->post('/dang-ky', $duLieu)
            ->assertRedirect('/dang-ky')->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_da_co_khong_tao_them_tai_khoan(): void
    {
        $this->khachHang();
        $this->from('/dang-ky')->post('/dang-ky', $this->duLieuDangKy())
            ->assertRedirect('/dang-ky')->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_dang_nhap_dung_va_quay_lai_trang_du_dinh(): void
    {
        $khach = $this->khachHang();
        $this->withSession(['url.intended' => url('/lich-su-don-hang')])
            ->post('/dang-nhap', [
                'email' => $khach->email,
                'password' => $this->duLieuDangKy()['password'],
            ])->assertSessionHasNoErrors()->assertRedirect('/lich-su-don-hang');
        $this->assertAuthenticatedAs($khach);
    }

    public function test_mat_khau_sai_khong_dang_nhap_duoc(): void
    {
        $khach = $this->khachHang();
        $this->from('/dang-nhap')->post('/dang-nhap', [
            'email' => $khach->email,
            'password' => 'MatKhauSai!123',
        ])->assertRedirect('/dang-nhap')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dang_xuat_tro_ve_trang_chu(): void
    {
        $this->actingAs($this->khachHang())->post('/dang-xuat')->assertRedirect('/');
        $this->assertGuest();
    }
}
