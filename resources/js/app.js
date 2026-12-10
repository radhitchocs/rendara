import Alpine from 'alpinejs';
import denah from './denah/denah.js';
import bookingForm from './booking-form.js';
import initReveal from './reveal.js';
import rdSelect from './ui/select.js';

window.Alpine = Alpine;

Alpine.data('denah', denah);
Alpine.data('rdSelect', rdSelect);
Alpine.data('bookingForm', bookingForm);

Alpine.start();

initReveal();
