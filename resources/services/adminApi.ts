import { AxiosError, type Method } from "axios";
import { http } from "./http.config";

type ApiOptions = {
    signal?: AbortSignal;
    params?: Record<string, string | number | boolean | null | undefined>;
};

type ApiMutationOptions = {
    signal?: AbortSignal;
    body?: unknown;
};

const sanitizeParams = (
    params?: Record<string, string | number | boolean | null | undefined>,
): Record<string, string | number | boolean> | undefined => {
    if (!params) {
        return undefined;
    }

    const entries = Object.entries(params).filter(([, value]) => {
        return value !== null && value !== undefined && value !== "";
    }) as Array<[string, string | number | boolean]>;

    if (entries.length === 0) {
        return undefined;
    }

    return Object.fromEntries(entries);
};

const extractErrorMessage = (
    error: unknown,
    fallback: string,
): string => {
    if (error instanceof AxiosError) {
        return error.response?.data?.message || fallback;
    }

    if (error instanceof Error) {
        return error.message;
    }

    return fallback;
};

export const adminApiGet = async <T>(path: string, options: ApiOptions = {}): Promise<T> => {
    try {
        const response = await http.get<T>(path, {
            params: sanitizeParams(options.params),
            signal: options.signal,
        });

        return response.data;
    } catch (error) {
        throw new Error(extractErrorMessage(error, "Failed to load data."));
    }
};

export const adminApiRequest = async <T>(
    method: "POST" | "PATCH" | "PUT" | "DELETE",
    path: string,
    options: ApiMutationOptions = {},
): Promise<T> => {
    try {
        const response = await http.request<T>({
            url: path,
            method: method as Method,
            data: options.body,
            signal: options.signal,
        });

        return response.data;
    } catch (error) {
        throw new Error(extractErrorMessage(error, "Request failed."));
    }
};
