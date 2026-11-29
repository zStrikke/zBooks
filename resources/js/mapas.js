// Mapas del ciclo del libro (#129). Como en Mi zona (zona.js), los objetos de
// Leaflet viven fuera del estado de Alpine y Leaflet se carga solo donde hace falta.
import { iconoHtml } from './zona';

const ESPERA_BUSQUEDA_MS = 500;
const MINIMO_LETRAS = 3;
const ZOOM_PUNTO = 17;

async function crearMapa(elemento, config, opciones = {}) {
    const L = (await import('leaflet')).default;
    const mapa = L.map(elemento, { scrollWheelZoom: false, ...opciones }).setView(config.centro, config.zoom);
    L.tileLayer(config.teselas, { maxZoom: 19, attribution: config.atribucion }).addTo(mapa);

    return { L, mapa };
}

function icono(L) {
    return L.divIcon({ className: '', html: iconoHtml, iconSize: [28, 38], iconAnchor: [14, 38] });
}

// Liberar: el punto es exacto (es donde está el libro), se mueve tocando el mapa o
// arrastrando la chincheta, y se busca el sitio con el mismo buscador que Mi zona.
export function liberarMapa(config) {
    let L = null;
    let mapa = null;
    let marcador = null;
    let temporizador = null;
    let peticion = null;

    return {
        lat: config.lat,
        lon: config.lon,
        consulta: '',
        resultados: [],
        buscando: false,
        localizando: false,
        aviso: '',

        get tienePunto() {
            return this.lat !== null && this.lon !== null;
        },

        async init() {
            this.$watch('consulta', () => this.programarBusqueda());
            ({ L, mapa } = await crearMapa(this.$refs.mapa, config));
            mapa.on('click', (e) => this.elegir(e.latlng.lat, e.latlng.lng, false));
            this.pintar(true);
        },

        elegir(lat, lon, centrar = true) {
            this.lat = Number(lat.toFixed(6));
            this.lon = Number(lon.toFixed(6));
            this.resultados = [];
            this.aviso = '';
            this.pintar(centrar);
        },

        pintar(centrar) {
            if (!this.tienePunto || !mapa) return;
            const punto = [this.lat, this.lon];
            if (!marcador) {
                marcador = L.marker(punto, { icon: icono(L), draggable: true, keyboard: false }).addTo(mapa);
                marcador.on('dragend', () => {
                    const p = marcador.getLatLng();
                    this.elegir(p.lat, p.lng, false);
                });
            }
            marcador.setLatLng(punto);
            if (centrar) mapa.setView(punto, ZOOM_PUNTO);
        },

        miUbicacion() {
            if (!navigator.geolocation) {
                this.aviso = config.textos.sinGeolocalizacion;
                return;
            }
            this.aviso = '';
            this.localizando = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.localizando = false;
                    this.elegir(pos.coords.latitude, pos.coords.longitude);
                },
                () => {
                    this.localizando = false;
                    this.aviso = config.textos.geolocalizacionDenegada;
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 },
            );
        },

        programarBusqueda() {
            clearTimeout(temporizador);
            if (this.consulta.trim().length < MINIMO_LETRAS) {
                peticion?.abort();
                this.resultados = [];
                this.buscando = false;
                return;
            }
            this.buscando = true;
            temporizador = setTimeout(() => this.buscar(), ESPERA_BUSQUEDA_MS);
        },

        async buscar() {
            peticion?.abort();
            peticion = new AbortController();
            this.aviso = '';
            try {
                const respuesta = await fetch(`${config.urlBusqueda}?q=${encodeURIComponent(this.consulta)}`, {
                    headers: { Accept: 'application/json' },
                    signal: peticion.signal,
                });
                const datos = await respuesta.json();
                this.resultados = datos.results ?? [];
                if (!respuesta.ok) this.aviso = datos.message ?? config.textos.errorBusqueda;
                else if (this.resultados.length === 0) this.aviso = config.textos.sinResultados;
                this.buscando = false;
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.aviso = config.textos.errorBusqueda;
                this.buscando = false;
            }
        },
    };
}

// Ficha: dónde está el libro, sin poder tocar nada. Con punto, una chincheta; con
// solo la ciudad, un círculo, para que no parezca un sitio concreto (#130).
export function fichaMapa(config) {
    return {
        async init() {
            const { L, mapa } = await crearMapa(this.$refs.mapa, config, { dragging: !esTactil(), zoomControl: true });
            const punto = [config.lat, config.lon];
            if (config.ciudad) {
                L.circle(punto, { radius: config.radioCiudad, color: '#4c3ba0', weight: 2.5, dashArray: '8 6', fillOpacity: 0.12 }).addTo(mapa);
                mapa.setView(punto, 12);
            } else {
                L.marker(punto, { icon: icono(L), keyboard: false }).addTo(mapa);
                mapa.setView(punto, 16);
            }
        },
    };
}

// En móvil, arrastrar el mapa con un dedo atrapa el scroll de la página
function esTactil() {
    return window.matchMedia('(pointer: coarse)').matches;
}

// Capturar (#130): ciudad o pueblo con autocompletado, para que la misma ciudad
// se escriba siempre igual. Guarda el nombre corto y su punto aproximado.
export function ciudadBuscador(config) {
    let temporizador = null;
    let peticion = null;
    let L = null;
    let mapa = null;
    let circulo = null;
    let raiz = null;

    return {
        consulta: config.nombre ?? '',
        nombre: config.nombre ?? '',
        lat: config.lat,
        lon: config.lon,
        resultados: [],
        buscando: false,
        aviso: '',

        init() {
            // $refs no sirve aquí: elegir() se llama desde un botón dentro de x-for y
            // ahí $refs no encuentra el mapa. Se guarda la raíz del componente.
            raiz = this.$el;
            this.$watch('consulta', (valor) => {
                // Escribir de nuevo deshace la elección: hay que elegir de la lista
                if (valor !== this.nombre) {
                    this.nombre = '';
                    this.lat = null;
                    this.lon = null;
                }
                this.programar();
            });
            if (this.lat !== null) this.$nextTick(() => this.pintar());
        },

        // Mapa pequeño con la ciudad elegida (#153): el mismo círculo que en la ficha
        async pintar() {
            const elemento = raiz?.querySelector('[x-ref="mapa"]');
            if (this.lat === null || !elemento) return;
            const punto = [this.lat, this.lon];
            if (!mapa) {
                ({ L, mapa } = await crearMapa(elemento, { ...config, centro: punto, zoom: 11 }, { dragging: !esTactil() }));
            }
            circulo ??= L.circle(punto, { radius: config.radioCiudad, color: '#4c3ba0', weight: 2.5, dashArray: '8 6', fillOpacity: 0.12 }).addTo(mapa);
            circulo.setLatLng(punto);
            mapa.invalidateSize();
            mapa.fitBounds(circulo.getBounds(), { padding: [12, 12] });
        },

        elegir(lugar) {
            this.nombre = lugar.name;
            this.consulta = lugar.name;
            this.lat = lugar.latitude;
            this.lon = lugar.longitude;
            this.resultados = [];
            this.$nextTick(() => this.pintar());
        },

        programar() {
            clearTimeout(temporizador);
            if (this.nombre !== '' || this.consulta.trim().length < MINIMO_LETRAS) {
                peticion?.abort();
                this.resultados = [];
                this.buscando = false;
                return;
            }
            this.buscando = true;
            temporizador = setTimeout(() => this.buscar(), ESPERA_BUSQUEDA_MS);
        },

        async buscar() {
            peticion?.abort();
            peticion = new AbortController();
            this.aviso = '';
            try {
                const respuesta = await fetch(`${config.url}?q=${encodeURIComponent(this.consulta)}`, {
                    headers: { Accept: 'application/json' },
                    signal: peticion.signal,
                });
                const datos = await respuesta.json();
                this.resultados = datos.results ?? [];
                if (!respuesta.ok) this.aviso = datos.message ?? config.textos.error;
                else if (this.resultados.length === 0) this.aviso = config.textos.sinResultados;
                this.buscando = false;
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.aviso = config.textos.error;
                this.buscando = false;
            }
        },
    };
}
