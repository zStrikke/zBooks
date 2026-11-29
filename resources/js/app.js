// Alpine.js llega incluido con Livewire 4: no hace falta importarlo aquí.
import { zoneMap } from './zone';
import { cityPicker, journeyMap, nearbyMap, releaseMap, whereaboutsMap } from './maps';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('zoneMap', zoneMap);
    window.Alpine.data('releaseMap', releaseMap);
    window.Alpine.data('whereaboutsMap', whereaboutsMap);
    window.Alpine.data('cityPicker', cityPicker);
    window.Alpine.data('journeyMap', journeyMap);
    window.Alpine.data('nearbyMap', nearbyMap);
});
