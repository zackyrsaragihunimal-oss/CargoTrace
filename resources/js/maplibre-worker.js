import MapLibreWorker from 'maplibre-gl/dist/maplibre-gl-worker.mjs';

if (typeof self !== 'undefined' && !self.worker && typeof MapLibreWorker === 'function') {
    self.worker = new MapLibreWorker(self);
}
