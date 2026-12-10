import Alpine from 'alpinejs';
import denah from './denah/denah.js';
import bookingForm from './booking-form.js';
import { clock, onboarding } from './home.js';
import initReveal from './reveal.js';
import rdSelect from './ui/select.js';

window.Alpine = Alpine;

Alpine.data('denah', denah);
Alpine.data('rdSelect', rdSelect);
Alpine.data('bookingForm', bookingForm);
Alpine.data('clock', clock);
Alpine.data('onboarding', onboarding);

Alpine.start();

initReveal();
