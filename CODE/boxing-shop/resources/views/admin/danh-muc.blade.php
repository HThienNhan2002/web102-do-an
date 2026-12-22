@extends('admin.don-hang.layout')
@section('tieu_de', 'Danh mục và hiển thị sản phẩm')

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/admin-danh-muc.css') }}">
    <div class="dm-admin">
        <div class="hang">
            <a href="{{ route('admin.index') }}">← Trang quản trị</a>
            <a href="{{ url('/') }}#san-pham">Xem cửa hàng ↗</a>
        </div>
        <h1>Danh mục và hiển thị sản phẩm</h1>
        <p class="nho">Phân loại từng mẫu găng và chọn mẫu hiển thị trên cửa hàng. Sửa ảnh, giá và tồn kho tại
            <a href="{{ route('admin.san-pham.index') }}">Quản lý sản phẩm</a>.
        </p>

        <div class="dm-luoi">
            <section aria-labelledby="tieu-de-dm">
                <div class="dm-dau">
                    <h2 id="tieu-de-dm">Danh mục</h2>
                    <span class="dm-dem">{{ $danhMucs->count() }}</span>
                </div>
                @php
                    $tenNhap = old('ten');
                    $dongCu = old('bieu_mau');
                @endphp
                <form class="dm-tao" method="POST" action="{{ route('admin.danh-muc.tao') }}">
                    @csrf
                    <input type="hidden" name="bieu_mau" value="tao">
                    <label for="ten-moi">Tên danh mục mới</label>
                    <input type="text" id="ten-moi" name="ten" required minlength="2" maxlength="60"
                           value="{{ $dongCu === 'tao' && is_string($tenNhap) ? $tenNhap : '' }}"
                           placeholder="Ví dụ, Găng tập luyện" autocomplete="off">
                    <button type="submit">Tạo mới</button>
                </form>
                @forelse ($danhMucs as $dm)
                    @php
                        $dem = $soMau->get($dm->id, 0);
                        $suaTen = $dongCu === 'ten-'.$dm->id;
                    @endphp
                    <details class="dm-dong" @if ($suaTen) open @endif>
                        <summary>
                            <span class="dm-tom-tat">
                                <strong>{{ $dm->ten }}</strong>
                                <small>{{ $dem }} mẫu</small>
                            </span>
                            <span class="dm-sua">Sửa</span>
                        </summary>
                        <div class="dm-mo">
                            <form method="POST" class="dm-doi" action="{{ route('admin.danh-muc.doi-ten', $dm->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="bieu_mau" value="ten-{{ $dm->id }}">
                                <label for="ten-{{ $dm->id }}">Tên danh mục</label>
                                <input id="ten-{{ $dm->id }}" type="text" name="ten" required minlength="2" maxlength="60"
                                       value="{{ $suaTen && is_string($tenNhap) ? $tenNhap : $dm->ten }}">
                                <button type="submit">Đổi tên</button>
                            </form>
                            @if ($dem > 0)
                                <p class="nho">Chuyển hết {{ $dem }} mẫu sang danh mục khác hoặc bỏ phân loại trước khi xóa.</p>
                            @else
                                <form method="POST" action="{{ route('admin.danh-muc.xoa', $dm->id) }}"
                                      onsubmit="return confirm('Xóa danh mục trống này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="dm-xoa" type="submit">Xóa danh mục trống</button>
                                </form>
                            @endif
                        </div>
                    </details>
                @empty
                    <p class="nho dm-trong">Chưa có danh mục. Tạo danh mục đầu tiên để nhóm các mẫu găng.</p>
                @endforelse
                <p class="nho dm-ghi-chu">Bộ lọc của khách chỉ hiện danh mục có ít nhất một mẫu đang bán, kể cả mẫu đã hết hàng.</p>
            </section>

            <section aria-labelledby="tieu-de-mau">
                <div class="dm-dau">
                    <h2 id="tieu-de-mau">Mẫu găng</h2>
                    <span class="dm-dem">{{ $cacMau->count() }}</span>
                </div>
                <p class="nho dm-huong-dan">Chọn một mẫu để sửa. Mỗi lần lưu chỉ cập nhật mẫu đó.</p>
                @forelse ($cacMau as $mau)
                    @php
                        $suaMau = $dongCu === 'mau-'.$mau->id;
                        $ma = $suaMau ? old('danh_muc_id') : $mau->danh_muc_id;
                        $ma = is_numeric($ma) ? (int) $ma : null;
                        $moTa = $suaMau ? old('mo_ta') : $mau->mo_ta;
                        $dangBan = $suaMau ? old('dang_ban', $mau->dang_ban) : $mau->dang_ban;
                    @endphp
                    <details class="dm-dong dm-san-pham" @if ($suaMau) open @endif>
                        <summary>
                            <span class="dm-anh">
                                @if ($mau->hinh_anh)
                                    <img src="{{ asset('storage/'.$mau->hinh_anh) }}" alt="" width="58" height="58" loading="lazy">
                                @else
                                    {{ $mau->oz }} oz
                                @endif
                            </span>
                            <span class="dm-tom-tat">
                                <strong>{{ $mau->ten }}</strong>
                                <small>{{ $mau->ten_danh_muc ?? 'Chưa phân loại' }}</small>
                                <small>{{ $mau->mau }} · Còn {{ $mau->tonkho }} đôi</small>
                            </span>
                            <span class="nhan {{ $mau->dang_ban ? 'hoan_thanh' : 'da_huy' }}">
                                {{ $mau->dang_ban ? 'Đang bán' : 'Tạm ẩn' }}
                            </span>
                            <span class="dm-sua">Sửa</span>
                        </summary>
                        <form method="POST" class="dm-bieu-mau dm-mo" action="{{ route('admin.danh-muc.san-pham', $mau->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="bieu_mau" value="mau-{{ $mau->id }}">
                            <label>Danh mục
                                <select name="danh_muc_id">
                                    <option value="" @selected($ma === null)>Chưa phân loại</option>
                                    @foreach ($danhMucs as $dm)
                                        <option value="{{ $dm->id }}" @selected($ma === (int) $dm->id)>{{ $dm->ten }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Trạng thái
                                <select name="dang_ban" required>
                                    <option value="1" @selected((bool) $dangBan)>Đang bán</option>
                                    <option value="0" @selected(!(bool) $dangBan)>Tạm ẩn</option>
                                </select>
                            </label>
                            <label class="dm-rong">Mô tả sản phẩm
                                <textarea name="mo_ta" maxlength="1000" rows="3" aria-describedby="goi-y-{{ $mau->id }}"
                                          placeholder="Nhập mô tả cho trang chi tiết">{{ is_string($moTa) ? $moTa : '' }}</textarea>
                            </label>
                            <p class="dm-rong nho" id="goi-y-{{ $mau->id }}">Tối đa 1.000 ký tự. Để trống để dùng mô tả theo màu và số oz. Mẫu tạm ẩn sẽ ngừng nhận đơn mới và vẫn có trong lịch sử đơn hàng.</p>
                            <div class="dm-rong hang">
                                @if ($mau->dang_ban)
                                    <a href="{{ url('/gang-tay-'.$mau->oz.'-oz') }}">Xem trang chi tiết</a>
                                @endif
                                <button type="submit" aria-label="Lưu thay đổi cho {{ $mau->ten }}">Lưu thay đổi</button>
                            </div>
                        </form>
                    </details>
                @empty
                    <p class="nho dm-trong">Chưa có mẫu găng. <a href="{{ route('admin.san-pham.index') }}">Mở quản lý sản phẩm</a></p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
