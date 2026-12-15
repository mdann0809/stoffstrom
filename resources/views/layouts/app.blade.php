<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ config('stoffstrom.testsystem') ? 'TEST · ' : '' }}@yield('titel', 'Start') · Stoffstrom</title>
    {{-- PWA: auf dem Handy "Zum Startbildschirm hinzufügen" --}}
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#00496d">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=6">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-64.png') }}?v=6">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Stoffstrom">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body>
    {{-- Testserver deutlich kennzeichnen (Mike, 15.12.2026) --}}
    @if (config('stoffstrom.testsystem'))
        <div class="testsystem-balken" role="note">TESTSYSTEM – hier wird nur ausprobiert, nichts davon gilt im echten Betrieb</div>
    @endif
    <header class="kopf">
        <div class="kopf-innen">
            <a href="{{ url('/') }}">
                <img class="kopf-logo" src="{{ asset('images/logo-kieswerk.png') }}" alt="Sand- und Kieswerk Rauscheröd – zur Startseite">
            </a>
            <div class="kopf-appname">Stoffstrom</div>

            @auth
                @can('buero')
                    {{-- Am Handy/iPad: Menü auf- und zuklappen (geht ohne JavaScript) --}}
                    <input type="checkbox" id="menue-schalter" class="menue-schalter sr-only" aria-controls="hauptmenue">
                    <label for="menue-schalter" class="menue-knopf knopf knopf-klein">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
                        <span class="auf">Menü</span><span class="zu">Schließen</span>
                    </label>
                @endcan
                <nav class="menue" id="hauptmenue" aria-label="Hauptmenü">
                    @can('buero')
                        {{-- Hauptmenü (Mike, 10.12.2026): Sammelhaufwerke zwischen Chargen und Container --}}
                        <a href="{{ route('start') }}" @class(['aktiv' => request()->routeIs('start', 'chargen.*')])>Chargen</a>
                        <a href="{{ route('sammelhaufwerke.index') }}" @class(['aktiv' => request()->routeIs('sammelhaufwerke.*')])>Sammelhaufwerke</a>
                        <a href="{{ route('container.index') }}" @class(['aktiv' => request()->routeIs('container.*', 'fahrer', 'fahrer.*')])>Container</a>
                        <a href="{{ route('stammdaten') }}" @class(['aktiv' => $stammdatenAktiv = request()->routeIs('stammdaten', 'kunden.*', 'ansprechpartner.*', 'baustellen.*', 'entsorgungsstellen.*')])>Stammdaten</a>
                        <a href="{{ route('verwaltung') }}" @class(['aktiv' => request()->routeIs('verwaltung', 'einstufungen.*', 'avv.*', 'betreiber.*', 'benutzer.*', 'papierkorb', 'export', 'export.*')])>Verwaltung</a>
                    @endcan
                    @if (auth()->user()->isDriver())
                        <a href="{{ route('fahrer') }}" @class(['aktiv' => request()->routeIs('fahrer', 'fahrer.*')])>Container</a>
                    @endif
                    <a href="{{ route('mein-zugang') }}" @class(['menue-zugang', 'aktiv' => request()->routeIs('mein-zugang')])>Mein Zugang</a>
                </nav>

                <div class="kopf-rechts">
                @can('verwalten')
                    @php($unread = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('benachrichtigungen') }}" class="glocke" aria-label="Benachrichtigungen{{ $unread ? ', '.$unread.' neu' : '' }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"></path><path d="M10 20a2 2 0 0 0 4 0"></path></svg>
                        @if ($unread) <span class="glocke-zahl">{{ $unread > 99 ? '99+' : $unread }}</span> @endif
                    </a>
                @endcan

                <div class="benutzer-box">
                    <a href="{{ route('mein-zugang') }}" class="benutzer-link" title="Mein Zugang (Passwort ändern)">
                        <span class="benutzer-kreis" aria-hidden="true">{{ auth()->user()->initial() }}</span>
                        <span class="benutzer-text">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->role->label() }}</span>
                        </span>
                        <span class="sr-only">Mein Zugang</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="knopf knopf-klein">Abmelden</button>
                    </form>
                </div>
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

        {{-- Unterpunkte der Stammdaten als Reiter, schnell umschalten (Mike, 10.12.2026) --}}
        @if (($stammdatenAktiv ?? false) && ! request()->routeIs('stammdaten'))
            <nav class="reiter reiter-links" aria-label="Stammdaten">
                <a href="{{ route('kunden.index') }}" @class(['aktiv' => request()->routeIs('kunden.*', 'ansprechpartner.*')])>Kunden</a>
                <a href="{{ route('baustellen.index') }}" @class(['aktiv' => request()->routeIs('baustellen.*')])>Baustellen</a>
                <a href="{{ route('entsorgungsstellen.index') }}" @class(['aktiv' => request()->routeIs('entsorgungsstellen.*')])>Entsorgungsstellen</a>
            </nav>
        @endif

        @yield('inhalt')
    </main>

    <footer class="fuss">
        Sand- und Kieswerk Rauscheröd Ulrich Alex GmbH · Stoffstrom
    </footer>
</body>
</html>
