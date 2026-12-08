import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const INDONESIA_BOUNDS = [[-11.2, 94.8], [6.2, 141.2]];
const INDONESIA_PAN_BOUNDS = [[-16.0, 86.0], [12.0, 148.0]];

function hasCoordinates(point) {
    return point
        && point.lat !== null
        && point.lat !== undefined
        && point.lng !== null
        && point.lng !== undefined
        && Number.isFinite(Number(point.lat))
        && Number.isFinite(Number(point.lng));
}

function isInIndonesiaCorridor(lat, lng) {
    return lat >= -12.5 && lat <= 8.5 && lng >= 93.0 && lng <= 143.0;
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
    let ports = [];

    try {
        shipments = JSON.parse(container.dataset.shipments || '[]');
    } catch {
        shipments = [];
    }

    try {
        ports = JSON.parse(container.dataset.ports || '[]');
    } catch {
        ports = [];
    }

    const hasShipments = Array.isArray(shipments) && shipments.length > 0;
    const hasPorts = Array.isArray(ports) && ports.length > 0;

    if (!hasShipments && !hasPorts) {
        return;
    }

    const isSingle = container.dataset.single === 'true';

    const labels = {
        origin: container.dataset.labelOrigin || 'Origin Port',
        destination: container.dataset.labelDestination || 'Destination Port',
        latest: container.dataset.labelLatest || 'Latest Checkpoint',
        progress: container.dataset.labelProgress || 'Progress',
        noEvents: container.dataset.labelNoEvents || '',
        aisReal: container.dataset.labelAisReal || 'Real AIS',
        aisMock: container.dataset.labelAisMock || 'Simulated AIS (Mock)',
        transit: container.dataset.labelTransit || 'Transit Port',
        status: container.dataset.labelStatus || 'Status',
        speed: container.dataset.labelSpeed || 'Speed',
        course: container.dataset.labelCourse || 'Course',
    };

    const map = L.map(container, {
        scrollWheelZoom: false,
        worldCopyJump: false,
        minZoom: isSingle ? 3 : 4,
        maxZoom: 14,
        maxBounds: isSingle ? [[-60, -170], [72, 175]] : INDONESIA_PAN_BOUNDS,
        maxBoundsViscosity: isSingle ? 0.45 : 0.85,
    });

    // Always open framed squarely on Indonesian archipelago (never global world overview).
    map.fitBounds(INDONESIA_BOUNDS, { padding: [16, 16] });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        noWrap: true,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const domesticBounds = [];
    const singleRouteBounds = [];

    if (hasPorts) {
        ports.forEach((port) => {
            if (!hasCoordinates(port)) {
                return;
            }
            const pLat = Number(port.lat);
            const pLng = Number(port.lng);
            const portLatLng = [pLat, pLng];
            if (isInIndonesiaCorridor(pLat, pLng)) {
                domesticBounds.push(portLatLng);
            }

            L.circleMarker(portLatLng, {
                radius: 4.5,
                color: '#142B45',
                weight: 1.8,
                fillColor: '#0EA5A4',
                fillOpacity: 0.78,
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${escapeHtml(port.city || port.name)}</strong><br>` +
                    `${escapeHtml(port.name || '')}` +
                    (port.unlocode ? ` (${escapeHtml(port.unlocode)})` : '') +
                    (port.url ? `<br><a href="${escapeHtml(port.url)}">${escapeHtml(port.unlocode || 'Port')}</a>` : '')
                );
        });
    }

    shipments.forEach((shipment) => {
        const origin = shipment.origin;
        const destination = shipment.destination;

        if (!hasCoordinates(origin) || !hasCoordinates(destination)) {
            return;
        }

        const originLat = Number(origin.lat);
        const originLng = Number(origin.lng);
        const destLat = Number(destination.lat);
        const destLng = Number(destination.lng);

        const originLatLng = [originLat, originLng];
        const destLatLng = [destLat, destLng];

        singleRouteBounds.push(originLatLng, destLatLng);
        if (isInIndonesiaCorridor(originLat, originLng)) {
            domesticBounds.push(originLatLng);
        }
        if (isInIndonesiaCorridor(destLat, destLng)) {
            domesticBounds.push(destLatLng);
        }

        // Planned sea lane (dashed Navy polyline through transit port calls).
        const plannedPoints = [originLatLng];
        if (Array.isArray(shipment.transit_stops)) {
            shipment.transit_stops.forEach((stop) => {
                if (hasCoordinates(stop)) {
                    const sLat = Number(stop.lat);
                    const sLng = Number(stop.lng);
                    const stopLatLng = [sLat, sLng];
                    plannedPoints.push(stopLatLng);
                    singleRouteBounds.push(stopLatLng);
                    if (isInIndonesiaCorridor(sLat, sLng)) {
                        domesticBounds.push(stopLatLng);
                    }

                    L.circleMarker(stopLatLng, {
                        radius: 4.5,
                        color: '#142B45',
                        weight: 2,
                        fillColor: '#E2E8F0',
                        fillOpacity: 0.95,
                    })
                        .addTo(map)
                        .bindPopup(
                            `<strong>${escapeHtml(labels.transit)}: ${escapeHtml(stop.city)}</strong><br>` +
                            `${escapeHtml(stop.name)}<br>` +
                            `<small>${escapeHtml(labels.status)}: ${escapeHtml(stop.status || 'PLANNED')}</small>`
                        );
                }
            });
        }
        plannedPoints.push(destLatLng);

        L.polyline(plannedPoints, {
            color: '#142B45',
            weight: 2.2,
            opacity: 0.52,
            dashArray: '6 5',
        }).addTo(map);

        // Verified tracking event history (solid Emerald route + amber checkpoint markers).
        const completedPoints = [originLatLng];
        if (Array.isArray(shipment.events)) {
            shipment.events.forEach((ev) => {
                if (hasCoordinates(ev)) {
                    const eLat = Number(ev.lat);
                    const eLng = Number(ev.lng);
                    const pt = [eLat, eLng];
                    completedPoints.push(pt);
                    singleRouteBounds.push(pt);
                    if (isInIndonesiaCorridor(eLat, eLng)) {
                        domesticBounds.push(pt);
                    }

                    L.circleMarker(pt, {
                        radius: 5.5,
                        color: '#142B45',
                        weight: 2,
                        fillColor: '#F2B544',
                        fillOpacity: 0.94,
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
                color: '#15966B',
                weight: 3.4,
                opacity: 0.92,
            }).addTo(map);
        }

        // Vessel AIS marker explicitly styled by Real AIS vs Mock/Simulated AIS source.
        if (shipment.ais_position && hasCoordinates(shipment.ais_position)) {
            const ais = shipment.ais_position;
            const aLat = Number(ais.lat);
            const aLng = Number(ais.lng);
            const aisLatLng = [aLat, aLng];
            singleRouteBounds.push(aisLatLng);
            if (isInIndonesiaCorridor(aLat, aLng)) {
                domesticBounds.push(aisLatLng);
            }

            const isMock = Boolean(ais.is_mock);
            const aisLabel = isMock ? labels.aisMock : labels.aisReal;

            L.circleMarker(aisLatLng, {
                radius: 7.5,
                color: isMock ? '#563CB3' : '#0C7482',
                weight: 2.5,
                dashArray: isMock ? '3 3' : null,
                fillColor: isMock ? '#8066D8' : '#13A6B8',
                fillOpacity: 0.95,
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${escapeHtml(ais.vessel_name)} (IMO ${escapeHtml(ais.imo_number || '-')})</strong><br>` +
                    (ais.mmsi ? `<small>MMSI: ${escapeHtml(ais.mmsi)}</small><br>` : '') +
                    `<strong>${escapeHtml(aisLabel)}</strong> &middot; ${escapeHtml(ais.feed_status)}<br>` +
                    `${escapeHtml(labels.speed)}: ${escapeHtml(ais.speed_knots ?? '-')} kn &middot; ${escapeHtml(labels.course)}: ${escapeHtml(ais.course_deg ?? '-')}&deg;<br>` +
                    (ais.nav_status ? `<small>${escapeHtml(ais.nav_status)}</small><br>` : '') +
                    `<small>AIS: ${escapeHtml(ais.observed_at || '-')}${ais.source_provider ? ` &middot; ${escapeHtml(ais.source_provider)}` : ''}</small>`
                );
        }

        L.circleMarker(originLatLng, {
            radius: 6.5,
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
            radius: 6.5,
            color: '#1D6245',
            weight: 2,
            fillColor: '#15966B',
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

    // National overview remains tightly focused on Indonesian archipelago routes rather than world globe.
    if (isSingle) {
        const allDomestic = singleRouteBounds.every(([lat, lng]) => isInIndonesiaCorridor(lat, lng));
        if (allDomestic && singleRouteBounds.length > 0) {
            map.fitBounds(singleRouteBounds, { padding: [36, 36], maxZoom: 7 });
        } else if (domesticBounds.length > 0) {
            map.fitBounds(domesticBounds.length === 1 ? INDONESIA_BOUNDS : domesticBounds, { padding: [32, 32], maxZoom: 6 });
        } else {
            map.fitBounds(INDONESIA_BOUNDS, { padding: [16, 16] });
        }
    } else if (domesticBounds.length >= 2) {
        map.fitBounds(domesticBounds, { padding: [32, 32], maxZoom: 7 });
    } else {
        map.fitBounds(INDONESIA_BOUNDS, { padding: [16, 16] });
    }

    window.setTimeout(() => {
        map.invalidateSize();
    }, 220);

    window.addEventListener('resize', () => {
        map.invalidateSize();
    }, { passive: true });
});
