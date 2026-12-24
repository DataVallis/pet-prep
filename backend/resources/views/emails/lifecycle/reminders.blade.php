{{-- Opt-out page of the parents' service e-mails (M6-S20, EmailRemindersController). No account data. --}}
@php($t = fn (string $key): string => (string) trans('lifecycle_mail.page.'.$key, [], $locale))
<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>PetPrep</title>
</head>
<body style="margin:0;background:#F3F5F2;font-family:Helvetica,Arial,sans-serif;color:#121614;">
<main style="max-width:480px;margin:0 auto;padding:48px 20px;">
<div style="background:#FFFFFF;border-radius:20px;padding:32px;">
    <h1 style="font-size:24px;line-height:32px;margin:0 0 12px 0;">{{ $t($off ? 'off_title' : 'title') }}</h1>
    <p style="font-size:16px;line-height:24px;margin:0 0 24px 0;">{{ $t($off ? 'off_text' : 'text') }}</p>
    <form method="post">
        <input type="hidden" name="reminders" value="{{ $off ? 'on' : 'off' }}">
        <button type="submit" style="font:inherit;font-weight:bold;min-height:48px;padding:12px 20px;border-radius:14px;cursor:pointer;{{ $off ? 'background:#FFFFFF;color:#121614;border:1px solid #5A635D;' : 'background:#121614;color:#FFFFFF;border:0;' }}">{{ $t($off ? 'turn_on' : 'turn_off') }}</button>
    </form>
</div>
</main>
</body>
</html>
