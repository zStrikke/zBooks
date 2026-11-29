// Mi zona (#18): mapa de Leaflet con el point y el radio de la zona habitual.
// El mapa vive fuera del estado de Alpine: sus objetos no deben ser reactivos.
// Leaflet se carga solo en la página que tiene el mapa (import dinámico).

// Mismo redondeo que App\Geo\ApproximateLocation: el mapa enseña el point que se guardará
const GRID_METERS = 250;
const METERS_PER_DEGREE = 111320;

// El buscador espera a que se deje de escribir: Nominatim admite una petición por segundo
const SEARCH_DELAY_MS = 500;
const MIN_LETTERS = 3;

export function roundToGrid(lat, lon) {
    const latStep = GRID_METERS / METERS_PER_DEGREE;
    const roundedLat = Math.round(lat / latStep) * latStep;
    const lonStep = latStep / Math.max(Math.cos((roundedLat * Math.PI) / 180), 0.01);
    let roundedLon = Math.round(lon / lonStep) * lonStep;
    if (roundedLon > 180) roundedLon -= 360;

    return [Number(roundedLat.toFixed(6)), Number(Math.max(roundedLon, -180).toFixed(6))];
}

export const iconHtml = '<svg width="28" height="38" viewBox="0 0 28 38" aria-hidden="true"><path d="M14 0C6.3 0 0 6.1 0 13.7 0 24 14 38 14 38s14-14 14-24.3C28 6.1 21.7 0 14 0z" fill="#4c3ba0"/><circle cx="14" cy="13.5" r="5.5" fill="#f5c842"/></svg>';

export function zoneMap(config) {
    let L = null;
    let map = null;
    let marker = null;
    let circle = null;
    let timer = null;
    let request = null;

    return {
        lat: config.lat,
        lon: config.lon,
        // En kilómetros en la pantalla; el formulario envía metros (radius_m)
        radius: config.radius,
        source: config.source,
        query: '',
        results: [],
        searching: false,
        locating: false,
        notice: '',

        get hasPoint() {
            return this.lat !== null && this.lon !== null;
        },

        get radiusMeters() {
            return Math.round(Number(this.radius) * 1000);
        },

        get radiusText() {
            return Number(this.radius).toLocaleString(config.locale, { maximumFractionDigits: 1 });
        },

        async init() {
            this.$watch('radius', () => this.paint());
            this.$watch('query', () => this.scheduleSearch());

            L = (await import('leaflet')).default;
            map = L.map(this.$refs.map, { scrollWheelZoom: false }).setView(config.center, config.zoom);
            L.tileLayer(config.tiles, { maxZoom: 18, attribution: config.attribution }).addTo(map);
            map.on('click', (e) => this.choose(e.latlng.lat, e.latlng.lng, 'map'));

            this.paint();
        },

        choose(lat, lon, origin) {
            [this.lat, this.lon] = roundToGrid(lat, lon);
            this.source = origin;
            this.results = [];
            this.notice = '';
            this.paint();
        },

        paint() {
            if (!this.hasPoint || !map) return;
            const point = [this.lat, this.lon];

            const icon = L.divIcon({ className: '', html: iconHtml, iconSize: [28, 38], iconAnchor: [14, 38] });
            marker ??= L.marker(point, { icon: icon, keyboard: false }).addTo(map);
            circle ??= L.circle(point, { color: '#4c3ba0', weight: 2.5, fillOpacity: 0.12 }).addTo(map);
            marker.setLatLng(point);
            circle.setLatLng(point).setRadius(this.radiusMeters);
            map.fitBounds(circle.getBounds(), { padding: [16, 16] });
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
                    this.choose(pos.coords.latitude, pos.coords.longitude, 'geolocation');
                },
                () => {
                    this.locating = false;
                    this.notice = config.texts.geolocationDenied;
                },
                { enableHighAccuracy: false, timeout: 15000, maximumAge: 60000 },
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
                // Una búsqueda cancelada porque se siguió escribiendo no es un error
                if (error.name === 'AbortError') return;
                this.notice = config.texts.searchError;
                this.searching = false;
            }
        },
    };
}
