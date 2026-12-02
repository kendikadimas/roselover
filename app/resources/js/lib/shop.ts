import { usePage } from '@inertiajs/react';

export function formatMoney(amount: number, code: string, locale: string): string {
    const decimals = code === 'IDR' ? 0 : 2;

    return new Intl.NumberFormat(locale === 'en' ? 'en-US' : 'id-ID', {
        style: 'currency',
        currency: code,
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(amount);
}

/** Terjemahan, URL berbahasa, dan format harga dari props bersama. */
export function useShop() {
    const { messages, locale, currency } = usePage().props;

    return {
        locale,
        currency,
        t: (key: string, params: Record<string, string | number> = {}): string =>
            Object.entries(params).reduce(
                (text, [name, value]) => text.replace(`:${name}`, String(value)),
                messages[key] ?? key,
            ),
        url: (path = ''): string =>
            `${locale === 'en' ? '/en' : ''}/${path}`.replace(/(.)\/$/, '$1'),
        /** Harga katalog selalu IDR; dikonversi ke mata uang tampilan. */
        money: (idr: number): string =>
            formatMoney(idr / currency.rate, currency.code, locale),
        format: (amount: number, code: string): string =>
            formatMoney(amount, code, locale),
    };
}
