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
        origin: container.dataset.labelOrigin || 'Origin Port',
        destination: container.dataset.labelDestination || 'Destination Port',
        latest: container.dataset.labelLatest || 'Latest Checkpoint',
        progress: container.dataset.labelProgress || 'Progress',
        noEvents: container.dataset.labelNoEvents || '',
    };

    const map = L.map(container, {
        scrollWheelZoom: false,
        worldCopyJump: true,
        minZoom: 2,
    }).setView([-2.5, 118], 4);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const bounds = [];

    shipments.forEach((shipment) => {
        const origin = shipment.origin;
        const destination = shipment.destination;

        if (!hasCoordinates(origin) || !hasCoordinates(destination)) {
            return;
        }

        const originLatLng = [Number(origin.lat), Number(origin.lng)];
        const destLatLng = [Number(destination.lat), Number(destination.lng)];
        bounds.push(originLatLng, destLatLng);

        // Planned maritime corridor (dashed Navy line including transit port calls).
        const plannedPoints = [originLatLng];
        if (Array.isArray(shipment.transit_stops)) {
            shipment.transit_stops.forEach((stop) => {
                if (hasCoordinates(stop)) {
                    const stopLatLng = [Number(stop.lat), Number(stop.lng)];
                    plannedPoints.push(stopLatLng);
                    bounds.push(stopLatLng);

                    L.circleMarker(stopLatLng, {
                        radius: 5,
                        color: '#142B45',
                        weight: 2,
                        fillColor: '#e2e8f0',
                        fillOpacity: 0.95,
                    })
                        .addTo(map)
                        .bindPopup(
                            `<strong>Transit Port: ${escapeHtml(stop.city)}</strong><br>` +
                            `${escapeHtml(stop.name)}<br>` +
                            `<small>Status: ${escapeHtml(stop.status || 'PLANNED')}</small>`
                        );
                }
            });
        }
        plannedPoints.push(destLatLng);

        L.polyline(plannedPoints, {
            color: '#142B45',
            weight: 2.5,
            opacity: 0.55,
            dashArray: '7 6',
        }).addTo(map);

        // Completed tracking checkpoints (solid Emerald route + amber pins).
        const completedPoints = [originLatLng];
        if (Array.isArray(shipment.events)) {
            shipment.events.forEach((ev) => {
                if (hasCoordinates(ev)) {
                    const pt = [Number(ev.lat), Number(ev.lng)];
                    completedPoints.push(pt);
                    bounds.push(pt);

                    L.circleMarker(pt, {
                        radius: 6,
                        color: '#142B45',
                        weight: 2,
                        fillColor: '#f59e0b',
                        fillOpacity: 0.92,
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

        if (completedPoints.length > 1) {
            L.polyline(completedPoints, {
                color: '#287A57',
                weight: 3.5,
                opacity: 0.9,
            }).addTo(map);
        }

        // AIS vessel marker rendered only when real or mock AIS coordinates are explicitly present.
        if (shipment.ais_position && hasCoordinates(shipment.ais_position)) {
            const ais = shipment.ais_position;
            const aisLatLng = [Number(ais.lat), Number(ais.lng)];
            bounds.push(aisLatLng);

            L.circleMarker(aisLatLng, {
                radius: 8,
                color: '#0f172a',
                weight: 2,
                fillColor: '#0ea5e9',
                fillOpacity: 0.95,
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${escapeHtml(ais.vessel_name)} (IMO ${escapeHtml(ais.imo_number || '-')})</strong><br>` +
                    `AIS: ${escapeHtml(ais.feed_status)} ${ais.is_mock ? '[DEMO/MOCK]' : ''}<br>` +
                    `Speed: ${escapeHtml(ais.speed_knots ?? '-')} kn &middot; Course: ${escapeHtml(ais.course_deg ?? '-')}&deg;<br>` +
                    `<small>${escapeHtml(ais.observed_at || '-')}</small>`
                );
        }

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
