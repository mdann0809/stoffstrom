/*
 * Steckbrief als JPG-Bild für die Fahrer (zum Verschicken per WhatsApp).
 * Hochformat 20:9 = 900 × 2000 Pixel (Mike, 11.12.2026; vorher 9:16 bzw. 900 × 1840).
 * Passt der Inhalt (z. B. viele Container) nur mit zu kleiner Schrift drauf, wird das Bild länger statt die Schrift kleiner.
 * Große Schrift, damit es auch ältere Fahrer gut lesen können.
 * Der Browser zeichnet das Bild selbst (Canvas) – ohne Zusatzbibliothek.
 * Die Daten kommen aus dem <script id="steckbrief-daten"> der Seite.
 */
(function () {
    'use strict';

    var W = 900, H = 2000;      // Standard 20:9 (Mike, 11.12.2026); wird bei viel Inhalt länger, siehe render()
    var H_MAX = 4000;           // längstes Format (gut 40:9), danach wird doch die Schrift kleiner
    var S_MIN = 1.0;            // kleinere Schrift als „normal“ nur, wenn das Bild schon die Höchstlänge hat
    var P = 44;                 // Rand außen
    var FOOTER = 84;            // Platz für die Fußzeile (2 Zeilen)
    var FONT = 'Inter, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
    var C = {
        blau: '#0075ae', dunkel: '#00496d', text: '#1b2733', grau: '#3d4b58', leise: '#55636f',
        rand: '#b7c4cf', hellblau: '#e3f0f7', gelbHg: '#fff7ec', gelbRand: '#e8b45f', braun: '#6b4000',
        rot: '#a11b1b', rotHg: '#fdeeee'
    };

    var data = JSON.parse(document.getElementById('steckbrief-daten').textContent);
    var canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    var ctx = canvas.getContext('2d');

    function font(size, weight) {
        return (weight || 400) + ' ' + Math.round(size) + 'px ' + FONT;
    }

    /** Text in Zeilen umbrechen, die in maxWidth passen (Absätze mit \n bleiben erhalten) */
    function wrap(text, fnt, maxWidth) {
        ctx.font = fnt;
        var lines = [];
        String(text || '').split(/\r?\n/).forEach(function (paragraph) {
            var words = paragraph.split(/\s+/).filter(Boolean);
            var line = '';
            words.forEach(function (word) {
                var test = line ? line + ' ' + word : word;
                if (ctx.measureText(test).width > maxWidth && line) {
                    lines.push(line);
                    line = word;
                } else {
                    line = test;
                }
            });
            lines.push(line);
        });
        return lines;
    }

    /**
     * Zeichnet (oder misst nur) den ganzen Steckbrief in der Schriftgröße s (1 = normal).
     * maxNoteLines begrenzt die Hinweise, falls es sonst nicht aufs Bild passt.
     * Gibt die benötigte Höhe zurück.
     */
    function layout(s, draw, logo, maxNoteLines) {
        var x = P, w = W - 2 * P;
        var y = P;
        var afterBox = false;   // lag direkt davor ein Kasten?

        function text(str, tx, ty, fnt, color, align) {
            if (!draw) return;
            ctx.font = fnt;
            ctx.fillStyle = color;
            ctx.textAlign = align || 'left';
            ctx.textBaseline = 'alphabetic';
            ctx.fillText(str, tx, ty);
        }

        /** Mehrzeiliger Text, gibt die verbrauchte Höhe zurück */
        function para(str, px, py, maxW, size, weight, color, lineH, maxLines) {
            var lines = wrap(str, font(size, weight), maxW);
            if (maxLines && lines.length > maxLines) {
                lines = lines.slice(0, maxLines);
                lines[maxLines - 1] += ' …';
            }
            lines.forEach(function (line, i) {
                text(line, px, py + size + i * lineH, font(size, weight), color);
            });
            return (lines.length - 1) * lineH + size * 1.25;
        }

        /** Kasten mit Hintergrund/Rahmen; content(innerX, innerY, innerW, draw) gibt die Höhe zurück */
        function box(bg, border, content) {
            var pad = 26 * s;
            var inner = content(x + pad, y + pad, w - 2 * pad, false);
            var h = inner + 2 * pad;
            if (draw) {
                ctx.beginPath();
                if (ctx.roundRect) { ctx.roundRect(x, y, w, h, 18 * s); } else { ctx.rect(x, y, w, h); }
                ctx.fillStyle = bg;
                ctx.fill();
                if (border) {
                    ctx.lineWidth = 3;
                    ctx.strokeStyle = border;
                    ctx.stroke();
                }
                content(x + pad, y + pad, w - 2 * pad, true);
            }
            y += h + 20 * s;
            afterBox = true;
        }

        /**
         * Abschnitt ohne Kasten, oben eine kräftige, gut sichtbare Trennlinie (Mike, 15.12.2026:
         * weniger Kästen und Farben, Linien aber deutlich sichtbar, nicht dezent)
         */
        function section(content) {
            // Direkt unter einem Kasten keine Linie, der Kasten trennt schon (Mike, 15.12.2026)
            var line = afterBox ? 0 : 5, padY = 22 * s;
            var top = afterBox ? 6 * s : padY;
            if (draw && line) { ctx.fillStyle = C.dunkel; ctx.fillRect(x, y, w, line); }
            var inner = content(x, y + line + top, w, draw);
            y += line + top + inner + padY;
            afterBox = false;
        }

        function label(str, lx, ly, color) {
            text(str.toUpperCase(), lx, ly + 29 * s, font(29 * s, 700), color || C.leise);
            return 44 * s;
        }

        // ---------- Kopf: Logo links, Nummer rechts ----------
        var logoH = 84 * s;
        var logoW = logo ? logo.width * logoH / logo.height : 0;
        if (draw && logo) ctx.drawImage(logo, x, y, logoW, logoH);
        text('STECKBRIEF', W - P, y + 28 * s, font(26 * s, 700), C.leise, 'right');
        // Nummer nie unter das Logo schieben: Schrift notfalls kleiner (15.12.2026)
        var numSize = 48 * s;
        ctx.font = font(numSize, 700);
        while (numSize > 24 && ctx.measureText(data.nummer).width > w - logoW - 24) {
            numSize -= 2;
            ctx.font = font(numSize, 700);
        }
        text(data.nummer, W - P, y + 80 * s, font(numSize, 700), C.dunkel, 'right');
        y += Math.max(logoH, 88 * s) + 18 * s;
        if (draw) { ctx.fillStyle = C.blau; ctx.fillRect(x, y, w, 6); }
        y += 6 + 24 * s;

        // ---------- Ausführung (Regie / Leistung / Festpreis) – gleich oben, gut sichtbar ----------
        if (data.ausfuehrung) {
            box(C.dunkel, null, function (ix, iy, iw, d) {
                var saved = draw; draw = d;
                text('AUSFÜHRUNG', ix, iy + 28 * s, font(28 * s, 700), '#cfe6f3');
                var h = 40 * s;
                h += para(data.ausfuehrung.toUpperCase(), ix, iy + h, iw, 52 * s, 800, '#ffffff', 60 * s);
                draw = saved;
                return h;
            });
        } else {
            box('#eef1f4', C.rand, function (ix, iy, iw, d) {
                var saved = draw; draw = d;
                var h = para('Ausführung: noch offen – bitte im Büro nachfragen', ix, iy, iw, 34 * s, 600, C.grau, 42 * s);
                draw = saved;
                return h;
            });
        }

        // ---------- Material ----------
        // Material bleibt im hellblauen Kasten (Mike, 15.12.2026)
        box(C.hellblau, null, function (ix, iy, iw, d) {
            var saved = draw; draw = d;
            var h = label('Material', ix, iy, C.dunkel);
            h += para(data.material, ix, iy + h, iw, 56 * s, 700, C.text, 64 * s) + 10 * s;
            // AVV, Einstufung, Menge in einer Reihe über die ganze Breite: links, Mitte, rechts,
            // jeweils kleine Überschrift und Wert (Mike, 15.12.2026). „Gefährlich“ entfällt hier,
            // bei gefährlichem Abfall steht direkt darunter der rote Kasten.
            var facts = [['AVV', data.avv, 'left', ix], ['Einstufung', data.einstufung, 'center', ix + iw / 2], ['Menge', data.menge, 'right', ix + iw]];
            facts.forEach(function (f) {
                var value = f[1] && f[1] !== '–' ? f[1] : '–';
                text(f[0], f[3], iy + h + 22 * s, font(22 * s, 400), C.grau, f[2]);
                text(value, f[3], iy + h + 56 * s, font(32 * s, 700), C.text, f[2]);
            });
            h += 64 * s;

            // Container und Lagerorte gehören zum Material (Mike, 15.12.2026): eigener Teil im Kasten,
            // abgetrennt durch eine deutlich sichtbare Linie
            var hatContainer = data.container && data.container.length;
            var hatLagerort = data.lagerorte && data.lagerorte.length;
            if (hatContainer || hatLagerort) {
                h += 22 * s;
                if (draw) { ctx.fillStyle = C.dunkel; ctx.fillRect(ix, iy + h, iw, 4); }
                h += 4 + 20 * s;
                h += label(hatLagerort ? 'Lagerort' : 'Container', ix, iy + h, C.dunkel);
                (data.container || []).forEach(function (c, i) {
                    if (i) h += 10 * s;
                    h += para('Container ' + c.nummer, ix, iy + h, iw, 46 * s, 800, C.dunkel, 56 * s);
                    h += para('Standort: ' + (c.standort || 'nicht eingetragen'), ix, iy + h, iw, 36 * s, 400, c.standort ? C.text : C.grau, 44 * s);
                });
                // Lagerorte ohne Container: Beschreibung fett, darunter GPS und Karten-Link
                // (den Link erkennt das Handy im Bild: iPhone „Live Text“, Android „Google Lens“)
                (data.lagerorte || []).forEach(function (l, i) {
                    if (i || hatContainer) h += 10 * s;
                    h += para(l.text, ix, iy + h, iw, 40 * s, 800, C.dunkel, 48 * s);
                    // Fläche und Beschreibung in einer zweiten, normalen Zeile (Mike, 15.12.2026)
                    if (l.detail) h += para(l.detail, ix, iy + h, iw, 36 * s, 400, C.text, 44 * s);
                    if (l.gps) {
                        h += para('GPS ' + l.gps, ix, iy + h + 2 * s, iw, 36 * s, 600, C.text, 44 * s);
                        h += para(l.karte, ix, iy + h, iw, 28 * s, 400, C.grau, 36 * s);
                    }
                });
            }
            draw = saved;
            return h;
        });

        // ---------- Gefährlicher Abfall: deutlicher roter Balken ----------
        if (data.gefaehrlich) {
            box(C.rotHg, C.rot, function (ix, iy, iw, d) {
                var saved = draw; draw = d;
                // A-Schild rechts neben der Schrift (Mike, 15.12.2026), Seitenverhältnis 4:3 wie das echte Schild
                var signH = 104 * s, signW = signH * 4 / 3, gap = 22 * s;
                var textW = iw - signW - gap;
                var h = para('GEFÄHRLICHER ABFALL', ix, iy, textW, 40 * s, 800, C.rot, 48 * s);
                // Nachweis-Nr. steht nicht mehr drauf, für den Fahrer unnötig (Mike, 15.12.2026)
                // Hinweis für den Fahrer (Mike, 15.12.2026)
                h += para('Begleitschein und A-Schild notwendig!', ix, iy + h + 4 * s, textW, 34 * s, 700, C.rot, 42 * s) + 4 * s;
                var signY = iy + Math.max(0, (h - signH) / 2);
                h = Math.max(h, signH);
                if (draw) aSign(ix + iw - signW, signY, signW, signH);
                draw = saved;
                return h;
            });
        }

        // ---------- Abholung ----------
        section(function (ix, iy, iw, d) {
            var saved = draw; draw = d;
            var h = label('Baustelle', ix, iy);
            h += para(data.baustelle, ix, iy + h, iw, 44 * s, 700, C.text, 52 * s) + 4 * s;
            h += para(data.baustelleAdresse || 'Adresse fehlt', ix, iy + h, iw, 38 * s, 400, data.baustelleAdresse ? C.text : C.rot, 46 * s) + 6 * s;
            // Kunde fett, damit er nicht unter der Baustellenadresse untergeht (Mike, 15.12.2026)
            h += 6 * s;
            h += para('Kunde: ' + data.kunde, ix, iy + h, iw, 36 * s, 700, C.text, 44 * s);
            // Kundenadresse in derselben Schrift (Mike, 10.12.2026)
            // Kundenadresse ist Pflicht (Mike, 15.12.2026): fehlt sie, steht das rot da
            if (typeof data.kundeAdresse === 'string') h += para(data.kundeAdresse || 'Kundenadresse fehlt', ix, iy + h, iw, 36 * s, data.kundeAdresse ? 400 : 600, data.kundeAdresse ? C.grau : C.rot, 44 * s);
            // Container und Lagerorte stehen seit 15.12.2026 im Material-Kasten (Mike)
            if (data.vorOrt) {
                h += 14 * s;
                h += para('Vor Ort: ' + data.vorOrt, ix, iy + h, iw, 38 * s, 600, C.text, 46 * s);
                // Telefon so groß wie der Name (Mike, 15.12.2026)
                if (data.telefon) h += para(data.telefon, ix, iy + h, iw, 38 * s, 700, C.dunkel, 46 * s);
            }
            draw = saved;
            return h;
        });

        // ---------- Ziel ----------
        section(function (ix, iy, iw, d) {
            var saved = draw; draw = d;
            var h = label('Ziel – Entsorgungsstelle', ix, iy);
            if (!data.ziel) {
                h += para('Noch kein Ziel festgelegt', ix, iy + h, iw, 40 * s, 700, C.rot, 48 * s);
            } else {
                h += para(data.ziel, ix, iy + h, iw, 44 * s, 700, C.text, 52 * s) + 4 * s;
                h += para(data.zielAdresse || 'Adresse fehlt', ix, iy + h, iw, 38 * s, 400, data.zielAdresse ? C.text : C.rot, 46 * s);
                // Telefon der Annahme groß, wie beim Kontakt vor Ort; „Annahme bis“ und „Betreiber“ entfallen (Mike, 10.12.2026)
                if (data.zielTelefon) {
                    h += 14 * s;
                    h += para('Annahme:', ix, iy + h, iw, 38 * s, 600, C.text, 46 * s);
                    h += para(data.zielTelefon, ix, iy + h, iw, 38 * s, 700, C.dunkel, 46 * s);
                }
            }
            draw = saved;
            return h;
        });

        // ---------- Hinweise für den Fahrer ----------
        if (data.hinweise) {
            box(C.gelbHg, C.gelbRand, function (ix, iy, iw, d) {
                var saved = draw; draw = d;
                var h = label('Hinweise für den Fahrer', ix, iy, C.braun);
                h += para(data.hinweise, ix, iy + h, iw, 38 * s, 500, C.text, 48 * s, maxNoteLines);
                draw = saved;
                return h;
            });
        }

        return y;
    }

    /** A-Schild (Abfalltransport): weiße Tafel, schwarzer Rand, großes schwarzes „A“ – scharf gezeichnet statt als Bild */
    function aSign(sx, sy, sw, sh) {
        // Maße nach Mikes Vorlage (15.12.2026): schmaler Rand, kleine Rundung, „A“ 70 % der Höhe,
        // oben und unten genau gleich viel Abstand, gleichmäßig dünne Striche, Querstrich etwas unter der Mitte.
        // Das A wird als Linien gezeichnet (nicht als Schrift), damit es exakt mittig sitzt.
        var r = sh * 0.04, border = Math.max(2.5, sh * 0.03);
        var capH = sh * 0.70;
        var top = sy + (sh - capH) / 2, bottom = top + capH;
        var cx = sx + sw / 2;
        var lw = capH * 0.075;                 // Strichstärke
        var halfOuter = capH * 0.435;          // halbe Breite des A am Fuß (außen)
        var half = halfOuter - lw * 0.55;      // halbe Breite der Strich-Mittellinie am Fuß

        ctx.save();
        ctx.beginPath();
        if (ctx.roundRect) { ctx.roundRect(sx, sy, sw, sh, r); } else { ctx.rect(sx, sy, sw, sh); }
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.lineWidth = border;
        ctx.strokeStyle = '#111111';
        ctx.stroke();

        // Nur zwischen Ober- und Unterkante des A zeichnen: Füße waagrecht, Spitze oben bündig
        ctx.beginPath();
        ctx.rect(sx, top, sw, capH);
        ctx.clip();
        ctx.strokeStyle = '#111111';
        ctx.lineWidth = lw;
        ctx.lineJoin = 'miter';
        ctx.lineCap = 'butt';
        var apexY = top + lw * 0.35;
        var extra = lw;                        // Beine über die Unterkante hinaus verlängern (wird abgeschnitten)
        var slope = half / (bottom - apexY);
        ctx.beginPath();
        ctx.moveTo(cx - half - slope * extra, bottom + extra);
        ctx.lineTo(cx, apexY);
        ctx.lineTo(cx + half + slope * extra, bottom + extra);
        ctx.stroke();
        // Querstrich
        var barY = top + capH * 0.66;
        var barHalf = slope * (barY - apexY);
        ctx.beginPath();
        ctx.moveTo(cx - barHalf, barY);
        ctx.lineTo(cx + barHalf, barY);
        ctx.lineWidth = lw * 0.9;
        ctx.stroke();
        ctx.restore();
    }

    function footer() {
        ctx.fillStyle = C.grau;      // gut sichtbar (Mike, 15.12.2026)
        ctx.fillRect(P, H - FOOTER, W - 2 * P, 3);
        ctx.font = font(24, 400);
        ctx.fillStyle = C.leise;
        ctx.textAlign = 'left';
        ctx.fillText(data.firma, P, H - FOOTER + 34);
        ctx.fillText('Stand ' + data.datum, P, H - FOOTER + 66);
    }

    /**
     * Rotes Wasserzeichen schräg übers Bild, solange die Charge nicht freigegeben ist (Mike, 10.12.2026).
     * Text „Keine Freigabe“, nur durchsichtig rot, ohne Rand, damit der Inhalt lesbar bleibt.
     */
    function watermark() {
        var str = 'Keine Freigabe';
        var angle = -Math.atan2(H, W);
        var maxW = Math.sqrt(W * W + H * H) * 0.82;
        var size = 240;
        ctx.font = font(size, 800);
        while (size > 40 && ctx.measureText(str).width > maxW) {
            size -= 4;
            ctx.font = font(size, 800);
        }
        ctx.save();
        ctx.translate(W / 2, H / 2);
        ctx.rotate(angle);
        ctx.globalAlpha = 0.25;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = C.rot;
        ctx.fillText(str, 0, 0);
        ctx.restore();
    }

    /** Größte Schrift wählen, bei der alles aufs Bild passt; reicht 20:9 nicht, wird das Bild länger */
    function render(logo) {
        var limit = H - FOOTER - 10;
        // Mit viel Platz wird die Schrift größer (bis 130 %), bei viel Text bis „normal“ (100 %)
        var s = 1.3, maxNoteLines = null;
        while (s > S_MIN && layout(s, false, logo, null) > limit) s -= 0.02;
        if (s < S_MIN) s = S_MIN;
        // Passt es mit normaler Schrift nicht: Bild verlängern statt Schrift verkleinern (Mike, 11.12.2026)
        var needed = layout(s, false, logo, null);
        if (needed > limit) {
            H = Math.min(H_MAX, Math.ceil((needed + FOOTER + 10) / 20) * 20);
            canvas.height = H;
            limit = H - FOOTER - 10;
        }
        // Erst bei Höchstlänge wird die Schrift doch kleiner (bis 78 %)
        while (s > 0.78 && layout(s, false, logo, null) > limit) s -= 0.02;
        if (layout(s, false, logo, null) > limit) {
            maxNoteLines = 8;
            while (maxNoteLines > 2 && layout(s, false, logo, maxNoteLines) > limit) maxNoteLines--;
        }

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, W, H);
        layout(s, true, logo, maxNoteLines);
        footer();
        if (!data.freigegeben) watermark();

        canvas.toBlob(function (blob) {
            showResult(blob, maxNoteLines !== null);
        }, 'image/jpeg', 0.9);
    }

    function showResult(blob, truncated) {
        var fileName = 'Steckbrief_' + data.nummer + '.jpg';
        var file = new File([blob], fileName, { type: 'image/jpeg' });
        var url = URL.createObjectURL(blob);

        var img = document.getElementById('steckbrief-bild');
        img.src = url;
        img.hidden = false;
        document.getElementById('steckbrief-laedt').hidden = true;

        var download = document.getElementById('steckbrief-download');
        download.href = url;
        download.download = fileName;
        download.hidden = false;

        var share = document.getElementById('steckbrief-teilen');
        if (navigator.canShare && navigator.canShare({ files: [file] })) {
            share.hidden = false;
            share.addEventListener('click', function () {
                navigator.share({ files: [file], title: 'Steckbrief ' + data.nummer }).catch(function () {});
            });
        }

        if (truncated) {
            document.getElementById('steckbrief-gekuerzt').hidden = false;
        }
    }

    // Erst Schrift Inter (normal + fett) laden, dann das Logo, dann zeichnen
    var fontsReady = document.fonts && document.fonts.load
        ? Promise.all([document.fonts.load('400 30px Inter'), document.fonts.load('700 30px Inter')]).catch(function () {})
        : Promise.resolve();
    fontsReady.then(function () {
        var logo = new Image();
        logo.onload = function () { render(logo); };
        logo.onerror = function () { render(null); };
        logo.src = data.logo;
    });
})();
