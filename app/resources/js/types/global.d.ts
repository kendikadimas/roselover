import type { Auth } from '@/types/auth';
import type { SharedShop } from '@/types/shop';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedShop & {
            name: string;
            auth: Auth;
            [key: string]: unknown;
        };
    }
}
