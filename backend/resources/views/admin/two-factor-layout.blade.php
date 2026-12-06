<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>PetPrep Admin — 2FA</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f4f5; color: #18181b; margin: 0; }
        main { max-width: 440px; margin: 8vh auto; background: #fff; border-radius: 12px; padding: 28px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        h1 { font-size: 20px; margin: 0 0 12px; }
        p, li { line-height: 1.5; font-size: 15px; }
        code, .key { font-family: ui-monospace, monospace; font-size: 17px; background: #f4f4f5; padding: 6px 8px; border-radius: 6px; display: inline-block; word-break: break-all; }
        .qr { margin: 10px 0 12px; } .qr svg { width: 220px; height: 220px; background: #fff; padding: 8px; border-radius: 8px; }
        input { width: 100%; box-sizing: border-box; font-size: 22px; letter-spacing: 4px; padding: 10px; border: 1px solid #d4d4d8; border-radius: 8px; margin: 8px 0; }
        button, .btn { background: #d97706; color: #fff; border: 0; border-radius: 8px; padding: 12px 16px; font-size: 16px; width: 100%; cursor: pointer; text-decoration: none; display: block; text-align: center; box-sizing: border-box; }
        .error { color: #b91c1c; }
        .muted { color: #71717a; font-size: 13px; }
        ul.codes { columns: 2; padding-left: 18px; }
    </style>
</head>
<body><main>@yield('body')</main></body>
</html>
