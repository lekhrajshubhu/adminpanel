import { adminApiGet } from "./adminApi";

type ApiParams = Record<string, string | number | boolean | null | undefined>;

export const getTenants = async <T>(params?: ApiParams): Promise<T> => {
    return adminApiGet<T>("/tenants", { params });
};

export const getTenantDetail = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/tenants/${id}`);
};

export const getTenantServices = async <T>(
    id: number,
    params?: ApiParams,
): Promise<T> => {
    return adminApiGet<T>(`/tenants/${id}/services`, { params });
};
