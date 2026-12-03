const mapElement = document.getElementById('map');
if (mapElement && window.L) {
    const mapCenter = [-3.732468, -38.519695];
    const map = L.map(mapElement).setView(mapCenter, 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    L.marker(mapCenter).addTo(map).bindPopup('<b>Vitrine</b><br>Fortaleza, CE').openPopup();
}

