// Alpine.js llega incluido con Livewire 4: no hace falta importarlo aquí.
import { zonaMapa } from './zona';
import { ciudadBuscador, fichaMapa, liberarMapa } from './mapas';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('zonaMapa', zonaMapa);
    window.Alpine.data('liberarMapa', liberarMapa);
    window.Alpine.data('fichaMapa', fichaMapa);
    window.Alpine.data('ciudadBuscador', ciudadBuscador);
});
