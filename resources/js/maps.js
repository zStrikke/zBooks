// Mapas del ciclo del libro (#129). Como en Mi zona (zone.js), los objetos de
// Leaflet viven fuera del estado de Alpine y Leaflet se carga solo donde hace falta.
import { iconHtml } from './zone';

const SEARCH_DELAY_MS = 500;
const MIN_LETTERS = 3;
const POINT_ZOOM = 17;

async function createMap(element, config, options = {}) {
    const L = (await import('leaflet')).default;
    const map = L.map(element, { scrollWheelZoom: false, ...options }).setView(config.center, config.zoom);
    L.tileLayer(config.tiles, { maxZoom: 19, attribution: config.attribution }).addTo(map);

    return { L, map };
}

function icon(L) {
    return L.divIcon({ className: '', html: iconHtml, iconSize: [28, 38], iconAnchor: [14, 38] });
}

// Liberar: el point es exacto (es donde está el libro), se mueve tocando el mapa o
// arrastrando la chincheta, y se busca el sitio con el mismo buscador que Mi zona.
export function releaseMap(config) {
    let L = null;
    let map = null;
    let marker = null;
    let timer = null;
    let request = null;

    return {
        lat: config.lat,
        lon: config.lon,
        query: '',
        results: [],
        searching: false,
        locating: false,
        notice: '',

        get hasPoint() {
            return this.lat !== null && this.lon !== null;
        },

        async init() {
            this.$watch('query', () => this.scheduleSearch());
            ({ L, map } = await createMap(this.$refs.map, config));
            map.on('click', (e) => this.choose(e.latlng.lat, e.latlng.lng, false));
            this.paint(true);
        },

        choose(lat, lon, recenter = true) {
            this.lat = Number(lat.toFixed(6));
            this.lon = Number(lon.toFixed(6));
            this.results = [];
            this.notice = '';
            this.paint(recenter);
        },

        paint(recenter) {
            if (!this.hasPoint || !map) return;
            const point = [this.lat, this.lon];
            if (!marker) {
                marker = L.marker(point, { icon: icon(L), draggable: true, keyboard: false }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    this.choose(p.lat, p.lng, false);
                });
            }
            marker.setLatLng(point);
            if (recenter) map.setView(point, POINT_ZOOM);
        },

        useMyLocation() {
            if (!navigator.geolocation) {
                this.notice = config.texts.noGeolocation;
                return;
            }
            this.notice = '';
            this.locating = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.locating = false;
                    this.choose(pos.coords.latitude, pos.coords.longitude);
                },
                () => {
                    this.locating = false;
                    this.notice = config.texts.geolocationDenied;
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 },
            );
        },

        scheduleSearch() {
            clearTimeout(timer);
            if (this.query.trim().length < MIN_LETTERS) {
                request?.abort();
                this.results = [];
                this.searching = false;
                return;
            }
            this.searching = true;
            timer = setTimeout(() => this.search(), SEARCH_DELAY_MS);
        },

        async search() {
            request?.abort();
            request = new AbortController();
            this.notice = '';
            try {
                const response = await fetch(`${config.searchUrl}?q=${encodeURIComponent(this.query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });
                const data = await response.json();
                this.results = data.results ?? [];
                if (!response.ok) this.notice = data.message ?? config.texts.searchError;
                else if (this.results.length === 0) this.notice = config.texts.noResults;
                this.searching = false;
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.notice = config.texts.searchError;
                this.searching = false;
            }
        },
    };
}

// Ficha: dónde está el libro, sin poder tocar nada. Con point, una chincheta; con
// solo la ciudad, un círculo, para que no parezca un sitio concreto (#130).
export function whereaboutsMap(config) {
    return {
        async init() {
            const { L, map } = await createMap(this.$refs.map, config, { dragging: !isTouch(), zoomControl: true });
            const point = [config.lat, config.lon];
            if (config.isCity) {
                L.circle(point, { radius: config.cityRadius, color: '#4c3ba0', weight: 2.5, dashArray: '8 6', fillOpacity: 0.12 }).addTo(map);
                map.setView(point, 12);
            } else {
                L.marker(point, { icon: icon(L), keyboard: false }).addTo(map);
                map.setView(point, 16);
            }
        },
    };
}

// En móvil, arrastrar el mapa con un dedo atrapa el scroll de la página
function isTouch() {
    return window.matchMedia('(pointer: coarse)').matches;
}

// Capturar (#130): ciudad o pueblo con autocompletado, para que la misma ciudad
// se escriba siempre igual. Guarda el nombre corto y su point aproximado.
export function cityPicker(config) {
    let timer = null;
    let request = null;
    let L = null;
    let map = null;
    let circle = null;
    let root = null;

    return {
        query: config.name ?? '',
        name: config.name ?? '',
        lat: config.lat,
        lon: config.lon,
        results: [],
        searching: false,
        notice: '',

        init() {
            // $refs no sirve aquí: elegir() se llama desde un botón dentro de x-for y
            // ahí $refs no encuentra el mapa. Se guarda la raíz del componente.
            root = this.$el;
            this.$watch('query', (value) => {
                // Escribir de nuevo deshace la elección: hay que elegir de la lista
                if (value !== this.name) {
                    this.name = '';
                    this.lat = null;
                    this.lon = null;
                }
                this.schedule();
            });
            if (this.lat !== null) this.$nextTick(() => this.paint());
        },

        // Mapa pequeño con la ciudad elegida (#153): el mismo círculo que en la ficha
        async paint() {
            const element = root?.querySelector('[x-ref="map"]');
            if (this.lat === null || !element) return;
            const point = [this.lat, this.lon];
            if (!map) {
                ({ L, map } = await createMap(element, { ...config, center: point, zoom: 11 }, { dragging: !isTouch() }));
            }
            circle ??= L.circle(point, { radius: config.cityRadius, color: '#4c3ba0', weight: 2.5, dashArray: '8 6', fillOpacity: 0.12 }).addTo(map);
            circle.setLatLng(point);
            map.invalidateSize();
            map.fitBounds(circle.getBounds(), { padding: [12, 12] });
        },

        choose(place) {
            this.name = place.name;
            this.query = place.name;
            this.lat = place.latitude;
            this.lon = place.longitude;
            this.results = [];
            this.$nextTick(() => this.paint());
        },

        schedule() {
            clearTimeout(timer);
            if (this.name !== '' || this.query.trim().length < MIN_LETTERS) {
                request?.abort();
                this.results = [];
                this.searching = false;
                return;
            }
            this.searching = true;
            timer = setTimeout(() => this.search(), SEARCH_DELAY_MS);
        },

        async search() {
            request?.abort();
            request = new AbortController();
            this.notice = '';
            try {
                const response = await fetch(`${config.url}?q=${encodeURIComponent(this.query)}`, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });
                const data = await response.json();
                this.results = data.results ?? [];
                if (!response.ok) this.notice = data.message ?? config.texts.error;
                else if (this.results.length === 0) this.notice = config.texts.noResults;
                this.searching = false;
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.notice = config.texts.error;
                this.searching = false;
            }
        },
    };
}

// Viaje (#171): paradas numeradas, línea recta entre las que tienen sitio y, para
// las que no lo tienen, una «?» sobre una curva punteada entre sus vecinas.
const ROUTE_COLOR = '#1e7a6e';
const STAMP_COLOR = '#4c3ba0';

function stopIcon(L, stop) {
    const ring = stop.last ? ' box-shadow:0 0 0 3px #f5c842;' : '';
    const look = {
        point: `background:${STAMP_COLOR};color:#fff;`,
        city: `background:#ece9f8;color:${STAMP_COLOR};border:2px dashed ${STAMP_COLOR};`,
        unknown: 'background:#fff;color:#4a5563;border:2px dashed #4a5563;',
    }[stop.kind ?? 'unknown'];
    const html = `<span class="journey-stop" style="display:flex;width:28px;height:28px;align-items:center;justify-content:center;`
        + `border-radius:9999px;font:700 13px/1 sans-serif;${look}${ring}">${stop.kind ? stop.number : '?'}</span>`;

    return L.divIcon({ className: '', html, iconSize: [28, 28], iconAnchor: [14, 14] });
}

// Punto de una curva cuadrática de a a b, abombada hacia un lado (en píxeles del mapa)
function bend(map, a, b, t) {
    const pa = map.latLngToLayerPoint(a);
    const pb = map.latLngToLayerPoint(b);
    const mid = pa.add(pb).divideBy(2);
    const normal = { x: -(pb.y - pa.y) * 0.35, y: (pb.x - pa.x) * 0.35 };
    const control = mid.add([normal.x, normal.y]);
    const x = (1 - t) ** 2 * pa.x + 2 * (1 - t) * t * control.x + t ** 2 * pb.x;
    const y = (1 - t) ** 2 * pa.y + 2 * (1 - t) * t * control.y + t ** 2 * pb.y;

    return map.layerPointToLatLng([x, y]);
}

// Tramos del viaje: [desde, hasta, paradas sin sitio entre medias]
function legs(stops) {
    const result = [];
    let from = null;
    let unknown = [];
    for (const stop of stops) {
        if (!stop.kind) {
            unknown.push(stop);
            continue;
        }
        if (from || unknown.length) result.push([from, stop, unknown]);
        from = stop;
        unknown = [];
    }
    if (unknown.length) result.push([from, null, unknown]);

    return result;
}

function drawLeg(L, map, [from, to, unknown]) {
    const a = from && [from.lat, from.lon];
    const b = to && [to.lat, to.lon];
    if (a && b && !unknown.length) {
        L.polyline([a, b], { color: ROUTE_COLOR, weight: 3.5 }).addTo(map);
        return;
    }
    // Sin una de las dos puntas, la «?» se queda cerca de la que hay
    const start = a ?? map.layerPointToLatLng(map.latLngToLayerPoint(b).subtract([70, 50]));
    const end = b ?? map.layerPointToLatLng(map.latLngToLayerPoint(a).add([70, -50]));
    const curve = Array.from({ length: 25 }, (_, i) => bend(map, start, end, i / 24));
    L.polyline(curve, { color: ROUTE_COLOR, weight: 3, opacity: 0.55, dashArray: '2 7', lineCap: 'round' }).addTo(map);
    unknown.forEach((stop, i) => {
        const at = b && a ? bend(map, a, b, (i + 1) / (unknown.length + 1)) : (b ? start : end);
        L.marker(at, { icon: stopIcon(L, stop), keyboard: false }).addTo(map);
    });
}

export function journeyMap(config) {
    return {
        async init() {
            const { L, map } = await createMap(this.$refs.map, config, { dragging: !isTouch() });
            const located = config.stops.filter((s) => s.kind);
            if (located.length === 1 && config.stops.length === 1) {
                drawSingle(L, map, located[0], config);
                return;
            }
            map.fitBounds(L.latLngBounds(located.map((s) => [s.lat, s.lon])), { padding: [48, 48], maxZoom: 13, animate: false });
            located.filter((s) => s.kind === 'city').forEach((s) => {
                L.circle([s.lat, s.lon], { radius: config.cityRadius, color: STAMP_COLOR, weight: 2, dashArray: '6 5', fillOpacity: 0.1 }).addTo(map);
            });
            legs(config.stops).forEach((leg) => drawLeg(L, map, leg));
            located.forEach((s) => L.marker([s.lat, s.lon], { icon: stopIcon(L, s), keyboard: false }).addTo(map));
        },
    };
}

// Una sola parada: la chincheta (o el círculo de la ciudad), como en «Dónde está»
function drawSingle(L, map, stop, config) {
    const point = [stop.lat, stop.lon];
    if (stop.kind === 'city') {
        L.circle(point, { radius: config.cityRadius, color: STAMP_COLOR, weight: 2.5, dashArray: '8 6', fillOpacity: 0.12 }).addTo(map);
        map.setView(point, 12);
    } else {
        L.marker(point, { icon: icon(L), keyboard: false }).addTo(map);
        map.setView(point, 15);
    }
}

// Libros cerca (#172): el radio de Mi zona, su centro y los libros numerados como en la lista
export function nearbyMap(config) {
    return {
        async init() {
            const { L, map } = await createMap(this.$refs.map, config, { dragging: !isTouch() });
            const zone = L.circle(config.center, { radius: config.radius, color: STAMP_COLOR, weight: 2.5, fillOpacity: 0.1 }).addTo(map);
            const dot = '<span style="display:block;width:16px;height:16px;border-radius:9999px;border:2px dashed #4c3ba0;background:#ece9f8"></span>';
            L.marker(config.center, { icon: L.divIcon({ className: '', html: dot, iconSize: [16, 16], iconAnchor: [8, 8] }), keyboard: false }).addTo(map);
            config.books.forEach((book) => {
                L.marker([book.lat, book.lon], { icon: stopIcon(L, { ...book, kind: 'point' }), keyboard: false }).addTo(map);
            });
            map.fitBounds(zone.getBounds(), { padding: [16, 16], animate: false });
        },
    };
}
