{{-- Chỉ tải hai tệp này ở trang chi tiết và giỏ hàng. --}}
<link rel="stylesheet" href="{{ asset('boxing/mua-hang.css') }}">
<script src="{{ asset('boxing/mua-hang.js') }}" defer></script>

<nav class="mh-duong-dan" aria-label="Vị trí hiện tại">
    <a href="{{ url('/') }}">Trang chủ</a>
    @if (isset($tenMau))
        <a href="{{ url('/') }}#san-pham">Sản phẩm</a>
        <span aria-current="page">{{ $tenMau }}</span>
    @else
        <span aria-current="page">Giỏ hàng</span>
    @endif
</nav>
@if ($errors->any() || session('loi'))
    <p role="alert" class="loi">{{ $errors->first() ?: session('loi') }}</p>
@endif
