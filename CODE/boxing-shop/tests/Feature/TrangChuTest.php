<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TrangChuTest extends TestCase
{
    private int $gangTrang;
    private int $gangDen;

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

        $this->gangTrang = $this->taoMau(12, 'Trắng', 450000, 2, 'san-pham/12-oz.webp');
        $this->gangDen = $this->taoMau(14, 'Đen', 520000, 0);
        $this->taoMau(16, 'Đỏ', 600000, 4);
    }

    private function taoMau(int $oz, string $mau, int $gia, int $ton, ?string $anh = null): int
    {
        return DB::table('san_phams')->insertGetId([
            'ten' => "Găng tay boxing {$oz} oz",
            'oz' => $oz,
            'mau' => $mau,
            'gia' => $gia,
            'tonkho' => $ton,
            'hinh_anh' => $anh,
        ]);
    }

    private function taiKhoan(bool $laAdmin): User
    {
        $user = new User();
        $user->name = $laAdmin ? 'Quản trị thử' : 'Khách thử';
        $user->email = $laAdmin ? 'q@example.test' : 'k@example.test';
        $user->password = Hash::make('mat-khau-thu-nghiem');
        $user->is_admin = $laAdmin;
        $user->saveOrFail();

        return $user;
    }

    public function test_khach_xem_danh_sach_gia_anh_va_lien_ket(): void
    {
        $this->get('/')->assertOk()->assertSee('Đăng nhập')->assertSee('Đăng ký')
            ->assertSee('Găng tay boxing 12 oz')->assertSee('450.000 đ')
            ->assertSee('/storage/san-pham/12-oz.webp')->assertSee('Chưa có ảnh')
            ->assertSee('/gang-tay-12-oz')->assertSee('Hết hàng')
            ->assertDontSee('Trang quản trị')
            ->assertDontSee('action="'.route('gio-hang.them', ['id' => $this->gangDen]).'"', false);
    }

    public function test_tim_kiem_theo_ten_va_trang_trong(): void
    {
        $this->get('/?tu_khoa=16')->assertOk()->assertSee('Găng tay boxing 16 oz')
            ->assertDontSee('Găng tay boxing 12 oz')->assertDontSee('Găng tay boxing 14 oz');
        $this->get('/?tu_khoa=99999')->assertOk()
            ->assertSee('Chưa tìm thấy mẫu găng phù hợp')->assertSee('Xóa bộ lọc');
    }

    public function test_loc_gia_va_ton_kho_bang_yeu_cau_ajax(): void
    {
        $this->get('/?gia_tu=400000&gia_den=530000&con_hang=1', [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'text/html',
        ])->assertOk()->assertSee('id="ket-qua"', false)
            ->assertSee('Găng tay boxing 12 oz')
            ->assertDontSee('Găng tay boxing 14 oz')
            ->assertDontSee('Găng tay boxing 16 oz');
    }

    public function test_phan_biet_menu_khach_hang_va_quan_tri(): void
    {
        $this->actingAs($this->taiKhoan(false))->get('/')->assertOk()->assertSee('Đăng xuất')
            ->assertSee('Lịch sử đơn hàng')->assertDontSee('Trang quản trị');
        $this->actingAs($this->taiKhoan(true))->get('/')->assertOk()->assertSee('Trang quản trị');
    }

    public function test_them_mot_doi_va_hien_so_luong_tren_thanh_dieu_huong(): void
    {
        $this->post(route('gio-hang.them', ['id' => $this->gangTrang]), [
            'so_luong' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('data-so-doi="1"', false);
        $this->assertSame(2, (int) DB::table('san_phams')->where('id', $this->gangTrang)->value('tonkho'));
    }

    public function test_an_nut_them_neu_gio_da_chua_het_so_doi_trong_kho(): void
    {
        $url = route('gio-hang.them', ['id' => $this->gangTrang]);
        $this->withSession(['gio_hang' => [$this->gangTrang => 2]])->get('/')
            ->assertOk()->assertSee('data-so-doi="2"', false)->assertSee('Xem giỏ')
            ->assertDontSee('action="'.$url.'"', false);
    }
}
