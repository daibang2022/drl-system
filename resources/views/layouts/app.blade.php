<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title','ĐRL')</title>
  @stack('styles')
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f6f7f9;margin:0}
    .container{max-width:800px;margin:40px auto;background:#fff;border-radius:8px;padding:24px;box-shadow:0 4px 16px rgba(0,0,0,.06)}
    .btn{display:inline-block;background:#2563eb;color:#fff;border:none;border-radius:6px;padding:10px 14px;text-decoration:none}
    .btn.secondary{background:#64748b}
    .alert{padding:10px 12px;border-radius:6px;margin:12px 0}
    .alert.ok{background:#ecfdf5;color:#065f46}
    .alert.err{background:#fef2f2;color:#991b1b}
    .field{margin:12px 0}
    textarea,input[type=radio]{font:inherit}
  </style>
</head>
<body>
  @hasSection('full')
    {{-- Chế độ full-width: trang tự chịu trách nhiệm layout --}}
    @yield('full')
  @else
    {{-- Chế độ mặc định: nội dung trong container --}}
    <div class="container">
      @if (session('ok'))
        <div class="alert ok">{{ session('ok') }}</div>
      @endif
      @if ($errors->any())
        <div class="alert err">{{ $errors->first() }}</div>
      @endif

      @yield('content')
    </div>
  @endif
</body>
</html>
