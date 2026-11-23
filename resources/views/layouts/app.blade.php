<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titel', 'Start') · Stoffstrom</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="kopf">
        <div class="kopf-innen">
            <a href="{{ url('/') }}">
                <img class="kopf-logo" src="{{ asset('images/logo-kieswerk.png') }}" alt="Sand- und Kieswerk Rauscheröd">
            </a>
            <div class="kopf-appname">Stoffstrom</div>
        </div>
    </header>

    <main class="inhalt">
        @yield('inhalt')
    </main>

    <footer class="fuss">
        Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH · Stoffstrom
    </footer>
</body>
</html>
