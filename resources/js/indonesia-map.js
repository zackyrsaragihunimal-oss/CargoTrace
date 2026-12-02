import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

function hasCoordinates(point) {
    return point
        && point.lat !== null
        && point.lat !== undefined
        && point.lng !== null
        && point.lng !== undefined
        && Number.isFinite(Number(point.lat))
        && Number.isFinite(Number(point.lng));
}

function isWithinNationalBounds(point) {
    if (!hasCoordinates(point)) {
        return false;
    }

    const lat = Number(point.lat);
    const lng = Number(point.lng);

    return lat >= -11.5 && lat <= 6.5 && lng >= 94.5 && lng <= 141.5;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

document.querySelectorAll('[data-indonesia-map]').forEach((container) => {
    let shipments = [];

    try {
        shipments = JSON.parse(container.dataset.shipments || '[]');
    } catch {
        shipments = [];
    }

    if (!Array.isArray(shipments) || shipments.length === 0) {
        return;
    }

    const labels = {
        origin: container.dataset.labelOrigin || 'Origin',
        destination: container.dataset.labelDestination || 'Destination',
        latest: container.dataset.labelLatest || 'Latest Event',
        progress: container.dataset.labelProgress || 'Progress',
        noEvents: container.dataset.labelNoEvents || '',
    };

    const map = L.map(container, {
        scrollWheelZoom: false,
        worldCopyJump: true,
        minZoom: 3,
        maxBounds: [[-12, 94], [7, 142]],
        maxBoundsViscosity: 0.85,
    }).setView([-2.5, 118], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const bounds = [];

    shipments.forEach((shipment) => {
        const origin = shipment.origin;
        const destination = shipment.destination;

        // Rute nasional hanya digambar jika koordinat asal dan tujuan valid.
        if (!hasCoordinates(origin) || !hasCoordinates(destination)) {
            return;
        }

        const originLatLng = [Number(origin.lat), Number(origin.lng)];
        const destLatLng = [Number(destination.lat), Number(destination.lng)];

        bounds.push(originLatLng, destLatLng);

        const routePoints = [originLatLng];

        if (Array.isArray(shipment.events)) {
            shipment.events.forEach((ev) => {
                if (hasCoordinates(ev)) {
                    const pt = [Number(ev.lat), Number(ev.lng)];
                    routePoints.push(pt);
                    bounds.push(pt);

                    L.circleMarker(pt, {
                        radius: 6,
                        color: '#142B45',
                        weight: 2,
                        fillColor: '#f59e0b',
                        fillOpacity: 0.9,
                    })
                        .addTo(map)
                        .bindPopup(
                            `<strong>${escapeHtml(shipment.shipment_number)}</strong><br>` +
                            `${escapeHtml(ev.event_type)} (${escapeHtml(ev.status || '-')})<br>` +
                            `${escapeHtml(ev.location_name || '-')}<br>` +
                            `<small>${escapeHtml(ev.event_at || '-')}</small>`
                        );
                }
            });
        }

        routePoints.push(destLatLng);

        L.polyline(routePoints, {
            color: '#287A57',
            weight: 3,
            opacity: 0.85,
            // Garis menunjukkan koridor rute asal-tujuan, bukan lintasan GPS.
            dashArray: '7 6',
        }).addTo(map);

        L.circleMarker(originLatLng, {
            radius: 7,
            color: '#142B45',
            weight: 2,
            fillColor: '#142B45',
            fillOpacity: 0.95,
        })
            .addTo(map)
            .bindPopup(
                `<strong>${escapeHtml(labels.origin)}: ${escapeHtml(origin.city)}</strong><br>` +
                `${escapeHtml(origin.name)}<br>` +
                `<a href="${escapeHtml(shipment.url)}">${escapeHtml(shipment.shipment_number)}</a>`
            );

        L.circleMarker(destLatLng, {
            radius: 7,
            color: '#1D6245',
            weight: 2,
            fillColor: '#287A57',
            fillOpacity: 0.95,
        })
            .addTo(map)
            .bindPopup(
                `<strong>${escapeHtml(labels.destination)}: ${escapeHtml(destination.city)}</strong><br>` +
                `${escapeHtml(destination.name)}<br>` +
                `${escapeHtml(labels.progress)}: ${escapeHtml(shipment.progress)}%<br>` +
                `<a href="${escapeHtml(shipment.url)}">${escapeHtml(shipment.shipment_number)}</a>`
            );
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [35, 35], maxZoom: 6 });
    }

    window.setTimeout(() => {
        map.invalidateSize();
    }, 250);
});
