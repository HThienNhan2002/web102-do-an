@extends('cua-hang.khung')
@section('tieu_de', 'Hồ sơ của tôi')

@section('noi_dung')
    <link rel="stylesheet" href="{{ asset('boxing/don-hang.css') }}">
    <link rel="stylesheet" href="{{ asset('boxing/ho-so.css') }}">
    <script src="{{ asset('boxing/ho-so.js') }}" defer></script>

    @php
        $ten = old('name', $hoSo->name);
        $email = old('email', $hoSo->email);
        $dienThoai = old('dien_thoai', $hoSo->dien_thoai);
        $diaChi = old('dia_chi', $hoSo->dia_chi);
    @endphp

    <div class="khung dh hs">
        <nav class="dh-duong-dan" aria-label="Vị trí hiện tại">
            <a href="{{ url('/') }}">Trang chủ</a>
            <span aria-current="page">Hồ sơ của tôi</span>
        </nav>
        <div class="dh-hang hs-dau">
            <h1>Hồ sơ của tôi</h1>
            <a class="hs-lich-su" href="{{ url('/lich-su-don-hang') }}">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 3h14v18l-3.5-2-3.5 2-3.5-2L5 21ZM9 8h6M9 12h5"/>
                </svg>
                Lịch sử đơn hàng
            </a>
        </div>

        @if ($errors->any())
            <p class="loi" role="alert">Chưa lưu hồ sơ. Vui lòng kiểm tra các ô được đánh dấu bên dưới.</p>
        @endif

        <form action="{{ route('ho-so.cap-nhat') }}" method="POST" data-hs-form>
            @csrf
            @method('PATCH')
            <div class="hs-luoi">
                <section aria-labelledby="hs-tai-khoan">
                    <h2 id="hs-tai-khoan">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="7" r="4"/><path d="M4 21v-1a8 6 0 0 1 16 0v1"/>
                        </svg>
                        Thông tin tài khoản
                    </h2>
                    <div class="dh-truong">
                        <label for="hs-ten">Họ và tên</label>
                        <input id="hs-ten" type="text" name="name" autocomplete="name" maxlength="100" required
                               value="{{ is_string($ten) ? $ten : '' }}"
                               @error('name') aria-invalid="true" aria-describedby="hs-loi-ten" @enderror>
                        @error('name')
                            <p id="hs-loi-ten" class="dh-loi">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="dh-truong">
                        <label for="hs-email">Email đăng nhập</label>
                        <input id="hs-email" type="email" name="email" autocomplete="username" maxlength="255" required
                               autocapitalize="none" spellcheck="false" data-email-goc="{{ $hoSo->email }}"
                               value="{{ is_string($email) ? $email : '' }}"
                               aria-describedby="hs-goi-y-email{{ $errors->has('email') ? ' hs-loi-email' : '' }}"
                               @error('email') aria-invalid="true" @enderror>
                        @error('email')
                            <p id="hs-loi-email" class="dh-loi">{{ $message }}</p>
                        @enderror
                        <p class="dh-phu" id="hs-goi-y-email">Chỉ cần nhập mật khẩu khi đổi email.</p>
                    </div>

                    <div class="dh-truong" data-hs-xac-nhan>
                        <label for="hs-mat-khau">Mật khẩu hiện tại</label>
                        <input id="hs-mat-khau" type="password" name="current_password" autocomplete="current-password"
                               @error('current_password') aria-invalid="true" aria-describedby="hs-loi-mat-khau" @enderror>
                        @error('current_password')
                            <p id="hs-loi-mat-khau" class="dh-loi">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <section aria-labelledby="hs-giao-hang">
                    <h2 id="hs-giao-hang">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 10c0 5.5-8 12-8 12S4 15.5 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.7"/>
                        </svg>
                        Thông tin giao hàng
                    </h2>
                    <div class="dh-truong">
                        <label for="hs-dien-thoai">Số điện thoại <span>Không bắt buộc</span></label>
                        <input id="hs-dien-thoai" type="tel" name="dien_thoai" inputmode="numeric"
                               autocomplete="shipping tel-national" pattern="[0-9]{10}" title="Nhập đúng 10 chữ số liền nhau"
                               placeholder="Nhập 10 chữ số" value="{{ is_string($dienThoai) ? $dienThoai : '' }}"
                               @error('dien_thoai') aria-invalid="true" aria-describedby="hs-loi-dien-thoai" @enderror>
                        @error('dien_thoai')
                            <p id="hs-loi-dien-thoai" class="dh-loi">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="dh-truong">
                        <label for="hs-dia-chi">Địa chỉ nhận hàng <span>Không bắt buộc</span></label>
                        <textarea id="hs-dia-chi" name="dia_chi" rows="3" maxlength="255" autocomplete="shipping street-address"
                                  placeholder="Số nhà, đường hoặc ấp, phường/xã, tỉnh/thành phố"
                                  @error('dia_chi') aria-invalid="true" aria-describedby="hs-loi-dia-chi" @enderror>{{ is_string($diaChi) ? $diaChi : '' }}</textarea>
                        @error('dia_chi')
                            <p id="hs-loi-dia-chi" class="dh-loi">{{ $message }}</p>
                        @enderror
                    </div>
                    <p class="hs-goi-y dh-phu">Thông tin đã lưu sẽ được điền sẵn khi bạn đặt hàng.</p>
                </section>
            </div>

            <div class="hs-nut">
                <a href="{{ route('ho-so.edit') }}">Bỏ thay đổi</a>
                <button class="nut nut-do" type="submit">
                    Lưu thay đổi
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m4 12 5 5L20 6"/></svg>
                </button>
            </div>
        </form>
    </div>
@endsection
