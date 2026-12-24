<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GiaoDienQuanTriTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
            'session.driver' => 'array', 'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertExitCode(0);
        $this->admin = $this->taoNguoiDung(true);
    }

    private function taoNguoiDung(bool $quanTri): User
    {
        $user = new User();
        $user->name = $quanTri ? 'Quản trị <b>thử</b>' : 'Khách thử';
        $user->email = $quanTri ? 'qt23@example.test' : 'khach23@example.test';
        $user->password = Hash::make('DuLieuThuNghiem23!');
        $user->is_admin = $quanTri;
        $user->saveOrFail();

        return $user;
    }

    private function taoDon(?int $chu = null, string $trangThai = 'cho_xac_nhan'): int
    {
        $id = DB::table('don_hangs')->insertGetId([
            'ho_ten' => 'Người nhận <i>thử</i>', 'user_id' => $chu,
            'dien_thoai' => '0900000023', 'dia_chi' => 'Địa chỉ <b>thử</b>',
            'tong_tien' => 760000, 'phi_giao_hang' => 30000,
            'phan_tram_thanh_vien' => 10, 'giam_thanh_vien' => 90000,
            'ma_giam_gia' => 'BOX49', 'giam_theo_ma' => 50000,
            'trang_thai' => $trangThai, 'phuong_thuc_thanh_toan' => 'mo_phong',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $mau = DB::table('san_phams')->insertGetId([
            'ten' => 'Găng tập 12 oz', 'mau' => 'Trắng', 'oz' => 12, 'tonkho' => 7, 'gia' => 600000,
        ]);
        DB::table('chi_tiet_don_hangs')->insert([
            'don_hang_id' => $id, 'san_pham_id' => $mau, 'so_luong' => 2, 'don_gia' => 405000,
        ]);

        return (int) $id;
    }

    private function kiemTraMenu(string $url, string $muc): void
    {
        $phanHoi = $this->get($url)->assertOk()
            ->assertSee('boxing/admin-quan-ly.css')->assertSee('boxing/admin-quan-ly.js')
            ->assertSee('aria-controls="menu-admin"', false)
            ->assertSee('href="#noi-dung"', false)->assertSee('id="noi-dung"', false);
        $html = $phanHoi->getContent();
        $this->assertSame(1, substr_count($html, 'id="menu-admin"'));
        $this->assertSame(1, preg_match('~<nav id="menu-admin"[^>]*>(.*?)</nav>~s', $html, $menu));
        $this->assertSame(1, substr_count($menu[1], 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '~<a href="'.preg_quote(route('admin.'.$muc), '~').'"[^>]*aria-current="page"~',
            $menu[1]
        );
        foreach (['index', 'don-hang.index', 'khach-hang.index', 'san-pham.index',
            'danh-muc.index', 'gia-thanh-vien.edit', 'ma-giam-gia.index', 'thong-ke.index'] as $ten) {
            $this->assertStringContainsString('href="'.route('admin.'.$ten).'"', $menu[1]);
        }
    }

    public function test_menu_chung_danh_dau_dung_muc_khi_chuyen_trang(): void
    {
        $this->actingAs($this->admin);
        foreach (['index', 'don-hang.index', 'khach-hang.index', 'danh-muc.index',
            'gia-thanh-vien.edit', 'ma-giam-gia.index', 'thong-ke.index'] as $ten) {
            $this->kiemTraMenu(route('admin.'.$ten), $ten);
        }
    }

    public function test_xem_chi_tiet_van_danh_dau_dung_muc_cha(): void
    {
        $khach = $this->taoNguoiDung(false);
        $id = $this->taoDon($khach->id);
        $this->actingAs($this->admin);
        $this->kiemTraMenu(route('admin.don-hang.show', $id), 'don-hang.index');
        $this->kiemTraMenu(route('admin.khach-hang.show', $khach->id), 'khach-hang.index');
    }

    public function test_ten_quan_tri_duoc_hien_thi_an_toan_va_dang_xuat_bang_post(): void
    {
        $this->actingAs($this->admin)->get('/admin/don-hang')->assertOk()
            ->assertSee($this->admin->name)->assertDontSee($this->admin->name, false)
            ->assertDontSee($this->admin->email)->assertSee('href="'.url('/').'"', false)
            ->assertSee('method="POST" action="'.route('dang-xuat').'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_khach_khong_nhan_menu_quan_tri(): void
    {
        $this->get('/admin/don-hang')->assertRedirect()->assertDontSee('id="menu-admin"', false);
        $this->actingAs($this->taoNguoiDung(false));
        foreach (['/admin', '/admin/don-hang', '/admin/khach-hang', '/admin/thong-ke'] as $url) {
            $phanHoi = $this->get($url);
            $this->assertContains($phanHoi->getStatusCode(), [302, 403, 404]);
            $phanHoi->assertDontSee('id="menu-admin"', false);
        }
        $this->get('/')->assertOk()->assertDontSee('boxing/admin-quan-ly.css');
    }

    public function test_chi_tiet_don_co_nhan_tren_dien_thoai_va_dung_tien_luc_mua(): void
    {
        $id = $this->taoDon($this->taoNguoiDung(false)->id);
        $r = $this->actingAs($this->admin)->get('/admin/don-hang/'.$id)->assertOk()
            ->assertSee('Người nhận <i>thử</i>')->assertDontSee('<i>thử</i>', false)
            ->assertSee('Địa chỉ <b>thử</b>')->assertDontSee('Địa chỉ <b>thử</b>', false)
            ->assertSee('Găng tập 12 oz')->assertSee('405.000 đ')->assertDontSee('600.000 đ')
            ->assertSeeInOrder(['900.000 đ', '−90.000 đ', '810.000 đ', 'BOX49', '−50.000 đ',
                '760.000 đ', '30.000 đ', '790.000 đ']);
        foreach (['Sản phẩm', 'Số đôi', 'Đơn giá', 'Thành tiền'] as $nhan) {
            $r->assertSee('data-nhan="'.$nhan.'"', false);
        }
        $this->assertDatabaseHas('san_phams', ['oz' => 12, 'tonkho' => 7]);
    }

    public function test_don_dang_xu_ly_giu_cac_dieu_kien_cap_nhat(): void
    {
        $id = $this->taoDon();
        $this->actingAs($this->admin)->get('/admin/don-hang/'.$id)->assertOk()
            ->assertSee('name="trang_thai_cu" value="cho_xac_nhan"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('value="da_xac_nhan"', false)->assertSee('value="da_huy"', false)
            ->assertDontSee('value="hoan_thanh"', false)
            ->assertSee('Hủy đơn và hoàn hàng vào kho?');
    }

    public function test_don_da_huy_khong_con_bieu_mau_cap_nhat(): void
    {
        $id = $this->taoDon(null, 'da_huy');
        $this->actingAs($this->admin)->get('/admin/don-hang/'.$id)->assertOk()
            ->assertSee('Đã hủy')->assertSee('Đã hoàn tiền (mô phỏng)')
            ->assertDontSee('name="trang_thai_cu"', false)
            ->assertDontSee('name="trang_thai"', false);
    }

    public function test_giu_thong_bao_va_du_lieu_sau_khi_nhap_sai_muc_giam(): void
    {
        $url = route('admin.gia-thanh-vien.edit');
        $this->actingAs($this->admin)->from($url)
            ->patch(route('admin.gia-thanh-vien.cap-nhat'), ['phan_tram' => 105])
            ->assertRedirect($url)->assertSessionHasErrors('phan_tram');
        // Gửi lại cookie phiên khi mở trang sau chuyển hướng, giống trình duyệt.
        $this->withCookie(session()->getName(), session()->getId());
        $this->get($url)->assertOk()->assertSee('role="alert"', false)
            ->assertSee('Mức giảm phải từ 0 đến 99%.')->assertSee('value="105"', false);
    }

    private function mau(int $oz, string $mau = 'Trắng', int $ton = 5): array
    {
        return ['ten' => "Găng tay {$oz} oz", 'oz' => $oz, 'mau' => $mau, 'gia' => 450000, 'tonkho' => $ton];
    }

    public function test_menu_san_pham_va_bieu_mau_them_sua(): void
    {
        $this->actingAs($this->admin);
        $this->kiemTraMenu(route('admin.san-pham.index'), 'san-pham.index');
        $this->get('/admin/san-pham')->assertOk()->assertSee('Chưa có sản phẩm.');
        $this->kiemTraMenu(route('admin.san-pham.create'), 'san-pham.index');
        $id = DB::table('san_phams')->insertGetId($this->mau(12));
        $url = route('admin.san-pham.edit', $id);
        $this->kiemTraMenu($url, 'san-pham.index');
        $r = $this->get($url)->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('#mau-'.$id)->assertSee('value="Găng tay 12 oz"', false);
        foreach (['ten', 'oz', 'mau', 'gia', 'tonkho', 'hinh_anh'] as $ten) {
            $r->assertSee('name="'.$ten.'"', false);
        }
    }

    public function test_tim_theo_mau_khong_dau_va_loc_kho_khong_lan_mau_tam_an(): void
    {
        DB::table('san_phams')->insert([$this->mau(10), $this->mau(12, 'Đen', 0)]);
        $id = DB::table('san_phams')->insertGetId($this->mau(14));
        $dm = DB::table('danh_mucs')->insertGetId(['ten' => 'Thi đấu', 'ten_chuan' => 'thi đấu']);
        DB::table('trung_bay_san_phams')->insert([
            'san_pham_id' => $id, 'danh_muc_id' => $dm, 'dang_ban' => false,
        ]);
        $this->actingAs($this->admin);
        $this->get('/admin/san-pham?tu_khoa=trang&loc=con')->assertOk()
            ->assertSee('1 / 3 mẫu găng')->assertSee('Găng tay 10 oz')
            ->assertDontSee('Găng tay 14 oz')->assertDontSee('Găng tay 12 oz');
        $this->get('/admin/san-pham?loc=het')->assertOk()
            ->assertSee('Găng tay 12 oz')->assertDontSee('Găng tay 14 oz');
        $this->get('/admin/san-pham?tu_khoa=thi&loc=an')->assertOk()
            ->assertSee('Găng tay 14 oz')->assertSee('Thi đấu')->assertDontSee('Găng tay 10 oz');
        $this->get('/admin/san-pham?tu_khoa=99')->assertOk()->assertSee('Không có mẫu phù hợp.');
        $this->get('/admin/danh-muc')->assertOk()->assertSee('id="mau-'.$id.'"', false);
    }

    public function test_tu_choi_bo_loc_sai_va_kiem_tra_quyen_quan_ly_san_pham(): void
    {
        $this->get('/admin/san-pham')->assertRedirect();
        $r = $this->actingAs($this->taoNguoiDung(false))->post('/admin/san-pham', $this->mau(10));
        $this->assertContains($r->getStatusCode(), [302, 403, 404]);
        $this->assertDatabaseCount('san_phams', 0);
        $this->actingAs($this->admin)->from('/admin/san-pham')
            ->get('/admin/san-pham?loc=sai&tu_khoa[]=x')->assertRedirect('/admin/san-pham')
            ->assertSessionHasErrors(['loc', 'tu_khoa']);
    }

    public function test_mau_da_co_don_chi_cho_an_va_chan_xoa_ca_khi_gui_truc_tiep(): void
    {
        $this->taoDon();
        $id = DB::table('san_phams')->value('id');
        $this->actingAs($this->admin)->get('/admin/san-pham')->assertOk()
            ->assertSee('Đã có đơn, chỉ có thể ẩn')->assertDontSee('value="DELETE"', false)
            ->assertSee('#mau-'.$id);
        $this->from('/admin/san-pham')->delete('/admin/san-pham/'.$id)
            ->assertRedirect('/admin/san-pham')->assertSessionHas('loi');
        $this->get('/admin/san-pham')->assertOk()->assertSee('Sản phẩm đã có trong đơn hàng nên không thể xóa.');
        $this->assertDatabaseHas('san_phams', ['id' => $id, 'tonkho' => 7]);
        $this->assertDatabaseCount('chi_tiet_don_hangs', 1);
    }

    public function test_oz_trung_gia_sai_va_anh_vuot_gioi_han_khong_tao_mau(): void
    {
        Storage::fake('public');
        DB::table('san_phams')->insert($this->mau(12));
        $data = $this->mau(12);
        $data['gia'] = 0;
        $data['tonkho'] = -2;
        $data['hinh_anh'] = UploadedFile::fake()->create('anh.jpg', 2050, 'image/jpeg');
        $tao = route('admin.san-pham.create');
        $this->actingAs($this->admin)->from($tao)->post('/admin/san-pham', $data)
            ->assertRedirect($tao)->assertSessionHasErrors(['oz', 'gia', 'tonkho', 'hinh_anh']);
        // Đọc lỗi từ đúng phiên đã gửi biểu mẫu sản phẩm.
        $this->withCookie(session()->getName(), session()->getId());
        $this->get($tao)->assertOk()->assertSee('value="Găng tay 12 oz"', false)
            ->assertSee('Kích thước OZ đã tồn tại.')->assertSee('aria-invalid="true"', false);
        $this->assertDatabaseCount('san_phams', 1);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_them_sua_giu_anh_cu_va_xoa_mau_chua_co_don(): void
    {
        Storage::fake('public');
        $data = $this->mau(10);
        // PNG 1 x 1 để bài kiểm thử không cần cài thêm GD.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $data['hinh_anh'] = UploadedFile::fake()->createWithContent('gang.png', $png);
        $this->actingAs($this->admin)->post('/admin/san-pham', $data)
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.san-pham.index'));
        $sp = DB::table('san_phams')->where('oz', 10)->first();
        $this->assertNotNull($sp);
        $this->assertNotEmpty($sp->hinh_anh);
        Storage::disk('public')->assertExists($sp->hinh_anh);
        $this->put('/admin/san-pham/'.$sp->id, $this->mau(10, 'Xanh', 0))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.san-pham.index'));
        $this->assertDatabaseHas('san_phams', [
            'id' => $sp->id, 'hinh_anh' => $sp->hinh_anh, 'tonkho' => 0, 'mau' => 'Xanh',
        ]);
        $this->get('/admin/san-pham')->assertOk()->assertSee('value="DELETE"', false);
        $this->delete('/admin/san-pham/'.$sp->id)->assertRedirect(route('admin.san-pham.index'));
        $this->assertDatabaseCount('san_phams', 0);
        Storage::disk('public')->assertMissing($sp->hinh_anh);
    }
}
