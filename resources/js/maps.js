// Mapas del ciclo del libro (#129). Como en Mi zona (zone.js), los objetos de
// Leaflet viven fuera del estado de Alpine y Leaflet se carga solo donde hace falta.
import { iconHtml } from './zone';

const ESPERA_BUSQUEDA_MS = 500;
const MINIMO_LETRAS = 3;
const ZOOM_PUNTO = 17;

async function createMap(elemento, config, opciones = {}) {
    const L = (await import('leaflet')).default;
    const map = L.map(elemento, { scrollWheelZoom: false, ...opciones }).setView(config.center, config.zoom);
    L.tileLayer(config.tiles, { maxZoom: 19, attribution: config.attribution }).addTo(map);

    return { L, map };
}

function icono(L) {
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
                marker = L.marker(point, { icon: icono(L), draggable: true, keyboard: false }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    this.choose(p.lat, p.lng, false);
                });
            }
            marker.setLatLng(point);
            if (recenter) map.setView(point, ZOOM_PUNTO);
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
            if (this.query.trim().length < MINIMO_LETRAS) {
                request?.abort();
                this.results = [];
                this.searching = false;
                return;
            }
            this.searching = true;
            timer = setTimeout(() => this.search(), ESPERA_BUSQUEDA_MS);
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
                L.marker(point, { icon: icono(L), keyboard: false }).addTo(map);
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
            this.$watch('query', (valor) => {
                // Escribir de nuevo deshace la elección: hay que elegir de la lista
                if (valor !== this.name) {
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
            const elemento = root?.querySelector('[x-ref="map"]');
            if (this.lat === null || !elemento) return;
            const point = [this.lat, this.lon];
            if (!map) {
                ({ L, map } = await createMap(elemento, { ...config, center: point, zoom: 11 }, { dragging: !isTouch() }));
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
            if (this.name !== '' || this.query.trim().length < MINIMO_LETRAS) {
                request?.abort();
                this.results = [];
                this.searching = false;
                return;
            }
            this.searching = true;
            timer = setTimeout(() => this.search(), ESPERA_BUSQUEDA_MS);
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
