{{-- Sammel-Hinweis oben im Formular, wenn Eingaben fehlerhaft sind --}}
@if ($errors->any())
    <div class="meldung meldung-fehler" role="alert">
        <div>
            <strong>Bitte prüfe deine Eingaben:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
