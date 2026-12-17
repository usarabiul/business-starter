<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') - {{general()->title}}</title>
</head>
<body style="margin:0;padding:0;background:#f1f3f6;font-family:Arial,Helvetica,sans-serif;color:#333;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f3f6;padding:30px 10px;">
<tr>
<td align="center">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:6px;overflow:hidden;">
        <tr>
            <td align="center" style="padding:25px 20px;border-bottom:1px solid #eeeeee;">
                <a href="{{route('index')}}" target="_blank">
                    @php
                    //Logo attach inside mail (work on localhost and all mail apps)
                    $logoPath =public_path(general()->logo());
                    $logoSrc =isset($message) && is_file($logoPath) ? $message->embed($logoPath) : asset(general()->logo());
                    @endphp
                    <img src="{{$logoSrc}}" alt="{{general()->title}}" style="max-width:180px;max-height:70px;">
                </a>
            </td>
        </tr>
        <tr>
            <td style="padding:30px 30px 20px;font-size:15px;line-height:24px;">
                @yield('content')
            </td>
        </tr>
        <tr>
            <td style="padding:20px 30px;background:#fafafa;border-top:1px solid #eeeeee;font-size:13px;line-height:20px;color:#777;">
                <strong>{{general()->title}}</strong><br>
                @if(general()->address_one){!!general()->address_one!!}<br>@endif
                @if(general()->email)Email: {{general()->email}}<br>@endif
                @if(general()->mobile)Mobile: {{general()->mobile}}<br>@endif
                <a href="{{route('index')}}" target="_blank" style="color:#777;">{{route('index')}}</a>
            </td>
        </tr>
    </table>
    <p style="font-size:12px;color:#999;margin:15px 0 0;">{{general()->copyright_text}}</p>
</td>
</tr>
</table>
</body>
</html>
