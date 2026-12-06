@extends('admin.two-factor-layout')
@section('body')
    <h1>Dvostopenjska prijava je vklopljena</h1>
    <p><strong>Shrani te rezervne kode</strong> (npr. v 1Password). Vsaka deluje enkrat, če izgubiš telefon. Ne bodo več prikazane.</p>
    <ul class="codes">
        @foreach ($codes as $code)
            <li><code>{{ $code }}</code></li>
        @endforeach
    </ul>
    <a class="btn" href="{{ $next }}">Shranil sem kode — naprej v administracijo</a>
    <p class="muted">Recovery codes: each works once. They are not shown again.</p>
@endsection
