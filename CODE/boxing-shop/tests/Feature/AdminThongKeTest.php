<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminThongKeTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.timezone' => 'UTC',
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
        $this->admin = $this->taiKhoan(true);
    }

    private function taiKhoan(bool $quanTri): User
    {
        $user = new User();
        $user->name = $quanTri ? 'Quản trị thử' : 'Khách thử';
        $user->email = $quanTri ? 'quantri@example.test' : 'khach@example.test';
        $user->password = Hash::make('mat-khau-thu-nghiem');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function don(int $tong, string $trangThai, ?string $luc = null): int
    {
        return DB::table('don_hangs')->insertGetId([
            'ho_ten' => 'Khách thử',
            'dien_thoai' => '0900000000',
            'dia_chi' => 'Địa chỉ thử',
            'tong_tien' => $tong,
            'trang_thai' => $trangThai,
            'hoan_thanh_luc' => $luc,
            'created_at' => '2026-11-01 07:00:00',
            'updated_at' => $luc ?? '2026-11-01 07:00:00',
        ]);
    }

    private function sanPham(int $oz): int
    {
        return DB::table('san_phams')->insertGetId([
            'ten' => "Găng tay boxing {$oz} oz",
            'oz' => $oz,
            'mau' => 'Đỏ',
            'gia' => 990000,
            'tonkho' => 12,
        ]);
    }

    private function themDong(int $don, int $sp, int $soLuong, int $gia): void
    {
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $don,
            'san_pham_id' => $sp,
            'so_luong' => $soLuong,
            'don_gia' => $gia,
        ]);
    }

    public function test_chi_quan_tri_vien_xem_duoc_thong_ke(): void
    {
        $this->get('/admin/thong-ke')->assertRedirect();
        $phanHoi = $this->actingAs($this->taiKhoan(false))->get('/admin/thong-ke');
        $this->assertContains($phanHoi->getStatusCode(), [302, 403, 404]);
        $this->actingAs($this->admin)->get('/admin/thong-ke')->assertOk();
    }

    public function test_bo_qua_don_dang_xu_ly_va_da_huy(): void
    {
        $sp = $this->sanPham(12);
        foreach (['cho_xac_nhan', 'da_xac_nhan', 'dang_giao', 'da_huy'] as $tt) {
            $this->themDong($this->don(450000, $tt), $sp, 1, 450000);
        }

        $r = $this->actingAs($this->admin)->get('/admin/thong-ke');
        $r->assertOk()->assertSee('Chưa có đơn hoàn thành')->assertViewHas('soDoi', 0);
        $this->assertSame(['so_don' => 0, 'doanh_thu' => 0], $r->viewData('tongHop')['tat_ca']);
        $this->assertCount(0, $r->viewData('banChay'));
    }

    public function test_don_ba_dong_chi_tinh_mot_lan_va_giu_don_gia_luc_mua(): void
    {
        $id = $this->don(1820000, 'hoan_thanh', '2026-12-16 13:57:00');
        $gang12 = $this->sanPham(12);
        $this->themDong($id, $gang12, 2, 450000);
        $this->themDong($id, $this->sanPham(14), 1, 520000);
        $this->themDong($id, $this->sanPham(10), 1, 400000);
        $this->themDong($this->don(900000, 'da_huy'), $gang12, 2, 450000);

        $r = $this->actingAs($this->admin)->get('/admin/thong-ke?ngay=2026-12-16&ky=tat_ca');
        $r->assertOk()->assertSee('1.820.000 đ')->assertSee('900.000 đ')
            ->assertSee('16/12/2026 20:57')->assertViewHas('soDoi', 4);
        foreach (['tat_ca', 'ngay', 'thang'] as $ky) {
            $this->assertSame(['so_don' => 1, 'doanh_thu' => 1820000], $r->viewData('tongHop')[$ky]);
        }
        $this->assertCount(3, $r->viewData('banChay'));
        $this->assertSame($gang12, (int) $r->viewData('banChay')->first()->san_pham_id);
        $this->assertSame(900000, (int) $r->viewData('banChay')->first()->thanh_tien);
    }

    public function test_moc_dau_ngay_dau_thang_theo_gio_viet_nam(): void
    {
        $sp = $this->sanPham(12);
        // Các thời điểm dưới đây được lưu ở UTC, hai mốc cách nhau một giây.
        foreach (['2026-11-30 16:59:59', '2026-11-30 17:00:00',
                  '2026-12-01 16:59:59', '2026-12-01 17:00:00',
                  '2026-12-31 16:59:59', '2026-12-31 17:00:00'] as $luc) {
            $this->themDong($this->don(450000, 'hoan_thanh', $luc), $sp, 1, 450000);
        }
        $this->actingAs($this->admin);
        $r = $this->get('/admin/thong-ke?ngay=2026-12-01&ky=ngay');
        $r->assertOk()->assertViewHas('soDoi', 2);
        $this->assertCount(2, $r->viewData('donGanDay'));
        $tong = $r->viewData('tongHop');
        $this->assertSame(900000, $tong['ngay']['doanh_thu']);
        $this->assertSame(1800000, $tong['thang']['doanh_thu']);
        $this->assertSame(2700000, $tong['tat_ca']['doanh_thu']);

        $thang = $this->get('/admin/thong-ke?ngay=2026-12-01&ky=thang');
        $thang->assertOk()->assertViewHas('soDoi', 4);
        $this->assertSame(4, (int) $thang->viewData('banChay')->first()->so_doi);
        $this->assertCount(4, $thang->viewData('donGanDay'));
    }

    public function test_chuyen_sang_hoan_thanh_ghi_moc_thoi_gian_rieng(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 16)->setTime(8, 0));
        $id = $this->don(450000, 'dang_giao');
        $this->themDong($id, $this->sanPham(12), 1, 450000);

        $this->actingAs($this->admin)->patch('/admin/don-hang/'.$id, [
            'trang_thai_cu' => 'dang_giao',
            'trang_thai' => 'hoan_thanh',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $don = DB::table('don_hangs')->find($id);
        $this->assertSame('hoan_thanh', $don->trang_thai);
        $this->assertNotNull($don->hoan_thanh_luc, 'Kiểm tra dòng update trong AdminDonHangController.');
        DB::table('don_hangs')->where('id', $id)->update(['updated_at' => '2027-01-20 09:00:00']);
        $r = $this->get('/admin/thong-ke?ngay=2026-12-16&ky=ngay');
        $r->assertOk()->assertViewHas('soDoi', 1);
        $this->assertSame(450000, $r->viewData('tongHop')['ngay']['doanh_thu']);
        $this->travelBack();
    }

    public function test_tu_choi_ngay_va_ky_khong_hop_le(): void
    {
        $this->actingAs($this->admin)->from('/admin/thong-ke')
            ->get('/admin/thong-ke?ngay=2026-02-30&ky=sai')
            ->assertRedirect('/admin/thong-ke')->assertSessionHasErrors(['ngay', 'ky']);
    }
}
