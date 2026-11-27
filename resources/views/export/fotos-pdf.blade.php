{{-- Fotografiertes Dokument als PDF (dompdf): ein Foto pro A4-Seite, mittig. $pages = [[src, w, h], …] in mm --}}
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm; }
        body { margin: 0; }
        .seite { width: 190mm; height: 277mm; text-align: center; page-break-after: always; }
        .seite:last-child { page-break-after: auto; }
    </style>
</head>
<body>
    @foreach ($pages as $page)
        <div class="seite">
            <img src="{{ $page['src'] }}" style="width: {{ $page['w'] }}mm; height: {{ $page['h'] }}mm;" alt="">
        </div>
    @endforeach
</body>
</html>
