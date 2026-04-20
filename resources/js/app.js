// FocusFlow — Main Entry Point
// CSS and JS are bundled via Vite

import '../css/app.css';

// Axios for CSRF handling (if needed)
import axios from 'axios';
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';