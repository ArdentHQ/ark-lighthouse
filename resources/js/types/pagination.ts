import type { QueryParams, RouteQueryOptions } from '@/wayfinder';

export type ListRoute = {
    url: (options?: RouteQueryOptions) => string;
};

export type ListQuery = QueryParams;

export type PaginatedResource<T> = {
    data: T[];
    links: {
        first: string;
        last: string;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
};
