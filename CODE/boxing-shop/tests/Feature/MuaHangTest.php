<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MuaHangTest extends TestCase
{
    private int $gangTrang;
    private int $gangDen;
    private int $gangDo;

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
        $this->gangDo = $this->taoMau(16, 'Đỏ', 600000, 4);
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

    public function test_chi_tiet_co_anh_don_gia_va_thanh_tien_hai_doi(): void
    {
        $this->get('/gang-tay-12-oz?so_luong=2')->assertOk()
            ->assertSee('Găng tay boxing 12 oz')->assertSee('/storage/san-pham/12-oz.webp')
            ->assertSee('450.000 đ')->assertSee('900.000 đ')
            ->assertSee('formmethod="POST"', false)
            ->assertSee(route('gio-hang.them', ['id' => $this->gangTrang]))
            ->assertSee('name="_token"', false)->assertSee('Tính thành tiền');
    }

    public function test_het_hang_khong_co_nut_them(): void
    {
        $this->get('/gang-tay-14-oz')->assertOk()->assertSee('Hết hàng')
            ->assertSee('Chưa có ảnh')->assertDontSee('data-them-gio', false)
            ->assertDontSee(route('gio-hang.them', ['id' => $this->gangDen]));
    }

    public function test_tru_so_doi_da_co_trong_gio_khoi_so_co_the_them(): void
    {
        $this->withSession(['gio_hang' => [$this->gangTrang => 1]])
            ->get('/gang-tay-12-oz')->assertOk()
            ->assertSee('max="1"', false)->assertSee('Thêm vào giỏ');
        $this->withSession(['gio_hang' => [$this->gangTrang => 2]])
            ->get('/gang-tay-12-oz')->assertOk()
            ->assertDontSee('data-them-gio', false)->assertSee('Xem giỏ hàng');
    }

    public function test_gio_trong_co_loi_quay_lai_chon_gang(): void
    {
        $this->get('/gio-hang')->assertOk()->assertSee('Giỏ hàng trống')
            ->assertSee('Chọn găng tay')->assertDontSee('Tiến hành đặt hàng');
    }

    public function test_cong_nhieu_mau_va_hien_thi_duong_dan_dat_hang(): void
    {
        $this->withSession(['gio_hang' => [$this->gangTrang => 2, $this->gangDo => 1]])
            ->get('/gio-hang')->assertOk()->assertSee('900.000 đ')
            ->assertSee('600.000 đ')->assertSee('1.500.000 đ')
            ->assertSee('data-so-doi="3"', false)
            ->assertSee('Tiến hành đặt hàng')->assertSee('/dat-hang')
            ->assertSee('value="PATCH"', false)->assertSee('value="DELETE"', false);
    }

    public function test_them_sua_roi_xoa_khong_lam_thay_doi_ton_kho(): void
    {
        $thamSo = ['id' => $this->gangTrang];
        $this->post(route('gio-hang.them', $thamSo), ['so_luong' => '2'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/gio-hang')->assertOk()->assertSee('900.000 đ');

        $this->patch(route('gio-hang.cap-nhat', $thamSo), ['so_luong' => '1'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/gio-hang')->assertOk()->assertSee('data-so-doi="1"', false)
            ->assertSee('450.000 đ')->assertDontSee('900.000 đ');

        $this->delete(route('gio-hang.xoa', $thamSo))->assertRedirect();
        $this->get('/gio-hang')->assertOk()->assertSee('Giỏ hàng trống');
        $this->assertSame(2, (int) DB::table('san_phams')->where('id', $this->gangTrang)->value('tonkho'));
    }

    public function test_gio_vuot_ton_kho_an_nut_dat_hang(): void
    {
        // Giả lập tồn kho giảm sau khi khách đã đưa sản phẩm vào giỏ.
        $this->withSession(['gio_hang' => [$this->gangTrang => 3]])
            ->get('/gio-hang')->assertOk()->assertSee('Chỉ còn 2 đôi')
            ->assertSee('Cập nhật')->assertDontSee('Tiến hành đặt hàng');
    }
}
