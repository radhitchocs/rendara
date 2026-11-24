import Alpine from 'alpinejs';
import mapSection from './map/map-section.js';
import initReveal from './reveal.js';
import initSplash from './splash.js';
import rdSelect from './ui/select.js';

window.Alpine = Alpine;

Alpine.data('mapSection', mapSection);
Alpine.data('rdSelect', rdSelect);

Alpine.start();

initSplash();
initReveal();
