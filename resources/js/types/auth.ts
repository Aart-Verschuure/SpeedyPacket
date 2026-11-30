export type User = {
    id: number;
    name: string;
    username?: string | null;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    street?: string | null;
    house_number?: string | null;
    postalcode?: string | null;
    city?: string | null;
    phone_number?: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Role =
    | 'ontvanger'
    | 'verzender'
    | 'coordinator'
    | 'magazijnmedewerker'
    | 'koerier'
    | 'beheerder';

export type Auth = {
    user: User;
    role: Role | null;
    roleLabel: string | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
