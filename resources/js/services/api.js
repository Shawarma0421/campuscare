import axios from 'axios';

const api = axios.create({
    baseURL: '/api/v1',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

// Automatically attach the authentication token.
api.interceptors.request.use((config) => {
    const token = sessionStorage.getItem('campuscare_token');

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    return config;
});

// Handle API responses and errors.
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            sessionStorage.removeItem('campuscare_token');
        }

        return Promise.reject(error);
    }
);

export default api;
