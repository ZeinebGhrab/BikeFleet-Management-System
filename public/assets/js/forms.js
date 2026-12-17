/* Formulaires : listes dépendantes (vélos d'une station), distance préremplie au retour, confirmation. */
(function () {
    'use strict';
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

    $$('form[data-form]').forEach(function (form) {
        // Confirmation avant action destructrice
        var msg = form.getAttribute('data-confirm');
        if (msg) form.addEventListener('submit', function (e) { if (!window.confirm(msg)) e.preventDefault(); });

        // Liste dépendante : <select data-depends-on="f_xxx" data-depends-attr="station">
        $$('select[data-depends-on]', form).forEach(function (dep) {
            var master = document.getElementById(dep.getAttribute('data-depends-on'));
            var attr = 'data-' + dep.getAttribute('data-depends-attr');
            if (!master) return;
            function refresh() {
                var v = master.value;
                Array.prototype.forEach.call(dep.options, function (o) {
                    if (!o.value) return;
                    var match = !v || o.getAttribute(attr) === v;
                    o.hidden = !match;
                    o.disabled = !match;
                });
                if (dep.selectedOptions[0] && dep.selectedOptions[0].disabled) dep.value = '';
            }
            master.addEventListener('change', refresh);
            refresh();
        });

        // Retour de vélo : distance connue entre la station de départ et celle d'arrivée
        var raw = form.getAttribute('data-distances');
        if (raw) {
            var distances = JSON.parse(raw);
            var emprunt = form.querySelector('[name=idEmprunt]');
            var arrivee = form.querySelector('[name=idStationRetour]');
            var dist = form.querySelector('[name=distance]');
            var hint = dist && dist.parentElement.querySelector('.help');
            var base = hint ? hint.textContent : '';
            var touched = false;
            dist.addEventListener('input', function () { touched = true; });
            var update = function () {
                var o = emprunt.selectedOptions[0];
                var from = o && o.getAttribute('data-depart'), to = arrivee.value;
                if (!from || !to) return;
                if (from === to) { if (!touched) dist.value = ''; if (hint) hint.textContent = 'Retour dans la station de départ : indiquez la distance parcourue.'; return; }
                var key = Math.min(+from, +to) + '-' + Math.max(+from, +to);
                if (distances[key] !== undefined) {
                    if (!touched) dist.value = distances[key];
                    if (hint) hint.textContent = 'Distance connue entre ces deux stations : ' + String(distances[key]).replace('.', ',') + ' km.';
                } else if (hint) hint.textContent = base;
            };
            emprunt.addEventListener('change', update);
            arrivee.addEventListener('change', update);
        }
    });
})();
