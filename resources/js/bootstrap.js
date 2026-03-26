import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Prefix all root-relative API paths with the Vite base URL (/vias)
const _apiBase = import.meta.env.BASE_URL.replace(/\/$/, '');
if (_apiBase) {
    window.axios.interceptors.request.use(config => {
        if (config.url && config.url.startsWith('/')) {
            config.url = _apiBase + config.url;
        }
        return config;
    });
}
