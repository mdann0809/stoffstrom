<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titel', 'Start') · Stoffstrom</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
    <header class="kopf">
        <div class="kopf-innen">
            <a href="{{ url('/') }}">
                <img class="kopf-logo" src="{{ asset('images/logo-kieswerk.png') }}" alt="Sand- und Kieswerk Rauscheröd – zur Startseite">
            </a>
            <div class="kopf-appname">Stoffstrom</div>

            @auth
                <nav class="menue" aria-label="Hauptmenü">
                    @can('buero')
                        <a href="{{ route('start') }}" @class(['aktiv' => request()->routeIs('start', 'chargen.*')])>Chargen</a>
                        <a href="{{ route('kunden.index') }}" @class(['aktiv' => request()->routeIs('kunden.*', 'ansprechpartner.*')])>Kunden</a>
                        <a href="{{ route('baustellen.index') }}" @class(['aktiv' => request()->routeIs('baustellen.*')])>Baustellen</a>
                        <a href="{{ route('entsorgungsstellen.index') }}" @class(['aktiv' => request()->routeIs('entsorgungsstellen.*', 'betreiber.*')])>Entsorgungsstellen</a>
                        <a href="{{ route('sammelhaufwerke.index') }}" @class(['aktiv' => request()->routeIs('sammelhaufwerke.*')])>Sammelhaufwerke</a>
                        <a href="{{ route('verwaltung') }}" @class(['aktiv' => request()->routeIs('verwaltung', 'einstufungen.*', 'avv.*', 'benutzer.*', 'container.*')])>Verwaltung</a>
                    @endcan
                    @if (auth()->user()->isDriver())
                        <a href="{{ route('fahrer') }}" @class(['aktiv' => request()->routeIs('fahrer')])>Container</a>
                    @endif
                </nav>

                <div class="benutzer-box">
                    <div class="benutzer-kreis" aria-hidden="true">{{ auth()->user()->initial() }}</div>
                    <div class="benutzer-text">
                        <strong>{{ auth()->user()->name }}</strong>
                        <span>{{ auth()->user()->role->label() }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="knopf knopf-klein">Abmelden</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="inhalt @yield('inhalt-klasse')">
        @if (session('status'))
            <div class="meldung meldung-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->has('loeschen'))
            <div class="meldung meldung-fehler" role="alert">{{ $errors->first('loeschen') }}</div>
        @endif

        @yield('inhalt')
    </main>

    <footer class="fuss">
        Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH · Stoffstrom
    </footer>
</body>
</html>
