<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('tieu_de') · Boxing Shop</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 16px/1.5 system-ui, sans-serif; color: #1a2330; background: #f5f6f8; }
        main, nav { width: min(100% - 32px, 1060px); margin: auto; }
        main { padding: 26px 0 48px; }
        header { background: #171c24; color: white; }
        nav, .hang, form { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        nav, .hang { justify-content: space-between; }
        nav { padding: 16px 0; }
        nav strong { border-left: 5px solid #f05043; padding-left: 10px; }
        nav a { color: white; }
        h1 { font-size: clamp(24px, 4vw, 32px); margin: 8px 0 16px; }
        h2 { font-size: 18px; margin: 0 0 12px; }
        p { margin: 6px 0; overflow-wrap: anywhere; }
        a { color: #184e8d; text-underline-offset: 3px; }
        form { margin: 8px 0; }
        select, button { font: inherit; padding: 8px 12px; border: 1px solid #adb7c5;
            background: white; border-radius: 6px; color: inherit; max-width: 100%; }
        button { cursor: pointer; color: white; background: #9b2520; border-color: #9b2520; font-weight: 600; }
        button:hover { background: #7b1712; }
        section, .bang { margin: 16px 0; border: 1px solid #dce1e8; background: white; border-radius: 10px; }
        section { padding: 20px; }
        .bang { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; text-align: left; font-variant-numeric: tabular-nums; }
        th, td { padding: 14px; border-bottom: 1px solid #e5e8ec; }
        thead, tfoot { background: #edf0f4; }
        .so { text-align: right; white-space: nowrap; }
        .nhan { display: inline-block; border-radius: 6px; background: #eef0f4; padding: 3px 9px;
            white-space: nowrap; font-size: 14px; font-weight: 600; }
        .cho_xac_nhan { background: #fff1ce; color: #804407; }
        .da_xac_nhan { background: #e2edff; color: #193d85; }
        .dang_giao { background: #eee8fc; color: #58348b; }
        .hoan_thanh, .thanh-cong { background: #dcf6ea; color: #096144; }
        .da_huy, .loi { background: #ffe5e3; color: #8b1a1a; }
        .thanh-cong, .loi { padding: 12px; border-radius: 6px; }
        .nho { font-size: 14px; color: #4c5665; }
        @media (max-width: 670px) {
            .danh-sach thead { position: absolute; clip-path: inset(50%); width: 1px; height: 1px; }
            .danh-sach, .danh-sach tbody, .danh-sach tr { display: block; }
            .danh-sach tr { padding: 10px 14px; border-bottom: 1px solid #dce1e8; }
            .danh-sach td { display: flex; flex-wrap: wrap; justify-content: space-between;
                gap: 6px; padding: 5px 0; border: 0; overflow-wrap: anywhere; }
            .danh-sach td[data-nhan]::before { content: attr(data-nhan); color: #4c5665; }
            .chi-tiet th, .chi-tiet td { padding: 10px; font-size: 14px; }
            section { padding: 14px; }
        }
    </style>
</head>
<body>
<header>
    <nav>
        <strong>Boxing Shop</strong>
        <a href="{{ url('/admin') }}">Trang quản trị</a>
    </nav>
</header>
<main>
    @if (session('thong_bao'))
        <p class="thanh-cong" role="status">{{ session('thong_bao') }}</p>
    @endif
    @if ($errors->any())
        <p class="loi" role="alert">{{ $errors->first() }}</p>
    @endif
    @yield('noi_dung')
</main>
</body>
</html>
