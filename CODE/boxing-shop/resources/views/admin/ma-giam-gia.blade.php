@extends('admin.don-hang.layout')
@section('tieu_de', 'Mã giảm giá')

@section('noi_dung')
    <style>
        .mg-admin { font-variant-numeric:tabular-nums }
        .mg-admin h1 { margin-bottom:4px }
        .mg-admin .mg-dau { margin:24px 0 12px }
        .mg-admin .mg-dau h2 { margin:0 }
        .mg-admin form { display:grid; grid-template-columns:1fr 1fr 1fr .75fr; align-items:start; gap:16px; margin:15px 0 0 }
        .mg-admin label { font-size:14px; font-weight:600; min-width:0 }
        .mg-admin input,.mg-admin select { display:block; margin:6px 0 0; width:100%; min-width:0; border:1px solid #afb8c4; border-radius:7px; padding:10px; height:45px; font:400 16px system-ui,sans-serif; background:white; color:#18212b }
        .mg-admin input[name=ma] { text-transform:uppercase }
        .mg-admin .mg-chan { grid-column:1/-1; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px }
        .mg-admin [aria-invalid] { border-color:#ac211a }
        .mg-admin :focus-visible { outline:3px solid #2976be; outline-offset:3px }
        .mg-admin .ma-chu { letter-spacing:.04em; font-weight:700; overflow-wrap:anywhere }
        .mg-admin tr.dang-sua { background:#fff7e7 }
        .mg-admin section { scroll-margin:30px }
        @media (max-width:860px) { .mg-admin form { grid-template-columns:1fr 1fr } }
        @media (max-width:500px) {
            .mg-admin form { grid-template-columns:1fr }
            .mg-admin .mg-chan button { width:100% }
            .mg-admin td { min-width:0 }
            .mg-admin .ma-chu { max-width:72%; text-align:right }
        }
    </style>
    <div class="mg-admin">
        <a href="{{ route('admin.index') }}">← Trang quản trị</a>
        <h1>Mã giảm giá</h1>
        <p class="nho">Mỗi đơn dùng một mã. Khách vãng lai và thành viên được giảm một khoản cố định sau khi tính giá thành viên.</p>
        <section id="bieu-mau">
            <div class="hang">
                <h2>{{ $dangSua ? 'Sửa mã '.$dangSua->ma : 'Tạo mã mới' }}</h2>
                @if ($dangSua)
                    <a href="{{ route('admin.ma-giam-gia.index') }}">Hủy chỉnh sửa</a>
                @endif
            </div>
            <p class="nho" id="goi-y">Nhập tiền bằng chữ số, ví dụ 50000. Đổi hoặc tắt mã sẽ giữ nguyên các đơn đã đặt.</p>
            @php
                $ma = old('ma', $dangSua?->ma ?? '');
                $giam = old('so_tien', $dangSua?->so_tien ?? '');
                $nguong = old('toi_thieu', $dangSua?->toi_thieu ?? '');
                $bat = old('hoat_dong', $dangSua?->hoat_dong ?? 1);
            @endphp
            <form action="{{ $dangSua ? route('admin.ma-giam-gia.cap-nhat', $dangSua->id) : route('admin.ma-giam-gia.tao') }}"
                  method="POST" aria-describedby="goi-y">
                @csrf
                @if ($dangSua)
                    @method('PATCH')
                @endif
                <label>Mã giảm giá
                    <input name="ma" required maxlength="20" minlength="3" autocomplete="off" spellcheck="false"
                           placeholder="VD BOX50" value="{{ is_string($ma) ? $ma : '' }}"
                           @error('ma') aria-invalid="true" @enderror>
                </label>
                <label>Tiền giảm (đ)
                    <input type="number" name="so_tien" inputmode="numeric" min="1" max="999999999" step="1" required
                           value="{{ is_numeric($giam) ? $giam : '' }}" @error('so_tien') aria-invalid="true" @enderror>
                </label>
                <label>Đơn tối thiểu (đ)
                    <input type="number" name="toi_thieu" inputmode="numeric" min="2" max="1000000000" step="1" required
                           value="{{ is_numeric($nguong) ? $nguong : '' }}" @error('toi_thieu') aria-invalid="true" @enderror>
                </label>
                <label>Trạng thái
                    <select name="hoat_dong" required @error('hoat_dong') aria-invalid="true" @enderror>
                        <option value="1" @selected((bool) $bat)>Đang bật</option>
                        <option value="0" @selected(!$bat)>Đã tắt</option>
                    </select>
                </label>
                <div class="mg-chan">
                    <span class="nho">Dùng 3–20 ký tự A–Z, 0–9, gạch nối hoặc gạch dưới. Bắt đầu bằng chữ hoặc số.</span>
                    <button type="submit">{{ $dangSua ? 'Lưu thay đổi' : 'Tạo mã' }}</button>
                </div>
            </form>
        </section>

        <div class="hang mg-dau">
            <h2>Danh sách mã</h2>
            <span class="nho">{{ $danhSach->count() }} mã</span>
        </div>
        <div class="bang">
            <table class="danh-sach" aria-label="Danh sách mã giảm giá">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th class="so">Tiền giảm</th>
                        <th class="so">Đơn tối thiểu</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($danhSach as $dong)
                        <tr @class(['dang-sua' => $dangSua?->id === $dong->id])>
                            <td data-nhan="Mã"><span class="ma-chu">{{ $dong->ma }}</span></td>
                            <td data-nhan="Tiền giảm" class="so">{{ number_format($dong->so_tien, 0, ',', '.') }} đ</td>
                            <td data-nhan="Đơn tối thiểu" class="so">{{ number_format($dong->toi_thieu, 0, ',', '.') }} đ</td>
                            <td data-nhan="Trạng thái">
                                <span class="nhan {{ $dong->hoat_dong ? 'hoan_thanh' : 'da_huy' }}">
                                    {{ $dong->hoat_dong ? 'Đang bật' : 'Đã tắt' }}
                                </span>
                            </td>
                            <td data-nhan="Thao tác">
                                <a aria-label="Sửa mã {{ $dong->ma }}" href="{{ route('admin.ma-giam-gia.index', ['sua' => $dong->id]) }}#bieu-mau">Chỉnh sửa</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Chưa có mã giảm giá.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
