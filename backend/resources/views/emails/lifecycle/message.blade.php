{{--
    Service e-mail to a parent (M6-S20): trial ending / ended, nobody cared for the pet, challenge
    finished. Rendered once by LifecycleEmailComposer (lang/<locale>/lifecycle_mail.php).
    CGP v2: graphite #121614, fog #F3F5F2, mint text #1A7A55, muted #5A635D.
--}}
<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#F3F5F2;font-family:Helvetica,Arial,sans-serif;color:#121614;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F5F2;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border-radius:20px;">
<tr><td style="padding:28px 32px 8px 32px;">
    <img src="{{ $logoUrl }}" width="184" alt="PetPrep" style="display:block;border:0;width:184px;height:auto;">
</td></tr>
<tr><td style="padding:16px 32px 0 32px;font-size:16px;line-height:24px;">
    <p style="margin:0 0 12px 0;">{{ $hello }}</p>
    <p style="margin:0 0 20px 0;">{{ $first }}</p>
</td></tr>
@if ($facts !== [])
<tr><td style="padding:0 32px 20px 32px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#DDF6EA;border-radius:16px;">
@foreach ($facts as $fact)
    <tr><td style="padding:{{ $loop->first ? '18px' : '6px' }} 20px {{ $loop->last ? '18px' : '6px' }} 20px;">
        <div style="font-size:13px;line-height:18px;color:#1A7A55;font-weight:bold;">{{ $fact['label'] }}</div>
        <div style="font-size:20px;line-height:28px;font-weight:bold;">{{ $fact['value'] }}</div>
    </td></tr>
@endforeach
    </table>
</td></tr>
@endif
<tr><td style="padding:0 32px;font-size:16px;line-height:24px;">
    <p style="margin:0 0 20px 0;">{{ $second }}</p>
    <p style="margin:0;">{{ $signoff }}</p>
</td></tr>
<tr><td style="padding:24px 32px 28px 32px;font-size:12px;line-height:18px;color:#5A635D;">
    <p style="margin:0;border-top:1px solid #DDE3DE;padding-top:16px;">{{ $footer }}</p>
    <p style="margin:4px 0 0 0;"><a href="{{ $optOutUrl }}" style="color:#1A7A55;">{{ $optOut }}</a></p>
    <p style="margin:4px 0 0 0;">{{ $company }}</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
