export type UserRole = 'admin' | 'user';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type UserPermissions = {
    canAccessAdmin: boolean;
};

export type Auth = {
    user: User;
    permissions: UserPermissions;
    delegatesCount: number;
};
