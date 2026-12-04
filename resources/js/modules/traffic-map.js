/*
 * Kaart met de verkeersmeldingen in het rayon van de koerier (Leaflet +
 * OpenStreetMap). Een tik op een stip laat zien wat er aan de hand is.
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Zonder rayon: heel Nederland.
const NETHERLANDS = [
    [50.75, 3.36],
    [53.56, 7.23],
];

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;

    return div.innerHTML;
}

export function initTrafficMaps() {
    document.querySelectorAll('[data-traffic-map]').forEach((element) => {
        const { incidents, areas } = JSON.parse(element.dataset.map);
        element.classList.remove('animate-pulse', 'bg-muted');

        // Per provincie [min lat, max lat, min lon, max lon]: samen één kader.
        const bounds =
            areas.length > 0
                ? [
                      [
                          Math.min(...areas.map((a) => a[0])),
                          Math.min(...areas.map((a) => a[2])),
                      ],
                      [
                          Math.max(...areas.map((a) => a[1])),
                          Math.max(...areas.map((a) => a[3])),
                      ],
                  ]
                : NETHERLANDS;

        const map = L.map(element, { scrollWheelZoom: false }).fitBounds(
            bounds,
        );

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> · verkeer: NDW',
        }).addTo(map);

        incidents.forEach((incident) => {
            let popup = `<strong>${escapeHtml(incident.type)}</strong>`;

            if (incident.description !== incident.type) {
                popup += `<br>${escapeHtml(incident.description)}`;
            }

            if (incident.details) {
                popup += `<br><span style="color:#737373">${escapeHtml(incident.details)}</span>`;
            }

            L.circleMarker([incident.lat, incident.lon], {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: incident.color,
                fillOpacity: 0.9,
            })
                .bindTooltip(escapeHtml(incident.type))
                .bindPopup(popup)
                .addTo(map);
        });
    });
}
