{{-- One template for every store email: Arabic, right to left, with the logo (docs/14-egypt.md, part 4). --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:Tahoma,Arial,sans-serif;color:#0f172a;direction:rtl;text-align:right">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc">
        <tr>
            <td align="center" style="padding:24px 12px">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px">
                    <tr>
                        <td style="padding:24px 24px 8px;text-align:center">
                            <img src="{{ asset('brand/logo.png') }}" alt="{{ __('store.name') }}" height="48" style="height:48px;width:auto;border:0">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 24px 24px;font-size:16px;line-height:1.8">
                            <h1 style="font-size:20px;margin:0 0 12px">{{ $title }}</h1>
                            @foreach ($lines as $line)
                                <p style="margin:0 0 12px">{{ $line }}</p>
                            @endforeach
                            @if ($url)
                                <p style="margin:20px 0 0;text-align:center">
                                    <a href="{{ $url }}" style="display:inline-block;background:#0f172a;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold">{{ $button ?? __('mail.open') }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px;border-top:1px solid #eee;font-size:13px;color:#777;text-align:center">
                            {{ __('mail.footer') }}<br>
                            <a href="{{ url('/') }}" style="color:#777">{{ parse_url(url('/'), PHP_URL_HOST) }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
