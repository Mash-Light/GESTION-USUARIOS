import axios from 'axios';

export const api = axios.create({
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    withCredentials: true,
    withXSRFToken: true,
});
api.interceptors.response.use(
    (response) => response,
    (error) => {
        if ([401, 419].includes(error.response?.status)) {
            window.dispatchEvent(new CustomEvent('session-expired'));
        }
        if (error.response?.data?.code === 'password_change_required') {
            window.dispatchEvent(new CustomEvent('password-change-required'));
        }
        return Promise.reject(error);
    },
);
export const getErrorMessage = (error) =>
    error.response?.data?.message ||
    Object.values(error.response?.data?.errors || {})[0]?.[0] ||
    'No se pudo completar la operación.';
