{{--
    Account e-mail with a one-time code (M2-10b): e-mail verification or forgotten password,
    in the parent's language (lang/<locale>/auth_mail.php). Rendered once by AuthEmailComposer and
    stored in outbound_emails.html with a PLACEHOLDER instead of the code — OutboundEmailSender
    fills in the code (outbound_emails.secret, encrypted) right before sending.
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
<div style="display:none;max-height:0;overflow:hidden;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F5F2;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border-radius:20px;">
<tr><td style="padding:28px 32px 8px 32px;">
    <img src="{{ $logoUrl }}" width="184" alt="PetPrep" style="display:block;border:0;width:184px;height:auto;">
</td></tr>
<tr><td style="padding:16px 32px 0 32px;font-size:16px;line-height:24px;">
    <p style="margin:0 0 12px 0;">{{ $hello }}</p>
    <p style="margin:0 0 20px 0;">{{ $intro }}</p>
</td></tr>
<tr><td style="padding:0 32px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#DDF6EA;border-radius:16px;">
    <tr><td align="center" style="padding:20px 16px;">
        <div style="font-size:13px;line-height:18px;color:#1A7A55;font-weight:bold;">{{ $codeLabel }}</div>
        <div style="font-size:32px;line-height:40px;font-weight:bold;letter-spacing:8px;margin:6px 0;">{{ $code }}</div>
        <div style="font-size:14px;line-height:20px;color:#5A635D;">{{ $valid }}</div>
    </td></tr>
    </table>
</td></tr>
<tr><td style="padding:24px 32px 0 32px;font-size:14px;line-height:21px;color:#5A635D;">
    <p style="margin:0 0 12px 0;">{{ $ignore }}</p>
    <p style="margin:0 0 12px 0;">{{ $neverShare }}</p>
    <p style="margin:0;color:#121614;">{{ $signoff }}</p>
</td></tr>
<tr><td style="padding:24px 32px 28px 32px;font-size:12px;line-height:18px;color:#5A635D;border-top:1px solid #DDE3DE;">
    <p style="margin:16px 0 0 0;">{{ $footer }}</p>
    <p style="margin:4px 0 0 0;">{{ $company }}</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
