/*
 * Stoffstrom – wenig, gezieltes JavaScript ohne Bibliotheken.
 * Die Seiten funktionieren auch ohne; das hier macht nur die Bedienung bequemer.
 */
document.addEventListener('DOMContentLoaded', function () {

    // 1. Auswahlliste mit Suchfeld:
    //    <input data-filter-for="waste_code_id"> filtert die Einträge der Liste mit dieser id.
    document.querySelectorAll('input[data-filter-for]').forEach(function (input) {
        var select = document.getElementById(input.dataset.filterFor);
        if (!select) return;
        var all = Array.prototype.map.call(select.options, function (o) { return o.cloneNode(true); });

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var before = select.value;
            select.innerHTML = '';
            all.forEach(function (o) {
                var text = (o.text + ' ' + (o.dataset.search || '')).toLowerCase();
                if (!o.value || o.value === before || text.indexOf(q) !== -1) {
                    select.appendChild(o.cloneNode(true));
                }
            });
            select.value = before;
            // Genau ein Treffer und noch nichts gewählt: direkt auswählen
            var hits = Array.prototype.filter.call(select.options, function (o) { return o.value; });
            if (!before && q && hits.length === 1) {
                select.value = hits[0].value;
            }
            if (select.value !== before) {
                select.dispatchEvent(new Event('change'));
            }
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
});
