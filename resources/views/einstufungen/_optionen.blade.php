{{-- Optionen einer Einstufungs-Auswahl, nach Leiter gruppiert. Braucht: $classifications, $selected --}}
@foreach (\App\Models\Classification::SCALES as $scale => $scaleLabel)
    @php($group = $classifications->where('scale', $scale))
    @continue($group->isEmpty())
    <optgroup label="{{ $scaleLabel }}">
        @foreach ($group as $classification)
            <option value="{{ $classification->id }}" @selected((string) $selected === (string) $classification->id)>{{ $classification->name }}</option>
        @endforeach
    </optgroup>
@endforeach
