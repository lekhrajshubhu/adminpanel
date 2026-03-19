import axios, { AxiosError } from "axios";
import { clearAuthSession as clearAdminAuth, getAccessToken as getAdminToken } from "./adminAuth";

const handleUnauthorized = (): void => {
    clearAdminAuth();
    sessionStorage.setItem(
        "adminpanel_auth_error",
        "Your session has expired. Please sign in again.",
    );

    if (!window.location.pathname.endsWith("/login")) {
        window.location.assign("/admin-panel/login");
    }
};

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || "/";

export const http = axios.create({
    baseURL: apiBaseUrl,
    headers: {
        Accept: "application/json",
    },
});

http.interceptors.request.use((config) => {
    const token = getAdminToken();

    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }

    if (config.url && !config.url.startsWith("http") && !config.url.startsWith("//")) {
        const adminPrefix = "api/v1/admin";
        const normalizedUrl = config.url.startsWith("/") ? config.url.substring(1) : config.url;

        if (!normalizedUrl.startsWith(adminPrefix)) {
            config.url = `/${adminPrefix}/${normalizedUrl}`;
        }
    }

    return config;
});

http.interceptors.response.use(
    (response) => response,
    (error: AxiosError<{ message?: string }>) => {
        if (error.response?.status === 401) {
            handleUnauthorized();
        }

        return Promise.reject(error);
    },
);
