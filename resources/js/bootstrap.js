import axios from 'axios';
import { setupDatatableReloadInterceptor } from '@DS/Utils/datatableReload';
window.axios = axios;
setupDatatableReloadInterceptor(axios);

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

// Ambil token dari meta tag jika diperlukan untuk request Axios non-Inertia
const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
} else {
    console.error('CSRF token meta tag not found.');
}

