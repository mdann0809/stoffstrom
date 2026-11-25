/*
 * Stoffstrom – wenig, gezieltes JavaScript ohne Bibliotheken.
 * Die Seiten funktionieren auch ohne; das hier macht nur die Bedienung bequemer.
 */
document.addEventListener('DOMContentLoaded', function () {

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
        // Pflichtfeld leer abgeschickt: Suchfeld rot markieren und hineinspringen
        select.addEventListener('invalid', function (e) {
            e.preventDefault();
            input.classList.add('ungueltig');
            input.focus();
        });
    });

    // 2. Ansprechpartner: nur die des Kunden der gewählten Baustelle anzeigen
    var site = document.getElementById('construction_site_id');
    var contact = document.getElementById('contact_id');
    if (site && contact) {
        var allContacts = Array.prototype.map.call(contact.options, function (o) { return o.cloneNode(true); });
        var updateContacts = function () {
            var option = site.options[site.selectedIndex];
            var customer = option ? option.dataset.customer : null;
            var before = contact.value;
            contact.innerHTML = '';
            allContacts.forEach(function (o) {
                if (!o.value || o.dataset.customer === customer) contact.appendChild(o.cloneNode(true));
            });
            contact.value = before;
            if (contact.value !== before) contact.value = '';
        };
        site.addEventListener('change', updateContacts);
        updateContacts();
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
            } else {
                list.textContent = 'Das hat nicht geklappt. Bitte die Datei zuerst speichern (z. B. auf den Desktop) und dann hineinziehen.';
            }
        });
        input.addEventListener('change', showNames);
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
        var update = function () { box.hidden = current() !== parts[1]; };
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

    // 5. Foto aufnehmen -> sofort hochladen
    document.querySelectorAll('[data-auto-submit-input]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.files.length) input.form.submit();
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
