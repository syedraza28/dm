import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap/dist/js/bootstrap.bundle.min.js'


// In your main.js or wherever you configure axios
import axios from 'axios';

// Set base URL for API
axios.defaults.baseURL = 'http://127.0.0.1:8000/api';
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['Content-Type'] = 'application/json';
axios.defaults.timeout = 30000;

// Add request interceptor for debugging
axios.interceptors.request.use(request => {
    console.log('API Request:', request.method.toUpperCase(), request.url);
    return request;
});

// Add response interceptor for debugging
axios.interceptors.response.use(
    response => {
        console.log('API Response:', response.status, response.config.url);
        return response;
    },
    error => {
        console.error('API Error:', error.response?.status, error.response?.data?.error || error.message);
        return Promise.reject(error);
    }
);
console.log('App starting')
console.log('Router:', router)

const app = createApp(App)
app.use(router)
app.mount('#app')

console.log('App mounted')