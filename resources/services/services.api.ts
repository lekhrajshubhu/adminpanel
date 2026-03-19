import { adminApiGet, adminApiRequest } from "./adminApi";

type ApiParams = Record<string, string | number | boolean | null | undefined>;

export const getServiceFilters = async <T>(): Promise<T> => {
    return adminApiGet<T>("/operations/service-filters");
};

export const getServices = async <T>(params?: ApiParams): Promise<T> => {
    return adminApiGet<T>("/operations/services", { params });
};

export const getServiceDetail = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/operations/services/${id}`);
};

export const getServiceOverview = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/operations/services/${id}/overview`);
};

export const getServiceQuestions = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/operations/services/${id}/questions`);
};

export const getServiceTenants = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/operations/services/${id}/tenants`);
};

export const getServiceItemQuestionsFlow = async <T>(
    serviceSlug: string,
): Promise<T> => {
    return adminApiGet<T>(`/service-items/${serviceSlug}/questions`);
};

export const attachServiceQuestion = async <T>(
    serviceId: number,
    body: {
        question_id: number;
        sort_order: number;
        is_start: boolean;
    },
): Promise<T> => {
    return adminApiRequest<T>("POST", `/operations/services/${serviceId}/questions`, {
        body,
    });
};

export const updateServiceQuestion = async <T>(
    serviceId: number,
    questionId: number,
    body: {
        sort_order: number;
        is_start: boolean;
    },
): Promise<T> => {
    return adminApiRequest<T>(
        "PATCH",
        `/operations/services/${serviceId}/questions/${questionId}`,
        { body },
    );
};

export const removeServiceQuestion = async <T>(
    serviceId: number,
    questionId: number,
): Promise<T> => {
    return adminApiRequest<T>("DELETE", `/operations/services/${serviceId}/questions/${questionId}`);
};
