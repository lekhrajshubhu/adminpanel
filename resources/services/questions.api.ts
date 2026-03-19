import { adminApiGet } from "./adminApi";

type ApiParams = Record<string, string | number | boolean | null | undefined>;

export const getQuestions = async <T>(params?: ApiParams): Promise<T> => {
    return adminApiGet<T>("/operations/questions", { params });
};
