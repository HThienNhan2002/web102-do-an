<?php

namespace Tests\Feature;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDonHangTest extends TestCase
{
    private User $admin;
    private DonHang $don;
    private SanPham $gang;

    protected function setUp(): void
    {
        parent::setUp();

        // Mỗi bài kiểm thử có một cơ sở dữ liệu SQLite riêng trong bộ nhớ.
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

        $this->admin = $this->taoTaiKhoan(true);
        $this->don = new DonHang();
        $this->don->ho_ten = 'Khách thử';
        $this->don->dien_thoai = '0900000000';
        $this->don->dia_chi = 'Địa chỉ thử';
        $this->don->tong_tien = 1420000;
        $this->don->saveOrFail();

        $this->gang = $this->themDong(12, 2, 450000, 17);
        $this->themDong(14, 1, 520000, 18);
    }

    private function taoTaiKhoan(bool $quanTri): User
    {
        $user = new User();
        $user->name = $quanTri ? 'Quản trị thử' : 'Khách thử';
        $user->email = $quanTri ? 'admin@example.test' : 'khach@example.test';
        $user->password = Hash::make('mat-khau-thu-nghiem');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function themDong(int $oz, int $soLuong, int $gia, int $ton): SanPham
    {
        $sp = new SanPham();
        $sp->ten = "Găng tay boxing {$oz} oz";
        $sp->oz = $oz;
        $sp->mau = 'Trắng';
        $sp->gia = $gia;
        $sp->tonkho = $ton;
        $sp->saveOrFail();

        $dong = new ChiTietDonHang();
        $dong->san_pham_id = $sp->id;
        $dong->so_luong = $soLuong;
        $dong->don_gia = $gia;
        $this->don->chiTiet()->save($dong);

        return $sp;
    }

    private function chuyen(string $cu, string $moi)
    {
        return $this->patch(route('admin.don-hang.cap-nhat', $this->don->id), [
            'trang_thai_cu' => $cu,
            'trang_thai' => $moi,
        ]);
    }

    public function test_quan_tri_xem_loc_va_doc_gia_luc_dat_hang(): void
    {
        $this->actingAs($this->admin);
        $this->assertSame('cho_xac_nhan', $this->don->fresh()->trang_thai);
        $this->get('/admin/don-hang')->assertOk()->assertSee('Khách thử');
        $this->get('/admin/don-hang?trang_thai=da_huy')
            ->assertOk()->assertDontSee('Khách thử');

        $this->gang->gia = 900000;
        $this->gang->saveOrFail();
        $this->get('/admin/don-hang/'.$this->don->id)
            ->assertOk()->assertSee('450.000 đ')->assertSee('1.420.000 đ');
    }

    public function test_khach_khong_co_quyen_quan_ly_don(): void
    {
        $this->get('/admin/don-hang')->assertRedirect();
        $this->actingAs($this->taoTaiKhoan(false));
        $ds = $this->get('/admin/don-hang');
        $ct = $this->get('/admin/don-hang/'.$this->don->id);
        $sua = $this->chuyen('cho_xac_nhan', 'da_huy');
        foreach ([$ds, $ct, $sua] as $phanHoi) {
            $this->assertContains($phanHoi->getStatusCode(), [302, 403, 404]);
        }
        $this->assertSame('cho_xac_nhan', $this->don->fresh()->trang_thai);
        $this->assertSame(17, (int) $this->gang->fresh()->tonkho);
    }

    public function test_hoan_thanh_khong_tru_kho_lan_nua_va_khong_cho_huy_sau_giao(): void
    {
        $this->actingAs($this->admin);
        $this->chuyen('cho_xac_nhan', 'da_xac_nhan')->assertSessionHasNoErrors();
        $this->chuyen('da_xac_nhan', 'dang_giao')->assertSessionHasNoErrors();
        $this->chuyen('dang_giao', 'da_huy')->assertSessionHasErrors('trang_thai');
        $this->chuyen('dang_giao', 'hoan_thanh')->assertRedirect();
        $this->chuyen('hoan_thanh', 'da_huy')->assertSessionHasErrors('trang_thai');
        $this->assertSame('hoan_thanh', $this->don->fresh()->trang_thai);
        $this->assertSame(17, (int) $this->gang->fresh()->tonkho);
    }

    public function test_huy_hai_lan_chi_hoan_kho_mot_lan_cho_tung_san_pham(): void
    {
        $this->actingAs($this->admin);
        $this->chuyen('cho_xac_nhan', 'da_huy')->assertSessionHasNoErrors();
        $this->chuyen('cho_xac_nhan', 'da_huy')->assertSessionHasErrors('trang_thai');
        $this->assertSame('da_huy', $this->don->fresh()->trang_thai);
        $this->assertSame(19, (int) $this->gang->fresh()->tonkho);
        $this->assertSame(19, (int) SanPham::where('oz', 14)->value('tonkho'));
    }

    public function test_chan_nhay_buoc_va_gui_form_cu(): void
    {
        $this->actingAs($this->admin);
        $this->chuyen('cho_xac_nhan', 'hoan_thanh')->assertSessionHasErrors('trang_thai');
        $this->assertSame('cho_xac_nhan', $this->don->fresh()->trang_thai);
        $this->chuyen('cho_xac_nhan', 'da_xac_nhan')->assertRedirect();
        $this->chuyen('cho_xac_nhan', 'da_huy')->assertSessionHasErrors('trang_thai');
        $this->assertSame('da_xac_nhan', $this->don->fresh()->trang_thai);
        $this->assertSame(17, (int) $this->gang->fresh()->tonkho);
        $this->chuyen('da_xac_nhan', 'da_huy')->assertRedirect();
        $this->assertSame('da_huy', $this->don->fresh()->trang_thai);
        $this->assertSame(19, (int) $this->gang->fresh()->tonkho);
    }
}
