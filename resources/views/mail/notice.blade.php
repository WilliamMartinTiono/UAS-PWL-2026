<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#eff3f2;font-family:Segoe UI,Arial,sans-serif;color:#10312d">
<div style="max-width:480px;margin:auto;background:#fff;padding:28px;border-radius:16px">
    <h1 style="font-size:20px;margin:0 0 16px">{{ $title }}</h1>
    @foreach ($lines as $line)<p style="margin:0 0 10px;line-height:1.5">{{ $line }}</p>@endforeach
    @if ($code)<p style="margin:20px 0;padding:14px;background:#f0e2c2;border-radius:10px;font-size:28px;font-weight:bold;letter-spacing:6px;text-align:center">{{ $code }}</p>@endif
    @if ($url)<p style="margin:20px 0 0"><a href="{{ $url }}" style="display:inline-block;background:#10312d;border-radius:8px;color:#fff;padding:11px 18px;text-decoration:none">{{ $button }}</a></p>@endif
</div>
</body>
</html>
