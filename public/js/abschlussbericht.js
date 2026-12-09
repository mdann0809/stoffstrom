/*
 * Stoffstrom – Abschlussbericht im Browser zusammenfügen (Mike, 30.11.2026)
 *
 * Der Server liefert die Grundlage (Bericht-PDF mit Inhaltsverzeichnis und je Dokument eine
 * Kopfseite, siehe App\Services\FinalReport). Hier werden mit pdf-lib
 *  - hinter jeder Kopfseite die Seiten des PDF-Dokuments eingefügt,
 *  - E-Mails, Office-Dateien und nicht lesbare PDFs als Anhang ins PDF gelegt,
 *  - Lesezeichen (Seitenleiste im PDF-Programm) angelegt.
 * Das fertige PDF geht an den Server zurück und wird an der Charge gespeichert.
 *
 * build() läuft auch ohne Browser (Test mit Node), der Rest nur auf der Chargen-Seite.
 */
(function (root) {
    'use strict';

    function base64ToBytes(b64) {
        var bin = atob(b64);
        var bytes = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
        return bytes;
    }

    /** Hinweis unten auf eine Kopfseite schreiben (Standardschrift, kann Umlaute) */
    function note(page, font, text, rgb) {
        var size = 10;
        var maxWidth = page.getWidth() - 2 * 45;
        var words = text.split(' ');
        var lines = [];
        var line = '';
        words.forEach(function (w) {
            var test = line ? line + ' ' + w : w;
            if (font.widthOfTextAtSize(test, size) > maxWidth && line) { lines.push(line); line = w; } else { line = test; }
        });
        if (line) lines.push(line);
        var height = lines.length * 14 + 16;
        page.drawRectangle({ x: 40, y: 80, width: page.getWidth() - 80, height: height, color: rgb(0.99, 0.93, 0.93), borderColor: rgb(0.75, 0.2, 0.2), borderWidth: 1 });
        lines.forEach(function (l, i) {
            page.drawText(l, { x: 45, y: 80 + height - 20 - i * 14, size: size, font: font, color: rgb(0.55, 0.1, 0.1) });
        });
    }

    /** Lesezeichen anlegen. entries: [{ title, page (PDFPage), children: [...] }] */
    function addOutline(PDFLib, pdf, entries) {
        var ctx = pdf.context;
        var PDFName = PDFLib.PDFName;
        var rootRef = ctx.nextRef();

        function level(list, parentRef) {
            var refs = list.map(function () { return ctx.nextRef(); });
            var visible = list.length;
            list.forEach(function (entry, i) {
                var dict = {
                    Title: PDFLib.PDFHexString.fromText(entry.title),
                    Parent: parentRef,
                    Dest: ctx.obj([entry.page.ref, 'XYZ', 0, entry.page.getHeight(), 0]),
                };
                if (i > 0) dict.Prev = refs[i - 1];
                if (i < list.length - 1) dict.Next = refs[i + 1];
                if (entry.children && entry.children.length) {
                    var sub = level(entry.children, refs[i]);
                    dict.First = sub.first;
                    dict.Last = sub.last;
                    dict.Count = sub.count; // positiv = aufgeklappt
                    visible += sub.count;
                }
                ctx.assign(refs[i], ctx.obj(dict));
            });
            return { first: refs[0], last: refs[refs.length - 1], count: visible };
        }

        if (!entries.length) return;
        var top = level(entries, rootRef);
        ctx.assign(rootRef, ctx.obj({ Type: 'Outlines', First: top.first, Last: top.last, Count: top.count }));
        pdf.catalog.set(PDFName.of('Outlines'), rootRef);
        pdf.catalog.set(PDFName.of('PageMode'), PDFName.of('UseOutlines'));
    }

    /**
     * Bericht zusammenfügen.
     * base: Antwort von /chargen/{id}/abschlussbericht/grundlage
     * fetchBytes(url) → Promise<Uint8Array>, progress(nr, total, name)
     * Ergebnis: { bytes: Uint8Array, problems: [Dateinamen, die nur als Anhang drin sind] }
     */
    async function build(PDFLib, base, fetchBytes, progress) {
        var pdf = await PDFLib.PDFDocument.load(base64ToBytes(base.pdf));
        var font = await pdf.embedFont(PDFLib.StandardFonts.Helvetica);
        var basePages = pdf.getPages();
        var problems = [];
        var docs = base.documents || [];

        function indexOf(page) {
            return pdf.getPages().findIndex(function (p) { return p.ref === page.ref; });
        }
        async function attach(bytes, d) {
            await pdf.attach(bytes, d.name, { mimeType: d.mime || 'application/octet-stream', description: d.category });
        }

        for (var i = 0; i < docs.length; i++) {
            var d = docs[i];
            var head = d.page != null ? basePages[d.page] : null;
            if (progress) progress(i + 1, docs.length, d.name);
            if (!d.url || !head || ['pdf', 'mail', 'file'].indexOf(d.kind) < 0) continue;

            var bytes;
            try {
                bytes = await fetchBytes(d.url);
            } catch (e) {
                note(head, font, 'Hinweis: Die Datei konnte beim Erstellen des Berichts nicht geladen werden.', PDFLib.rgb);
                problems.push(d.name);
                continue;
            }

            if (d.kind !== 'pdf') {
                await attach(bytes, d);
                continue;
            }
            try {
                var src = await PDFLib.PDFDocument.load(bytes, { ignoreEncryption: true });
                if (src.isEncrypted) throw new Error('verschlüsselt');
                var copied = await pdf.copyPages(src, src.getPageIndices());
                var at = indexOf(head) + 1;
                copied.forEach(function (p) { pdf.insertPage(at++, p); });
            } catch (e) {
                await attach(bytes, d);
                note(head, font, 'Hinweis: Dieses PDF ließ sich nicht als Seiten einfügen (z. B. geschützt oder beschädigt). Es ist als Anhang in diesem PDF enthalten (Büroklammer-Symbol im PDF-Programm).', PDFLib.rgb);
                problems.push(d.name);
            }
        }

        var s = base.sections || {};
        var outline = [{ title: 'Inhalt', page: basePages[0] }];
        if (s.daten != null) outline.push({ title: '1 · Charge-Daten', page: basePages[s.daten] });
        if (s.schriftverkehr != null) outline.push({ title: '2 · Schriftverkehr', page: basePages[s.schriftverkehr] });
        var docEntries = docs.filter(function (d) { return d.page != null; }).map(function (d) {
            return { title: '3.' + d.nr + ' · ' + d.name, page: basePages[d.page] };
        });
        if (docEntries.length) outline.push({ title: '3 · Dokumente', page: docEntries[0].page, children: docEntries });
        addOutline(PDFLib, pdf, outline);

        pdf.setTitle(base.name || 'Abschlussbericht', { showInWindowTitleBar: true });
        pdf.setCreator('Stoffstrom');
        pdf.setProducer('Stoffstrom');

        return { bytes: await pdf.save(), problems: problems };
    }

    root.StoffstromAbschlussbericht = { build: build };
    if (typeof module === 'object' && module.exports) module.exports = { build: build };

    // ---------- Chargen-Seite ----------
    if (typeof document === 'undefined') return;
    var box = document.querySelector('[data-abschlussbericht]');
    if (!box) return;
    var button = box.querySelector('[data-abschlussbericht-start]');
    var message = box.querySelector('[data-abschlussbericht-meldung]');
    var running = false;

    function say(text, error) {
        message.textContent = text;
        message.style.color = error ? 'var(--fehler-text)' : '';
        message.hidden = !text;
    }
    function warnLeave(e) { e.preventDefault(); e.returnValue = ''; }
    function loadLib() {
        if (root.PDFLib) return Promise.resolve(root.PDFLib);
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = box.dataset.lib;
            s.onload = function () { resolve(root.PDFLib); };
            s.onerror = function () { reject(new Error('Die PDF-Bibliothek konnte nicht geladen werden.')); };
            document.head.appendChild(s);
        });
    }
    function fetchBytes(url) {
        return fetch(url, { credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.arrayBuffer();
        }).then(function (b) { return new Uint8Array(b); });
    }

    /** Fertiges PDF als Datei herunterladen (am PC in "Downloads") */
    function download(bytes, fileName) {
        var url = URL.createObjectURL(new Blob([bytes], { type: 'application/pdf' }));
        var a = document.createElement('a');
        a.href = url;
        a.download = fileName.replace(/[\\/:*?"<>|]+/g, '-');
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
    }

    async function run() {
        if (running) return;
        running = true;
        if (button) button.disabled = true;
        window.addEventListener('beforeunload', warnLeave);
        try {
            say('Abschlussbericht wird erstellt … bitte die Seite offen lassen.');
            var lib = await loadLib();
            var r = await fetch(box.dataset.grundlage, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!r.ok) throw new Error('Der Server konnte den Bericht nicht vorbereiten (' + r.status + ').');
            var base = await r.json();
            var result = await build(lib, base, fetchBytes, function (nr, total, name) {
                say('Abschlussbericht wird erstellt … Dokument ' + nr + ' von ' + total + ': ' + name);
            });

            say('Abschlussbericht wird gespeichert …');
            var form = new FormData();
            form.append('file', new Blob([result.bytes], { type: 'application/pdf' }), 'abschlussbericht.pdf');
            var saved = await fetch(box.dataset.speichern, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': box.dataset.token },
                body: form,
            });
            if (!saved.ok) {
                var err = await saved.json().catch(function () { return {}; });
                throw new Error(err.message || ('Speichern fehlgeschlagen (' + saved.status + ').'));
            }
            window.removeEventListener('beforeunload', warnLeave);
            var info = await saved.json().catch(function () { return {}; });
            var fileName = info.name || ((base.name || 'Abschlussbericht') + '.pdf');
            download(result.bytes, fileName);

            // Hinweis für den Erdprofi (Mike, 09.12.2026); die Seite lädt erst nach "OK" neu,
            // damit der Download nicht abgebrochen wird
            var hint = 'Der Abschlussbericht wurde heruntergeladen:\n' + fileName +
                '\n\nBitte das Dokument im Erdprofi bei den Dokumenten ablegen.';
            if (result.problems.length) {
                hint += '\n\nDiese Dateien sind nur als Anhang im PDF enthalten:\n' + result.problems.join('\n');
            }
            say('Abschlussbericht heruntergeladen – bitte im Erdprofi bei den Dokumenten ablegen.');
            alert(hint);
            location.hash = 'dokumente';
            location.reload();
        } catch (e) {
            window.removeEventListener('beforeunload', warnLeave);
            say('Abschlussbericht konnte nicht erstellt werden: ' + e.message, true);
            if (button) button.disabled = false;
            running = false;
        }
    }

    if (button) button.addEventListener('click', run);
    if (box.dataset.auto === '1') run();
})(typeof window !== 'undefined' ? window : globalThis);
