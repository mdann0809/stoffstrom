<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#00496d">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=6">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}?v=6">
    <title>{{ config('stoffstrom.testsystem') ? 'TEST · ' : '' }}Anmelden · Stoffstrom</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    @if (config('stoffstrom.testsystem'))
        <div class="testsystem-balken" role="note">TESTSYSTEM – hier wird nur ausprobiert, nichts davon gilt im echten Betrieb</div>
    @endif
    <main class="login-seite">
        <div class="login-karte">
            <img class="login-logo" src="{{ asset('images/logo-kieswerk.png') }}" alt="Sand- und Kieswerk Rauscheröd">

            <div class="login-titel">
                <h1>Stoffstrom</h1>
                <p class="untertitel">Bitte melde dich an.</p>
            </div>

            @if (session('status'))
                <div class="meldung meldung-ok" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="meldung meldung-fehler" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="formular">
                @csrf
                <div class="feld">
                    <label for="username">Benutzername</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}"
                           autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
                </div>
                <div class="feld">
                    <label for="password">Passwort</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="knopf knopf-primaer">Anmelden</button>
            </form>
        </div>
    </main>
</body>
</html>
