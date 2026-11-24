{{-- Ergebnis der Beprobung: Einstufung + Bemerkung (Mike, 24.11.2026). $prefix trennt die zwei Formulare. --}}
<div class="feld">
    <label for="{{ $prefix }}_result">Ergebnis (Einstufung)</label>
    <select id="{{ $prefix }}_result" name="result_classification_id" required>
        <option value="">– bitte wählen –</option>
        @foreach ($classifications as $classification)
            <option value="{{ $classification->id }}" @selected((string) old('result_classification_id', $heap->result_classification_id) === (string) $classification->id)>{{ $classification->name }}</option>
        @endforeach
    </select>
</div>
<div class="feld">
    <label for="{{ $prefix }}_notes">Bemerkung (optional)</label>
    <textarea id="{{ $prefix }}_notes" name="result_notes" rows="2">{{ old('result_notes', $heap->result_notes) }}</textarea>
</div>
