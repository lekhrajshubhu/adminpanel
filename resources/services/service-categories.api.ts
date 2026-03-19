import { adminApiGet } from "./adminApi";

type ApiParams = Record<string, string | number | boolean | null | undefined>;

export const getServiceCategories = async <T>(
    params?: ApiParams,
): Promise<T> => {
    return adminApiGet<T>("/operations/service-categories", { params });
};

export const getServiceCategoryDetail = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/operations/service-categories/${id}`);
};
