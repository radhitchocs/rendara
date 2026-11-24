import Alpine from 'alpinejs';
import mapSection from './map/map-section.js';
import initReveal from './reveal.js';

window.Alpine = Alpine;

Alpine.data('mapSection', mapSection);

Alpine.start();

initReveal();
