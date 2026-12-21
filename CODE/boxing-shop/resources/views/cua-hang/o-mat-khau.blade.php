<div class="tk-truong">
    <label for="tk-{{ $truong }}">{{ $nhan }}</label>
    <div class="tk-mat-khau" data-tk-mat-khau>
        <input type="password" id="tk-{{ $truong }}" name="{{ $truong }}" required
               autocomplete="{{ $dangKy ? 'new-password' : 'current-password' }}"
               @if ($dangKy) minlength="8" @endif
               @if ($errors->has($truong)) aria-invalid="true" aria-describedby="tk-loi" @endif>
        <button type="button" class="tk-hien" data-tk-hien hidden
                aria-controls="tk-{{ $truong }}"
                aria-label="{{ $truong === 'password' ? 'Hiện mật khẩu' : 'Hiện mật khẩu nhập lại' }}">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="tk-gach" d="M3 3l18 18"/>
            </svg>
        </button>
    </div>
    @if ($dangKy && $truong === 'password')
        <p class="tk-goi-y">Dùng ít nhất 8 ký tự.</p>
    @endif
</div>
