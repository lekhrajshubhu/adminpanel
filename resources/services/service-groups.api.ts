import { adminApiGet, adminApiRequest } from "./adminApi";

type ApiParams = Record<string, string | number | boolean | null | undefined>;

export const getServiceGroups = async <T>(params?: ApiParams): Promise<T> => {
    return adminApiGet<T>("/operations/service-groups", { params });
};

export const getServiceGroupDetail = async <T>(id: number): Promise<T> => {
    return adminApiGet<T>(`/operations/service-groups/${id}`);
};

export const attachServiceGroupQuestion = async <T>(
    groupId: number,
    body: {
        question_id: number;
        sort_order: number;
        is_start: boolean;
    },
): Promise<T> => {
    return adminApiRequest<T>("POST", `/operations/service-groups/${groupId}/questions`, {
        body,
    });
};

export const updateServiceGroupQuestion = async <T>(
    groupId: number,
    questionId: number,
    body: {
        sort_order: number;
        is_start: boolean;
    },
): Promise<T> => {
    return adminApiRequest<T>(
        "PATCH",
        `/operations/service-groups/${groupId}/questions/${questionId}`,
        { body },
    );
};

export const removeServiceGroupQuestion = async <T>(
    groupId: number,
    questionId: number,
): Promise<T> => {
    return adminApiRequest<T>("DELETE", `/operations/service-groups/${groupId}/questions/${questionId}`);
};
