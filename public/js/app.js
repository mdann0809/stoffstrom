/*
 * Stoffstrom – wenig, gezieltes JavaScript ohne Bibliotheken.
 * Die Seiten funktionieren auch ohne; das hier macht nur die Bedienung bequemer.
 */
document.addEventListener('DOMContentLoaded', function () {

    // 0. Fotos vor dem Hochladen im Gerät verkleinern (Prüfbericht B1, Mike 27.11.2026):
    //    längste Seite höchstens 1600 px, als JPG. Handyfotos (3–4 MB) werden so ca. 0,3–0,5 MB,
    //    HEIC vom iPhone wird zu JPG. PDFs, E-Mails, Office bleiben unverändert.
    //    Klappt das Verkleinern nicht (alter Browser, Format unbekannt), geht das Original hoch.
    var FOTO_MAX = 1600;
    var verkleinern = new WeakMap(); // Eingabefeld -> Promise, solange verkleinert wird
    var istBild = function (f) {
        return /^image\/(jpeg|png|heic|heif)$/i.test(f.type) || /\.(jpe?g|png|heic|heif)$/i.test(f.name);
    };
    var istHeic = function (f) { return /heic|heif/i.test(f.type) || /\.(heic|heif)$/i.test(f.name); };
    var verkleinereFoto = function (file) {
        if (!istBild(file) || (file.size < 600 * 1024 && !istHeic(file))) return Promise.resolve(file);
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            var fertig = function (result) { URL.revokeObjectURL(url); resolve(result); };
            img.onerror = function () { fertig(file); };
            img.onload = function () {
                try {
                    var scale = Math.min(1, FOTO_MAX / Math.max(img.naturalWidth, img.naturalHeight));
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(img.naturalWidth * scale);
                    canvas.height = Math.round(img.naturalHeight * scale);
                    var ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#fff'; // durchsichtige PNG-Flächen weiß statt schwarz
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob(function (blob) {
                        if (!blob || (blob.size >= file.size && !istHeic(file))) return fertig(file);
                        var name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                        fertig(new File([blob], name, { type: 'image/jpeg', lastModified: file.lastModified }));
                    }, 'image/jpeg', 0.82);
                } catch (e) { fertig(file); }
            };
            img.src = url;
        });
    };
    var verkleinereFeld = function (input) {
        if (typeof DataTransfer === 'undefined' || !input.files || !input.files.length) return Promise.resolve();
        var files = Array.prototype.slice.call(input.files);
        if (!files.some(istBild)) return Promise.resolve();
        // nacheinander, damit das Handy nicht mehrere große Bilder gleichzeitig im Speicher hat
        var result = [];
        var promise = files.reduce(function (p, f) {
            return p.then(function () { return verkleinereFoto(f).then(function (r) { result.push(r); }); });
        }, Promise.resolve()).then(function () {
            try {
                var dt = new DataTransfer();
                result.forEach(function (f) { dt.items.add(f); });
                input.files = dt.files;
            } catch (e) { /* Originale behalten */ }
        }).catch(function () {}).then(function () {
            verkleinern.delete(input);
            input.dispatchEvent(new Event('verkleinert'));
        });
        verkleinern.set(input, promise);
        return promise;
    };
    window.stoffstromVerkleinern = verkleinereFeld; // für Ablage per Drag & Drop
    document.querySelectorAll('input[type=file]').forEach(function (input) {
        if (!/image|\.jpe?g|\.png|\.heic/i.test(input.accept || '')) return;
        input.addEventListener('change', function () { verkleinereFeld(input); });
    });
    // Absenden erst, wenn alle Fotos fertig verkleinert sind
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var offen = Array.prototype.filter.call(form.querySelectorAll('input[type=file]'), function (i) { return verkleinern.has(i); });
        if (!offen.length) return;
        e.preventDefault();
        Promise.all(offen.map(function (i) { return verkleinern.get(i); })).then(function () {
            if (form.requestSubmit) form.requestSubmit(e.submitter || undefined); else form.submit();
        });
    }, true);

    // 1. Auswahl per Suchfeld (statt langer Ausklappliste):
    //    <select data-suche="Platzhalter …"> bekommt ein Suchfeld mit Trefferliste zum Antippen.
    //    Die echte Auswahlliste bleibt (versteckt) im Formular und wird mitgeschickt.
    //    Ohne JavaScript bleibt die normale Ausklappliste.
    var suchNr = 0;
    var norm = function (s) { return (s || '').toLowerCase().replace(/\s+/g, ' ').trim(); };
    document.querySelectorAll('select[data-suche]').forEach(function (select) {
        suchNr++;
        var listId = 'suchauswahl-liste-' + suchNr;
        var box = document.createElement('div');
        box.className = 'suchauswahl';
        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'suchauswahl-eingabe' + (select.classList.contains('ungueltig') ? ' ungueltig' : '');
        input.id = (select.id || 'suche') + '_suche';
        input.placeholder = select.dataset.suche;
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', listId);
        var list = document.createElement('ul');
        list.className = 'suchauswahl-liste';
        list.id = listId;
        list.setAttribute('role', 'listbox');
        list.hidden = true;

        select.parentNode.insertBefore(box, select);
        box.appendChild(input);
        box.appendChild(list);
        box.appendChild(select);
        select.hidden = true;
        select.tabIndex = -1;
        // Beschriftung zeigt jetzt auf das Suchfeld
        if (select.id) {
            document.querySelectorAll('label[for="' + select.id + '"]').forEach(function (l) { l.htmlFor = input.id; });
        }

        var current = function () {
            var o = select.options[select.selectedIndex];
            return o && o.value ? o.text.replace(/\s+/g, ' ').trim() : '';
        };
        input.value = current();
        var active = -1;
        var hits = [];

        var close = function () {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        };
        var choose = function (option) {
            select.value = option.value;
            input.value = current();
            input.classList.remove('ungueltig');
            close();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        };
        var mark = function (i) {
            var items = list.querySelectorAll('[role=option]');
            items.forEach(function (li) { li.classList.remove('aktiv'); li.setAttribute('aria-selected', 'false'); });
            active = i;
            if (items[i]) {
                items[i].classList.add('aktiv');
                items[i].setAttribute('aria-selected', 'true');
                input.setAttribute('aria-activedescendant', items[i].id);
                items[i].scrollIntoView({ block: 'nearest' });
            }
        };
        var render = function () {
            // Alle Suchwörter müssen vorkommen (Reihenfolge egal); "#" wird ignoriert
            var words = norm(input.value === current() ? '' : input.value).replace(/#/g, '').split(' ').filter(Boolean);
            hits = Array.prototype.filter.call(select.options, function (o) {
                if (!o.value) return false;
                var text = norm(o.text + ' ' + (o.dataset.search || '')).replace(/#/g, '');
                return words.every(function (w) { return text.indexOf(w) !== -1; });
            });
            list.innerHTML = '';
            var max = 60;
            // Häufig verwendete (data-oft) bekommen eine eigene Überschrift oben (AVV, Mike 25.11.2026)
            var hasTop = hits.some(function (o) { return o.dataset.oft; });
            var heading = function (text) {
                var h = document.createElement('li');
                h.className = 'suchauswahl-gruppe';
                h.setAttribute('role', 'presentation');
                h.textContent = text;
                list.appendChild(h);
            };
            hits.slice(0, max).forEach(function (o, i) {
                if (hasTop && i === 0) heading('★ Häufig verwendet');
                if (hasTop && !o.dataset.oft && (i === 0 || hits[i - 1].dataset.oft)) heading('Alle Schlüssel');
                var li = document.createElement('li');
                if (o.dataset.oft) li.classList.add('oft');
                li.id = listId + '-' + i;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');
                li.textContent = o.text.replace(/\s+/g, ' ').trim();
                if (o.value === select.value) li.classList.add('gewaehlt');
                // mousedown statt click: kommt vor dem "blur" des Suchfelds
                li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(o); });
                list.appendChild(li);
            });
            if (!hits.length) {
                var none = document.createElement('li');
                none.className = 'suchauswahl-leer';
                none.textContent = 'Nichts gefunden.';
                list.appendChild(none);
            } else if (hits.length > max) {
                var more = document.createElement('li');
                more.className = 'suchauswahl-leer';
                more.textContent = (hits.length - max) + ' weitere – bitte genauer suchen.';
                list.appendChild(more);
            }
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            mark(words.length ? 0 : -1);
        };

        input.addEventListener('focus', function () { input.select(); render(); });
        input.addEventListener('click', function () { if (list.hidden) render(); });
        input.addEventListener('input', render);
        input.addEventListener('keydown', function (e) {
            var count = Math.min(hits.length, 60);
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) render(); mark(Math.min(active + 1, count - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark(Math.max(active - 1, 0)); }
            else if (e.key === 'Enter') {
                if (!list.hidden) { e.preventDefault(); if (active >= 0 && hits[active]) choose(hits[active]); }
            } else if (e.key === 'Escape') { input.value = current(); close(); }
        });
        input.addEventListener('blur', function () {
            // Feld geleert = Auswahl aufheben; sonst die gewählte Bezeichnung wieder anzeigen
            if (!input.value.trim() && select.value) {
                select.value = '';
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            input.value = current();
            close();
        });
        // Von außen geändert (z. B. Kunde passend zur Baustelle gesetzt): Anzeige nachziehen
        select.addEventListener('change', function () { if (document.activeElement !== input) input.value = current(); });
        // Pflichtfeld leer abgeschickt: Suchfeld rot markieren und hineinspringen
        select.addEventListener('invalid', function (e) {
            e.preventDefault();
            input.classList.add('ungueltig');
            input.focus();
        });
    });

    // 2. Kunde, Baustelle (optional) und Ansprechpartner aufeinander abstimmen:
    //    Baustelle gewählt -> Kunde wird gesetzt; Kunde gewählt -> nur dessen Baustellen und Ansprechpartner
    var customerSel = document.getElementById('customer_id');
    var site = document.getElementById('construction_site_id');
    // Ansprechpartner: kaufmännisch und vor Ort (Mike, 10.12.2026)
    var contactSels = Array.prototype.map.call(document.querySelectorAll('select[data-ansprechpartner]'), function (sel) {
        return { select: sel, options: Array.prototype.map.call(sel.options, function (o) { return o.cloneNode(true); }) };
    });
    if (customerSel && site && contactSels.length) {
        var allSites = Array.prototype.map.call(site.options, function (o) { return o.cloneNode(true); });
        var refill = function (select, options, customer) {
            var before = select.value;
            select.innerHTML = '';
            options.forEach(function (o) {
                if (!o.value || !customer || o.dataset.customer === customer) select.appendChild(o.cloneNode(true));
            });
            select.value = before;
            if (select.value !== before) select.value = '';
            return select.value !== before;
        };
        var update = function () {
            var customer = customerSel.value;
            var siteChanged = refill(site, allSites, customer);
            contactSels.forEach(function (c) { refill(c.select, c.options, customer || '-'); });
            if (siteChanged) site.dispatchEvent(new Event('change'));
        };
        site.addEventListener('change', function () {
            var option = site.options[site.selectedIndex];
            if (option && option.value && option.dataset.customer !== customerSel.value) {
                customerSel.value = option.dataset.customer;
                customerSel.dispatchEvent(new Event('change'));
            }
        });
        customerSel.addEventListener('change', update);
        update();
    }

    // 4. Dateien per Drag & Drop in das Ablage-Feld ziehen
    document.querySelectorAll('[data-ablage]').forEach(function (zone) {
        var input = zone.querySelector('[data-ablage-input]');
        var list = zone.querySelector('[data-ablage-liste]');
        var showNames = function () {
            var names = Array.prototype.map.call(input.files, function (f) { return f.name; });
            list.textContent = names.length ? 'Ausgewählt: ' + names.join(', ') : '';
        };
        ['dragenter', 'dragover'].forEach(function (name) {
            zone.addEventListener(name, function (e) { e.preventDefault(); zone.classList.add('ueber'); });
        });
        ['dragleave', 'drop'].forEach(function (name) {
            zone.addEventListener(name, function () { zone.classList.remove('ueber'); });
        });
        zone.addEventListener('drop', function (e) {
            e.preventDefault();
            if (e.dataTransfer && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                showNames();
                verkleinereFeld(input);
            } else {
                list.textContent = 'Das hat nicht geklappt. Bitte die Datei zuerst speichern (z. B. auf den Desktop) und dann hineinziehen.';
            }
        });
        input.addEventListener('change', showNames);
        input.addEventListener('verkleinert', showNames);
    });

    // 3. Felder nur bei bestimmter Auswahl zeigen:
    //    <div data-show-when="type=container"> erscheint nur, wenn das Feld name="type" den Wert "container" hat.
    document.querySelectorAll('[data-show-when]').forEach(function (box) {
        var parts = box.dataset.showWhen.split('=');
        var form = box.closest('form');
        var fields = form ? form.querySelectorAll('[name="' + parts[0] + '"]') : [];
        if (!fields.length) return;
        // Auswahlliste oder Auswahlknöpfe (radio): der aktuell gewählte Wert zählt
        var current = function () {
            if (fields[0].type !== 'radio') return fields[0].value;
            var checked = form.querySelector('[name="' + parts[0] + '"]:checked');
            return checked ? checked.value : '';
        };
        // mehrere Werte möglich: data-show-when="type=note|phone"
        var update = function () { box.hidden = parts[1].split("|").indexOf(current()) === -1; };
        fields.forEach(function (field) { field.addEventListener('change', update); });
        update();
    });

    // 4. Container: aktuellen GPS-Standort übernehmen (geht nur über HTTPS, also erst live)
    document.querySelectorAll('[data-gps-form]').forEach(function (form) {
        var button = form.querySelector('[data-gps-button]');
        var info = form.querySelector('[data-gps-info]');
        var location = form.querySelector('[name="location"]');
        if (!button) return;
        button.addEventListener('click', function () {
            if (!navigator.geolocation || !window.isSecureContext) {
                info.textContent = 'GPS geht hier nicht (nur über eine sichere https-Verbindung). Bitte Standort eintippen.';
                return;
            }
            info.textContent = 'Standort wird ermittelt …';
            navigator.geolocation.getCurrentPosition(function (pos) {
                var lat = pos.coords.latitude.toFixed(6);
                var lng = pos.coords.longitude.toFixed(6);
                form.querySelector('[data-gps-lat]').value = lat;
                form.querySelector('[data-gps-lng]').value = lng;
                if (!location.value.trim()) location.value = 'GPS ' + lat.replace('.', ',') + ' / ' + lng.replace('.', ',');
                info.textContent = 'GPS übernommen (genau auf ca. ' + Math.round(pos.coords.accuracy) + ' m). Jetzt „speichern“ tippen.';
            }, function () {
                info.textContent = 'Standort konnte nicht ermittelt werden. Bitte Standort eintippen.';
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    });

    // 4a. Reiter in der Charge-Ansicht (Mike, 10.12.2026): Übersicht · Dokumente · Fotos · Verlauf.
    //     Am PC (ab 1000 px) steht der Verlauf immer rechts, dort gibt es keinen Reiter „Verlauf“.
    //     #dokumente / #fotos / #verlauf in der Adresse öffnet den passenden Reiter.
    var reiterLeiste = document.querySelector('[data-reiter-leiste]');
    if (reiterLeiste) {
        var bereiche = document.querySelectorAll('[data-reiter]');
        var knoepfe = reiterLeiste.querySelectorAll('[data-reiter-knopf]');
        var breit = window.matchMedia('(min-width: 1000px)');
        var aktiv = reiterLeiste.dataset.start || 'uebersicht';
        var zeige = function (name) {
            if (name === 'verlauf' && breit.matches) name = 'uebersicht';
            aktiv = name;
            bereiche.forEach(function (b) { b.classList.toggle('reiter-zu', b.dataset.reiter !== name); });
            knoepfe.forEach(function (k) {
                var an = k.dataset.reiterKnopf === name;
                k.classList.toggle('aktiv', an);
                k.setAttribute('aria-pressed', an ? 'true' : 'false');
            });
        };
        var ausAdresse = function () {
            var h = location.hash.replace('#', '');
            if (['uebersicht', 'dokumente', 'fotos', 'verlauf'].indexOf(h) !== -1) zeige(h);
        };
        knoepfe.forEach(function (k) {
            k.addEventListener('click', function () {
                zeige(k.dataset.reiterKnopf);
                history.replaceState(null, '', '#' + k.dataset.reiterKnopf);
            });
        });
        document.body.classList.add('reiter-an');
        reiterLeiste.hidden = false;
        zeige(aktiv);
        ausAdresse();
        window.addEventListener('hashchange', ausAdresse);
        breit.addEventListener('change', function () { zeige(aktiv); });
    }

    // 4aa. Link auf einen zugeklappten Abschnitt (z. B. …/edit#ziel) klappt ihn auf
    var klappZiel = location.hash && document.getElementById(location.hash.slice(1));
    if (klappZiel && klappZiel.tagName === 'DETAILS') {
        klappZiel.open = true;
        klappZiel.scrollIntoView();
    }

    // 4b. Standort-Feld (<x-standort>, Mike 10.12.2026): GPS-Knopf schreibt die Koordinaten ins Feld
    document.querySelectorAll('[data-geo]').forEach(function (box) {
        var button = box.querySelector('[data-geo-button]');
        var input = box.querySelector('[data-geo-input]');
        var info = box.querySelector('[data-geo-info]');
        button.addEventListener('click', function () {
            if (!navigator.geolocation || !window.isSecureContext) {
                info.textContent = 'GPS geht hier nicht (nur über eine sichere https-Verbindung). Bitte einen Google-Maps-Link einfügen.';
                return;
            }
            info.textContent = 'Standort wird ermittelt …';
            navigator.geolocation.getCurrentPosition(function (pos) {
                input.value = pos.coords.latitude.toFixed(6) + ', ' + pos.coords.longitude.toFixed(6);
                info.textContent = 'GPS übernommen (genau auf ca. ' + Math.round(pos.coords.accuracy) + ' m). Jetzt speichern.';
            }, function () {
                info.textContent = 'Standort konnte nicht ermittelt werden. Bitte einen Google-Maps-Link einfügen.';
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    });

    // 5. Foto aufnehmen -> sofort hochladen
    document.querySelectorAll('[data-auto-submit-input]').forEach(function (input) {
        input.addEventListener('change', function () {
            // erst nach dem Verkleinern der Fotos hochladen (Abschnitt 0)
            if (input.files.length) (verkleinern.get(input) || Promise.resolve()).then(function () { input.form.submit(); });
        });
    });

    // 8. Tabellen: Beschriftung je Zelle aus der Kopfzeile, damit sie am Handy als Karten lesbar sind
    document.querySelectorAll('table.tabelle:not(.tabelle-chargen)').forEach(function (table) {
        var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
            return th.querySelector('.sr-only') ? '' : th.textContent.trim();
        });
        if (!heads.length) return;
        table.classList.add('tabelle-karten');
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) {
                if (!td.hasAttribute('data-label')) td.setAttribute('data-label', heads[i] || '');
            });
        });
    });

    // 7. PWA: Service-Worker anmelden (geht nur über HTTPS oder localhost)
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js').catch(function () {});
    }

    // 6. Gewählte Fotos anzeigen (Neue Belegung)
    document.querySelectorAll('[data-foto-liste]').forEach(function (input) {
        var list = document.querySelector(input.dataset.fotoListe);
        input.addEventListener('change', function () {
            list.textContent = input.files.length
                ? input.files.length + (input.files.length === 1 ? ' Foto gewählt' : ' Fotos gewählt') + ' ✓'
                : '';
        });
    });

    // 9. Kleine Klappfenster (z. B. "Status ändern"): schließen bei Klick daneben oder Esc
    document.querySelectorAll('details[data-klappfenster]').forEach(function (box) {
        document.addEventListener('click', function (e) {
            if (box.open && !box.contains(e.target)) box.open = false;
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && box.open) {
                box.open = false;
                box.querySelector('summary').focus();
            }
        });
        box.addEventListener('toggle', function () {
            if (box.open) {
                var first = box.querySelector('select, input:not([type=hidden])');
                if (first) first.focus();
            }
        });
    });

    // 10. Hochladen: Häkchen "Status auf … setzen" passend zur gewählten Kategorie (Mike, 25.11.2026)
    document.querySelectorAll('[data-status-angebot]').forEach(function (box) {
        var offers = JSON.parse(box.dataset.statusAngebot || '{}');
        var form = box.closest('form');
        var category = form.querySelector('[name="category"]');
        var haken = box.querySelector('[data-status-haken]');
        var check = haken.querySelector('input');
        var text = box.querySelector('[data-status-text]');
        var sperre = box.querySelector('[data-status-sperre]');
        var update = function () {
            var offer = offers[category.value];
            box.hidden = !offer;
            if (!offer) { check.checked = false; return; }
            haken.hidden = !!offer.blocked;
            sperre.hidden = !offer.blocked;
            check.checked = !offer.blocked;
            text.textContent = 'Status der Charge auf „' + offer.label + '“ setzen';
            sperre.textContent = offer.blocked ? offer.blocked + ' Der Status bleibt deshalb, wie er ist.' : '';
        };
        category.addEventListener('change', update);
        update();
    });
});
