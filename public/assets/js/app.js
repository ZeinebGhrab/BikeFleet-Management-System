/* Interactions générales : thème, menu mobile, toasts, tableaux (tri / filtre), filtres de cartes, auto-submit. */
(function () {
    'use strict';
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    // Thème clair / sombre
    var themeBtn = $('[data-theme-toggle]');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
        });
    }

    // Menu latéral (mobile)
    var app = $('.app');
    $$('[data-sidebar-toggle]').forEach(function (b) {
        b.addEventListener('click', function () { app.classList.toggle('nav-open'); });
    });
    $$('[data-sidebar-close]').forEach(function (b) {
        b.addEventListener('click', function () { app.classList.remove('nav-open'); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') app.classList.remove('nav-open'); });

    // Toasts : fermeture auto après 5 s
    function dismiss(t) { t.classList.add('is-leaving'); setTimeout(function () { t.remove(); }, 260); }
    $$('.toast').forEach(function (t) {
        setTimeout(function () { dismiss(t); }, 5000);
        var c = $('.toast-close', t);
        if (c) c.addEventListener('click', function () { dismiss(t); });
    });

    // Auto-soumission des filtres
    $$('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { if (el.form) el.form.submit(); });
    });

    // Tableaux : tri par colonne
    $$('table[data-sortable]').forEach(function (table) {
        var ths = $$('thead th', table);
        ths.forEach(function (th, idx) {
            var btn = $('.th-sort', th);
            if (!btn) return;
            btn.addEventListener('click', function () {
                var dir = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
                ths.forEach(function (o) { o.setAttribute('aria-sort', 'none'); });
                th.setAttribute('aria-sort', dir);
                var body = $('tbody', table);
                var rows = $$('tr', body);
                var key = function (r) {
                    var c = r.children[idx];
                    return c ? (c.getAttribute('data-sort') !== null ? c.getAttribute('data-sort') : c.textContent.trim()) : '';
                };
                rows.sort(function (a, b) {
                    var x = key(a), y = key(b);
                    var nx = x !== '' && !isNaN(x), ny = y !== '' && !isNaN(y);
                    var r = (nx && ny) ? (parseFloat(x) - parseFloat(y)) : String(x).localeCompare(String(y), 'fr', { numeric: true });
                    return dir === 'ascending' ? r : -r;
                });
                rows.forEach(function (r) { body.appendChild(r); });
            });
        });
    });

    // Tableaux : filtre texte
    $$('[data-table-filter]').forEach(function (input) {
        var table = $(input.getAttribute('data-table-filter'));
        var counter = $('[data-table-count="' + input.getAttribute('data-table-filter') + '"]');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase(), n = 0;
            $$('tbody tr', table).forEach(function (r) {
                var show = q === '' || r.textContent.toLowerCase().indexOf(q) !== -1;
                r.hidden = !show;
                if (show) n++;
            });
            if (counter) counter.textContent = n + ' ligne' + (n > 1 ? 's' : '');
        });
    });

    // Grille de cartes filtrable (page Stations)
    $$('[data-grid-filter]').forEach(function (box) {
        var grid = $(box.getAttribute('data-grid-filter'));
        var items = $$('[data-item]', grid);
        var text = $('[data-filter-text]', box);
        var commune = $('[data-filter-select="commune"]', box);
        var avail = $('[data-filter-select="avail"]', box);
        var count = $('[data-filter-count]', box);
        var empty = $('[data-empty]');
        function apply() {
            var q = text.value.trim().toLowerCase(), n = 0;
            items.forEach(function (it) {
                var ok = (q === '' || it.getAttribute('data-text').indexOf(q) !== -1)
                    && (!commune.value || it.getAttribute('data-commune') === commune.value)
                    && (!avail.value
                        || (avail.value === 'ok' && +it.getAttribute('data-dispo') > 0)
                        || (avail.value === 'none' && +it.getAttribute('data-dispo') === 0)
                        || (avail.value === 'full' && +it.getAttribute('data-libres') === 0));
                it.hidden = !ok;
                if (ok) n++;
            });
            count.textContent = n + ' / ' + items.length + ' stations';
            if (empty) empty.hidden = n !== 0;
        }
        [text, commune, avail].forEach(function (el) { el.addEventListener('input', apply); el.addEventListener('change', apply); });
        apply();
    });
})();
