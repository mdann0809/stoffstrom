{{--
    Verkleinerter KWR-Briefkopf für PDFs (dompdf), wie auf dem Brainstorming-Bogen:
    blaues Band über die ganze Breite, schräger Schnitt, dunkles Endstück, Schrift rechts.
    Steht nur auf der ersten Seite. Ins <body> einbinden, oben vor dem Inhalt:
        @include('export._briefkopf', ['top' => 18, 'left' => 16])
    top/left = Seitenrand oben/links aus @page in mm (damit das Band an der Blattkante sitzt).
--}}
@php
    $top ??= 18;
    $left ??= 16;
    $band = 'data:image/svg+xml;base64,'.base64_encode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="2100" height="70" viewBox="0 0 2100 70">'
        .'<polygon points="0,0 1928,0 1893,70 0,70" fill="#0075AE"/>'
        .'<polygon points="1946,0 2100,0 2100,70 1911,70" fill="#00496D"/>'
        .'</svg>'
    );
@endphp
<div style="position: absolute; top: -{{ $top }}mm; left: -{{ $left }}mm; width: 210mm; height: 17mm;">
    <img src="{{ $band }}" alt="" style="position: absolute; top: 10mm; left: 0; width: 210mm; height: 6mm;">
    <div style="position: absolute; top: 5.6mm; left: 132mm; line-height: 1; font-family: Helvetica, Arial, sans-serif; font-size: 11pt; color: #0075AE;">Sand- und Kieswerk</div>
    <div style="position: absolute; top: 11.1mm; left: 132mm; line-height: 1; font-family: Helvetica, Arial, sans-serif; font-size: 11pt; font-weight: bold; color: #fff;">Rauscheröd</div>
</div>
{{-- Platzhalter, damit der Inhalt unter dem Briefkopf beginnt --}}
<div style="height: {{ max(0, 22 - $top) }}mm;"></div>
