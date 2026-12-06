@extends('admin.two-factor-layout')
@section('body')
    <h1>Koda za prijavo</h1>
    <p>Vpiši 6-mestno kodo iz aplikacije za overjanje — ali eno od rezervnih kod.</p>
    <form method="POST" action="{{ route('admin.two-factor.challenge.store') }}">
        @csrf
        <input name="code" autocomplete="one-time-code" autofocus required maxlength="20" aria-label="Koda">
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button type="submit">Prijava</button>
    </form>
    <p class="muted">Enter the code from your authenticator app, or a recovery code.</p>
@endsection
