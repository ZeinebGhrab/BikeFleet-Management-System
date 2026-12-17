/* Carte des stations (Leaflet) : repères colorés selon la disponibilité. */
(function () {
    'use strict';
    var el = document.getElementById('stations-map');
    var dataEl = document.getElementById('map-data');
    if (!el || !dataEl) return;
    if (typeof L === 'undefined') {
        el.innerHTML = '<div class="empty"><p>La carte n’a pas pu être chargée (connexion à unpkg.com indisponible).</p></div>';
        return;
    }
    var data = JSON.parse(dataEl.textContent);
    var c = data.center || { lat: 44.8378, lng: -0.5792, zoom: 12 };
    var map = L.map(el, { scrollWheelZoom: false }).setView([c.lat, c.lng], c.zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    map.on('click', function () { map.scrollWheelZoom.enable(); });

    var esc = function (s) { return String(s).replace(/[&<>"']/g, function (m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]; }); };
    var bounds = [];
    data.stations.forEach(function (s) {
        var color = s.dispo > 0 ? '#16a34a' : (s.maint > 0 ? '#e08a0b' : '#8794a8');
        var icon = L.divIcon({
            className: '', iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -28],
            html: '<div class="map-pin" style="background:' + color + '"><span>' + s.dispo + '</span></div>'
        });
        var link = 'index.php?page=velos&station=' + encodeURIComponent(s.id);
        L.marker([s.lat, s.lng], { icon: icon, title: s.nom }).addTo(map).bindPopup(
            '<div class="pop"><h4>' + esc(s.nom) + '</h4><p>' + esc(s.adresse) + ' · ' + esc(s.commune) + '</p>' +
            '<div class="pop-stats"><div><b>' + s.dispo + '</b><span>disponibles</span></div>' +
            '<div><b>' + s.libres + '</b><span>places libres</span></div>' +
            '<div><b>' + s.bornes + '</b><span>bornes</span></div></div>' +
            '<a href="' + link + '">Voir les vélos →</a></div>'
        );
        bounds.push([s.lat, s.lng]);
    });
    if (bounds.length > 1) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
})();
