import * as maplibregl from 'maplibre-gl';
import workerUrl from './maplibre-worker.js?worker&url';
import 'maplibre-gl/dist/maplibre-gl.css';

if (typeof maplibregl.setWorkerUrl === 'function' && workerUrl) {
    maplibregl.setWorkerUrl(workerUrl);
}

const REGIONS = {
    global: { center: [20, 16], zoom: 1.45 },
    indonesia: { center: [115.0, -2.2], zoom: 4.35 },
    asia: { center: [109.0, 20.0], zoom: 3.15 },
    europe: { center: [7.5, 51.5], zoom: 3.75 },
    americas: { center: [-82.0, 24.5], zoom: 2.75 },
    other: { center: [36.0, -10.0], zoom: 2.5 },
};

const NAV_STATUS_LABELS = {
    0: 'Underway Using Engine',
    1: 'At Anchor',
    2: 'Not Under Command',
    3: 'Restricted Manoeuvrability',
    4: 'Constrained by Draught',
    5: 'Moored',
    6: 'Aground',
    7: 'Engaged in Fishing',
    8: 'Underway Sailing',
    14: 'AIS-SART Active',
    15: 'Not Defined',
};

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function classifyAge(ageSeconds) {
    if (ageSeconds === null || ageSeconds === undefined || !Number.isFinite(Number(ageSeconds))) {
        return { key: 'UNAVAILABLE', tone: 'slate', color: '#64748B' };
    }
    const age = Math.max(0, Number(ageSeconds));
    if (age <= 900) {
        return { key: 'LIVE', tone: 'emerald', color: '#15966B' };
    }
    if (age <= 10800) {
        return { key: 'DELAYED', tone: 'amber', color: '#D97706' };
    }
    if (age <= 86400) {
        return { key: 'STALE', tone: 'danger', color: '#E11D48' };
    }
    return { key: 'UNAVAILABLE', tone: 'slate', color: '#64748B' };
}

function formatAgeDuration(ageSeconds) {
    if (ageSeconds === null || ageSeconds === undefined || !Number.isFinite(Number(ageSeconds))) {
        return '-';
    }
    const sec = Math.max(0, Math.round(Number(ageSeconds)));
    if (sec < 60) {
        return `${sec}s ago`;
    }
    const min = Math.round(sec / 60);
    if (min < 60) {
        return `${min} min ago`;
    }
    const hr = Math.round(min / 60);
    return `${hr}h ago`;
}

function formatTimestampFromAge(ageSeconds) {
    if (ageSeconds === null || ageSeconds === undefined || !Number.isFinite(Number(ageSeconds))) {
        return '-';
    }
    const d = new Date(Date.now() - Math.max(0, Number(ageSeconds)) * 1000);
    return d.toISOString().replace('T', ' ').slice(0, 19) + ' UTC';
}

document.querySelectorAll('[data-global-ais-map]').forEach((root) => {
    const mapContainer = root.querySelector('[data-global-ais-canvas]');
    if (!mapContainer) {
        return;
    }

    const tilesJsonUrl = root.dataset.tilesJsonUrl || '';
    const tileTemplateUrl = root.dataset.tileTemplateUrl || '';
    const statsUrl = root.dataset.statsUrl || '';
    const vesselDetailBaseUrl = root.dataset.vesselDetailBaseUrl || '';
    const refreshSeconds = Math.max(10, Number(root.dataset.refreshSeconds || 10));

    let demoMarkers = [];
    try {
        demoMarkers = JSON.parse(root.dataset.demoMarkers || '[]');
        if (!Array.isArray(demoMarkers)) {
            demoMarkers = [];
        }
    } catch {
        demoMarkers = [];
    }

    const labels = {
        activeStatus: root.dataset.labelActive || 'LIVE STREAM',
        unavailableStatus: root.dataset.labelUnavailable || 'UNAVAILABLE',
        unnamedVessel: root.dataset.labelUnnamed || 'Vessel',
        noCoverage: root.dataset.labelNoCoverage || 'No active AIS coverage detected in this area.',
        unavailableBanner: root.dataset.labelUnavailableBanner || 'Open Waters AIS vector service is temporarily unavailable. Simulated demo vessels are not substituted as live traffic.',
        demoLabel: root.dataset.labelDemoTag || 'SIMULATED / MOCK AIS',
        realAttribution: 'Open Waters AIS (openwaters.io)',
        clickPrompt: root.dataset.labelClickPrompt || 'Click any real vessel marker on the world map to inspect live AIS telemetry.',
    };

    const statusBadgeEl = root.querySelector('[data-global-ais-status]');
    const globalCountEl = root.querySelector('[data-global-ais-count]');
    const viewportCountEl = root.querySelector('[data-global-ais-viewport-count]');
    const updatedAtEl = root.querySelector('[data-global-ais-updated]');
    const alertBannerEl = root.querySelector('[data-global-ais-alert]');
    const noCoverageEl = root.querySelector('[data-global-ais-nocoverage]');
    const inspectorEl = root.querySelector('[data-global-ais-inspector]');
    const autoRefreshEl = root.querySelector('[data-global-ais-autorefresh]');
    const showMockEl = root.querySelector('[data-global-ais-show-mock]');
    const regionButtons = root.querySelectorAll('[data-ais-region]');

    const setFeedHealthState = (available, message = '') => {
        if (statusBadgeEl) {
            statusBadgeEl.textContent = available ? labels.activeStatus : labels.unavailableStatus;
            statusBadgeEl.className = available ? 'ct-pill ct-pill-emerald' : 'ct-pill ct-pill-amber';
        }
        if (alertBannerEl) {
            if (available) {
                alertBannerEl.hidden = true;
            } else {
                alertBannerEl.textContent = message || labels.unavailableBanner;
                alertBannerEl.hidden = false;
            }
        }
    };

    const touchUpdatedTimestamp = () => {
        if (updatedAtEl) {
            updatedAtEl.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
    };

    const renderInspectorHtml = (vesselData, isMock = false) => {
        if (!inspectorEl) {
            return;
        }

        if (isMock) {
            inspectorEl.innerHTML = `
                <div class="ct-global-ais-detail-head">
                    <strong>${escapeHtml(vesselData.name)}</strong>
                    <span class="ct-pill ct-pill-violet">${escapeHtml(labels.demoLabel)}</span>
                </div>
                <dl class="ct-global-ais-dl">
                    <div><dt>IMO</dt><dd class="ct-tabular">${escapeHtml(vesselData.imo || '-')}</dd></div>
                    <div><dt>MMSI</dt><dd class="ct-tabular">${escapeHtml(vesselData.mmsi || '-')}</dd></div>
                    <div><dt>Koordinat</dt><dd class="ct-tabular">${Number(vesselData.lat).toFixed(4)}, ${Number(vesselData.lng).toFixed(4)}</dd></div>
                    <div><dt>SOG / COG</dt><dd class="ct-tabular">${escapeHtml(vesselData.speed_knots ?? '-')} kn / ${escapeHtml(vesselData.course_deg ?? '-')}&deg;</dd></div>
                    <div><dt>Observasi</dt><dd>${escapeHtml(vesselData.observed_at || '-')}</dd></div>
                    <div><dt>Sumber</dt><dd>MOCK_AIS (Demo Internal)</dd></div>
                </dl>
            `;
            return;
        }

        const freshness = classifyAge(vesselData.age_s);
        const navCode = vesselData.nav_status;
        const navLabel = NAV_STATUS_LABELS[Number(navCode)] ?? (navCode !== undefined && navCode !== null ? `ITU #${navCode}` : '-');
        const speedText = vesselData.sog !== undefined && vesselData.sog !== null && Number(vesselData.sog) < 102.3
            ? `${Number(vesselData.sog).toFixed(1)} kn`
            : '-';
        const cogText = vesselData.cog !== undefined && vesselData.cog !== null && Number(vesselData.cog) < 360
            ? `${Math.round(Number(vesselData.cog))}&deg;`
            : '-';
        const hdgText = vesselData.heading !== undefined && vesselData.heading !== null && Number(vesselData.heading) < 360
            ? `${Math.round(Number(vesselData.heading))}&deg;`
            : '-';
        const pillClass = freshness.key === 'LIVE'
            ? 'ct-pill-emerald'
            : (freshness.key === 'DELAYED' ? 'ct-pill-amber' : (freshness.key === 'STALE' ? 'ct-pill-danger' : 'ct-pill-navy'));

        inspectorEl.innerHTML = `
            <div class="ct-global-ais-detail-head">
                <div>
                    <strong>${escapeHtml(vesselData.name || `${labels.unnamedVessel} (${vesselData.mmsi})`)}</strong>
                    <div class="ct-subcell">MMSI ${escapeHtml(vesselData.mmsi)} ${vesselData.flag ? `&middot; ${escapeHtml(vesselData.flag)}` : ''} ${vesselData.class ? `&middot; Class ${escapeHtml(vesselData.class)}` : ''}</div>
                </div>
                <span class="ct-pill ${pillClass}">${escapeHtml(freshness.key)}</span>
            </div>
            <dl class="ct-global-ais-dl">
                <div><dt>Koordinat</dt><dd class="ct-tabular">${Number(vesselData.lat).toFixed(4)}, ${Number(vesselData.lng).toFixed(4)}</dd></div>
                <div><dt>SOG / COG / HDG</dt><dd class="ct-tabular">${speedText} / ${cogText} / ${hdgText}</dd></div>
                <div><dt>Status Navigasi</dt><dd>${escapeHtml(navLabel)}</dd></div>
                <div><dt>Laporan Terakhir</dt><dd class="ct-tabular">${escapeHtml(formatAgeDuration(vesselData.age_s))} (${escapeHtml(formatTimestampFromAge(vesselData.age_s))})</dd></div>
                <div><dt>Sumber / Stasiun</dt><dd>${escapeHtml(vesselData.source || 'openwaters')} ${vesselData.station ? `(${escapeHtml(vesselData.station)})` : ''}</dd></div>
                <div><dt>Atribusi</dt><dd><a href="https://openwaters.io/ais/#license" target="_blank" rel="noopener noreferrer">${escapeHtml(labels.realAttribution)}</a></dd></div>
            </dl>
            <div data-global-ais-rest-extra class="ct-subcell" style="margin-top:8px;"></div>
        `;
    };

    const map = new maplibregl.Map({
        container: mapContainer,
        style: {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>',
                },
            },
            layers: [
                {
                    id: 'osm-basemap',
                    type: 'raster',
                    source: 'osm',
                },
            ],
        },
        center: REGIONS.global.center,
        zoom: REGIONS.global.zoom,
        minZoom: 1,
        maxZoom: 14,
        renderWorldCopies: true,
    });

    map.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'top-right');

    let upstreamAvailable = false;
    let vectorSourceAdded = false;
    let mapLoaded = false;

    const updateViewportCoverageCount = () => {
        if (!mapLoaded || !vectorSourceAdded || !map.getLayer('openwaters-vessels-circle')) {
            if (viewportCountEl) {
                viewportCountEl.textContent = '0';
            }
            if (noCoverageEl) {
                noCoverageEl.hidden = true;
            }
            return;
        }
        const features = map.queryRenderedFeatures({ layers: ['openwaters-vessels-circle'] });
        const uniqueMmsis = new Set();
        features.forEach((f) => {
            if (f.properties && f.properties.mmsi !== undefined) {
                uniqueMmsis.add(String(f.properties.mmsi));
            }
        });
        const count = uniqueMmsis.size;
        if (viewportCountEl) {
            viewportCountEl.textContent = count.toLocaleString();
        }
        const sourceLoaded = typeof map.isSourceLoaded === 'function' ? map.isSourceLoaded('openwaters-vessels') : true;
        if (noCoverageEl) {
            noCoverageEl.hidden = !(upstreamAvailable && sourceLoaded && count === 0);
        }
    };

    const loadStats = async () => {
        if (!statsUrl) {
            return;
        }
        try {
            const res = await fetch(statsUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) {
                return;
            }
            const json = await res.json();
            if (json.available && globalCountEl) {
                globalCountEl.textContent = Number(json.active_vessels || 0).toLocaleString();
                touchUpdatedTimestamp();
            }
        } catch {
            // Leave existing stats cleanly when offline.
        }
    };

    const buildDemoGeoJson = () => ({
        type: 'FeatureCollection',
        features: demoMarkers.map((d) => ({
            type: 'Feature',
            geometry: { type: 'Point', coordinates: [Number(d.lng), Number(d.lat)] },
            properties: {
                id: d.id,
                name: d.name,
                imo: d.imo,
                mmsi: d.mmsi,
                speed_knots: d.speed_knots,
                course_deg: d.course_deg,
                observed_at: d.observed_at,
                url: d.url,
            },
        })),
    });

    const attachOpenWatersLayer = async () => {
        if (!tilesJsonUrl || !mapLoaded) {
            return;
        }
        try {
            const res = await fetch(tilesJsonUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) {
                setFeedHealthState(false);
                return;
            }
            const tj = await res.json();
            const tiles = Array.isArray(tj.tiles) && tj.tiles.length > 0 ? tj.tiles : [tileTemplateUrl];

            if (!map.getSource('openwaters-vessels')) {
                map.addSource('openwaters-vessels', {
                    type: 'vector',
                    tiles,
                    minzoom: Number(tj.minzoom ?? 0),
                    maxzoom: Math.min(14, Number(tj.maxzoom ?? 14)),
                    attribution: tj.attribution || '<a href="https://openwaters.io/ais/#license" target="_blank" rel="noopener noreferrer">Open Waters AIS</a>',
                });

                map.addLayer({
                    id: 'openwaters-vessels-circle',
                    type: 'circle',
                    source: 'openwaters-vessels',
                    'source-layer': 'vessels',
                    paint: {
                        'circle-radius': ['interpolate', ['linear'], ['zoom'], 1, 3.0, 5, 4.8, 10, 6.8],
                        'circle-color': [
                            'case',
                            ['<=', ['coalesce', ['get', 'age_s'], 999999], 900], '#15966B',
                            ['<=', ['coalesce', ['get', 'age_s'], 999999], 10800], '#F2B544',
                            ['<=', ['coalesce', ['get', 'age_s'], 999999], 86400], '#E11D48',
                            '#64748B',
                        ],
                        'circle-opacity': 0.9,
                        'circle-stroke-color': '#FFFFFF',
                        'circle-stroke-width': ['interpolate', ['linear'], ['zoom'], 1, 0.7, 6, 1.3],
                    },
                });
            }

            vectorSourceAdded = true;
            upstreamAvailable = true;
            setFeedHealthState(true);
            touchUpdatedTimestamp();
        } catch {
            upstreamAvailable = false;
            setFeedHealthState(false);
        }
    };

    map.on('load', async () => {
        mapLoaded = true;

        // Optional simulated MOCK layer kept completely separate from Real Open Waters layer.
        if (demoMarkers.length > 0) {
            map.addSource('demo-mock-vessels', {
                type: 'geojson',
                data: buildDemoGeoJson(),
            });
            map.addLayer({
                id: 'demo-mock-circle',
                type: 'circle',
                source: 'demo-mock-vessels',
                layout: {
                    visibility: showMockEl && showMockEl.checked ? 'visible' : 'none',
                },
                paint: {
                    'circle-radius': 6.5,
                    'circle-color': '#7C3AED',
                    'circle-stroke-color': '#142B45',
                    'circle-stroke-width': 2,
                },
            });
        }

        await Promise.all([attachOpenWatersLayer(), loadStats()]);

        map.on('mouseenter', 'openwaters-vessels-circle', () => { map.getCanvas().style.cursor = 'pointer'; });
        map.on('mouseleave', 'openwaters-vessels-circle', () => { map.getCanvas().style.cursor = ''; });

        map.on('click', 'openwaters-vessels-circle', async (e) => {
            const feature = e.features && e.features[0];
            if (!feature) {
                return;
            }
            const props = feature.properties || {};
            const coords = feature.geometry?.coordinates || [e.lngLat.lng, e.lngLat.lat];
            const lng = Number(coords[0]);
            const lat = Number(coords[1]);
            const mmsi = props.mmsi !== undefined ? String(props.mmsi) : '';
            const freshness = classifyAge(props.age_s);

            const vesselData = { ...props, mmsi, lat, lng };
            renderInspectorHtml(vesselData, false);

            const title = props.name ? escapeHtml(props.name) : `${escapeHtml(labels.unnamedVessel)} (${escapeHtml(mmsi)})`;
            const popupHtml = `
                <div style="font-family:system-ui,sans-serif; min-width:205px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:4px;">
                        <strong style="color:#142B45;">${title}</strong>
                        <span style="padding:1px 6px; border-radius:999px; font-size:10px; font-weight:700; color:#fff; background:${freshness.color};">${escapeHtml(freshness.key)}</span>
                    </div>
                    <div style="font-size:12px; color:#334155;">
                        MMSI: <strong>${escapeHtml(mmsi)}</strong><br>
                        Pos: ${lat.toFixed(4)}, ${lng.toFixed(4)}<br>
                        SOG: ${props.sog !== undefined && Number(props.sog) < 102.3 ? `${Number(props.sog).toFixed(1)} kn` : '-'} &middot;
                        COG: ${props.cog !== undefined && Number(props.cog) < 360 ? `${Math.round(Number(props.cog))}&deg;` : '-'}<br>
                        <small style="color:#64748B;">${escapeHtml(formatAgeDuration(props.age_s))} &middot; Open Waters AIS</small>
                    </div>
                </div>
            `;

            new maplibregl.Popup({ closeButton: true, maxWidth: '280px' })
                .setLngLat([lng, lat])
                .setHTML(popupHtml)
                .addTo(map);

            // Optional REST enrichment strictly for valid 9-digit MMSI without blocking popup.
            if (/^[1-9]\d{8}$/.test(mmsi) && vesselDetailBaseUrl) {
                try {
                    const restRes = await fetch(`${vesselDetailBaseUrl}/${mmsi}`, { headers: { Accept: 'application/json' } });
                    if (restRes.ok) {
                        const detail = await restRes.json();
                        const extraEl = inspectorEl?.querySelector('[data-global-ais-rest-extra]');
                        if (extraEl && detail.available) {
                            const parts = [];
                            if (detail.imo) parts.push(`IMO: ${escapeHtml(detail.imo)}`);
                            if (detail.callsign) parts.push(`Callsign: ${escapeHtml(detail.callsign)}`);
                            if (detail.destination) parts.push(`Dest: ${escapeHtml(detail.destination)}`);
                            if (detail.observed_at_human) parts.push(`REST: ${escapeHtml(detail.observed_at_human)}`);
                            if (detail.matched_fleet_vessel) parts.push(`Armada: ${escapeHtml(detail.matched_fleet_vessel)}`);
                            extraEl.innerHTML = parts.join(' &middot; ');
                        }
                    }
                } catch {
                    // Ignore optional enrichment failure; MVT telemetry remains intact.
                }
            }
        });

        if (map.getLayer('demo-mock-circle')) {
            map.on('mouseenter', 'demo-mock-circle', () => { map.getCanvas().style.cursor = 'pointer'; });
            map.on('mouseleave', 'demo-mock-circle', () => { map.getCanvas().style.cursor = ''; });
            map.on('click', 'demo-mock-circle', (e) => {
                const feature = e.features && e.features[0];
                if (!feature) {
                    return;
                }
                const props = feature.properties || {};
                const coords = feature.geometry?.coordinates || [e.lngLat.lng, e.lngLat.lat];
                renderInspectorHtml({ ...props, lat: coords[1], lng: coords[0] }, true);

                new maplibregl.Popup({ closeButton: true })
                    .setLngLat(coords)
                    .setHTML(
                        `<strong>${escapeHtml(props.name)}</strong><br>` +
                        `<span style="color:#5B21B6; font-weight:700; font-size:11px;">${escapeHtml(labels.demoLabel)}</span><br>` +
                        `<small>IMO ${escapeHtml(props.imo)} &middot; MMSI ${escapeHtml(props.mmsi)}</small>`
                    )
                    .addTo(map);
            });
        }

        updateViewportCoverageCount();
    });

    let coverageTimer = null;
    const scheduleViewportCountUpdate = () => {
        if (coverageTimer) {
            window.clearTimeout(coverageTimer);
        }
        coverageTimer = window.setTimeout(updateViewportCoverageCount, 120);
    };

    map.on('sourcedata', (event) => {
        if (event?.sourceId === 'openwaters-vessels') {
            scheduleViewportCountUpdate();
        }
    });
    map.on('moveend', scheduleViewportCountUpdate);
    map.on('idle', updateViewportCoverageCount);
    map.on('error', (event) => {
        if (event?.sourceId === 'openwaters-vessels') {
            upstreamAvailable = false;
            setFeedHealthState(false);
        }
    });

    regionButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.aisRegion || 'global';
            const preset = REGIONS[key] || REGIONS.global;
            regionButtons.forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            map.flyTo({ center: preset.center, zoom: preset.zoom, duration: 900 });
        });
    });

    if (showMockEl) {
        showMockEl.addEventListener('change', () => {
            if (map.getLayer('demo-mock-circle')) {
                map.setLayoutProperty('demo-mock-circle', 'visibility', showMockEl.checked ? 'visible' : 'none');
            }
        });
    }

    let refreshTick = 0;
    window.setInterval(() => {
        if (document.visibilityState !== 'visible') {
            return;
        }
        if (autoRefreshEl && !autoRefreshEl.checked) {
            return;
        }
        refreshTick++;
        if (vectorSourceAdded && tileTemplateUrl) {
            const src = map.getSource('openwaters-vessels');
            if (src && typeof src.setTiles === 'function') {
                const epochBucket = Math.floor(Date.now() / (refreshSeconds * 1000));
                src.setTiles([`${tileTemplateUrl}?v=${epochBucket}`]);
                touchUpdatedTimestamp();
            }
        } else if (!vectorSourceAdded && mapLoaded) {
            attachOpenWatersLayer();
        }
        if (refreshTick % 3 === 0) {
            loadStats();
        }
    }, refreshSeconds * 1000);

    window.addEventListener('resize', () => { map.resize(); }, { passive: true });
    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        window.setTimeout(() => { map.resize(); }, 280);
    });
});
