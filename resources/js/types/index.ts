export interface AuthPermissions {
    admin: boolean;
    comercial: boolean;
    configuracion: boolean;
    operaciones: boolean;
    combustible: boolean;
    carga: boolean;
    sat: boolean;
    seguridad: boolean;
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: string;
    permissions: AuthPermissions;
}

export interface SharedPageProps {
    appName: string;
    assets: {
        logoLight: string;
        logoDark: string;
        adminUrl: string;
        publicUrl: string;
    };
    auth: {
        user: AuthUser | null;
    };
    flash: {
        success?: string | null;
        error?: string | null;
        warning?: string | null;
        info?: string | null;
    };
    [key: string]: unknown;
}
