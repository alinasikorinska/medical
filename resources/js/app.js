import './bootstrap';
import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

window.Alpine = Alpine;
Alpine.start();

window.flatpickr = flatpickr;

import './pages/auth';
import './pages/patient-dashboard';
import './pages/admin-messages';
import './pages/doctor-profile';
import './pages/doctor-settings';
import './pages/admin-appointments';
