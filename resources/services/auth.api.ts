import { http } from "./http.config";

export type AdminLoginPayload = {
    email: string;
    password: string;
};

export const loginAdmin = async <T>(
    payload: AdminLoginPayload,
): Promise<T> => {
    const response = await http.post<T>("/auth/login", payload);
    return response.data;
};

export const getAdminMe = async <T>(): Promise<T> => {
    const response = await http.get<T>("/auth/me");
    return response.data;
};

export const logoutAdmin = async <T>(): Promise<T> => {
    const response = await http.post<T>("/auth/logout");
    return response.data;
};
