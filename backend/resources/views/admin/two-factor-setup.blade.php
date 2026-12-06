@extends('admin.two-factor-layout')
@section('body')
    <h1>Vklopi dvostopenjsko prijavo</h1>
    <p>Administracija zahteva kodo iz aplikacije za overjanje (Google Authenticator, 1Password, Microsoft Authenticator …).</p>
    <ol>
        <li>V aplikaciji za overjanje <strong>skeniraj QR kodo</strong>:
            <div class="qr" role="img" aria-label="QR koda za aplikacijo za overjanje">{!! $qrSvg !!}</div>
            Če skeniranje ne gre, dodaj račun z <strong>ročnim vnosom ključa</strong> (vrsta: časovna koda):<br><span class="key">{{ $secret }}</span><br>
            Na telefonu lahko tudi tapneš: <a href="{{ $uri }}">odpri v aplikaciji</a>.</li>
        <li>Spodaj vpiši 6-mestno kodo, ki jo pokaže aplikacija.</li>
    </ol>
    <form method="POST" action="{{ route('admin.two-factor.setup.store') }}">
        @csrf
        <input name="code" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="20" aria-label="Koda">
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button type="submit">Potrdi</button>
    </form>
    <p class="muted">Scan the QR code (or enter the key above) in an authenticator app, then enter its 6-digit code.</p>
@endsection
