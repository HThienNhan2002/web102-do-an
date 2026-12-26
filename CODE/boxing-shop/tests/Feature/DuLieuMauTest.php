<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\GiaThanhVien;
use App\Support\MaGiamGia;
use App\Support\ThanhToan;
use App\Support\TrungBay;
use Database\Seeders\DuLieuMauSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DuLieuMauTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
            'cache.default' => 'array', 'session.driver' => 'array',
            'thanh_toan.phi_giao_hang' => 30000,
        ]);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Storage::fake('public');
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertExitCode(0);
    }

    public function test_ban_moi_co_du_anh_danh_muc_va_hai_vai_tro(): void
    {
        $this->seed(DuLieuMauSeeder::class);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('don_hangs', 0);
        $this->assertCount(2, TrungBay::danhMucCongKhai());
        $mau = TrungBay::dangBan()->orderBy('oz')->get();
        $this->assertSame([10, 12, 14, 16], $mau->pluck('oz')->map(fn ($oz) => (int) $oz)->all());
        foreach ($mau as $sp) {
            $this->assertSame($sp->oz <= 12 ? 'Găng 10–12 oz' : 'Găng 14–16 oz', $sp->ten_danh_muc);
            Storage::disk('public')->assertExists($sp->hinh_anh);
            $this->assertSame(
                file_get_contents(dirname(base_path(), 2).'/DATA/sample-data/anh/'.basename($sp->hinh_anh)),
                Storage::disk('public')->get($sp->hinh_anh)
            );
        }
        $this->get('/')->assertOk()->assertSee('Găng tay boxing 12 oz');
        $this->actingAs(User::where('email', 'khach@example.test')->firstOrFail())->get('/admin')->assertForbidden();
        $this->actingAs(User::where('email', 'quantri@example.test')->firstOrFail())->get('/admin')->assertOk();
    }

    public function test_gia_gang_12_oz_theo_tung_vai_tro_va_ma_box49(): void
    {
        $this->seed(DuLieuMauSeeder::class);
        $sp = TrungBay::dangBan()->where('oz', 12)->firstOrFail();
        $khach = User::where('email', 'khach@example.test')->firstOrFail();
        $admin = User::where('email', 'quantri@example.test')->firstOrFail();
        $this->assertSame(450000, GiaThanhVien::cho(null)->donGia($sp->gia));
        $this->assertSame(450000, GiaThanhVien::cho($admin)->donGia($sp->gia));
        $this->assertSame(405000, GiaThanhVien::cho($khach)->donGia($sp->gia));
        $gio = GiaThanhVien::cho($khach)->tinhGio([$sp], [$sp->id => 2]);
        $tien = ThanhToan::tinh(MaGiamGia::tinh($gio, 'BOX49', false));
        $this->assertNull($tien['loiMa']);
        $this->assertSame(790000, $tien['canTra']);
    }

    public function test_nap_lai_giu_nguyen_ton_kho_uu_dai_tai_khoan_va_anh(): void
    {
        $this->seed(DuLieuMauSeeder::class);
        DB::table('san_phams')->where('oz', 12)->update(['tonkho' => 3]);
        DB::table('gia_thanh_vien')->where('id', 1)->update(['phan_tram' => 7]);
        $truoc = DB::table('users')->orderBy('id')->pluck('password')->all();
        $this->seed(DuLieuMauSeeder::class);
        $this->assertDatabaseCount('san_phams', 4);
        $this->assertDatabaseHas('san_phams', ['oz' => 12, 'tonkho' => 3]);
        $this->assertDatabaseCount('ma_giam_gias', 2);
        $this->assertSame(7, GiaThanhVien::mucGiam());
        $this->assertSame($truoc, DB::table('users')->orderBy('id')->pluck('password')->all());
        $this->assertCount(4, Storage::disk('public')->allFiles('san-pham/demo'));
    }
}
