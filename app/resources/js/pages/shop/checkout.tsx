import { Head, router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent, InputHTMLAttributes } from 'react';
import { useShop } from '@/lib/shop';
import type { CartLine, Totals } from '@/types/shop';

type Props = {
    lines: CartLine[];
    notices: string[];
    totals: Totals | null;
    country: string;
    payment: string;
    countries: Record<string, string>;
    methods: Record<string, boolean>; // kunci gateway aktif => sudah dikonfigurasi
};

export default function Checkout({
    lines,
    notices,
    totals,
    country,
    payment,
    countries,
    methods,
}: Props) {
    const { t, url, money, format } = useShop();
    const { auth } = usePage().props;
    const form = useForm({
        email: auth.user?.email ?? '',
        phone: '',
        first_name: '',
        last_name: '',
        line1: '',
        line2: '',
        city: '',
        state: '',
        postcode: '',
    });

    // Ongkir, mata uang tagihan, dan total selalu dihitung server.
    const requote = (change: { country?: string; payment?: string }) =>
        router.get(
            url('checkout'),
            { country, payment, ...change },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            country,
            payment,
            expected_total: totals?.charge ?? 0,
        }));
        form.post(url('checkout'), { preserveScroll: true });
    };

    const field = (
        name: keyof typeof form.data,
        label: string,
        props: InputHTMLAttributes<HTMLInputElement> = {},
    ) => (
        <label className="block text-sm">
            {label}
            <input
                className="field mt-1"
                name={name}
                value={form.data[name]}
                onChange={(e) => form.setData(name, e.target.value)}
                aria-invalid={Boolean(form.errors[name])}
                required={name !== 'line2' && name !== 'state'}
                {...props}
            />
            {form.errors[name] && (
                <span className="text-destructive">{form.errors[name]}</span>
            )}
        </label>
    );

    return (
        <form onSubmit={submit} className="grid gap-8 md:grid-cols-[1fr_22rem]">
            <Head title={t('checkout.title')} />
            <div className="space-y-6">
                <h1 className="font-display text-3xl">{t('checkout.title')}</h1>
                {notices.map((notice) => (
                    <p
                        key={notice}
                        role="alert"
                        className="rounded-md border border-destructive p-3 text-sm"
                    >
                        {notice}
                    </p>
                ))}

                <fieldset className="grid gap-3 sm:grid-cols-2">
                    <legend className="mb-2 font-display text-xl">
                        {t('checkout.contact')}
                    </legend>
                    {field('email', t('checkout.email'), {
                        type: 'email',
                        autoComplete: 'email',
                    })}
                    {field('phone', t('checkout.phone'), {
                        type: 'tel',
                        autoComplete: 'tel',
                    })}
                </fieldset>

                <fieldset className="grid gap-3 sm:grid-cols-2">
                    <legend className="mb-2 font-display text-xl">
                        {t('checkout.address')}
                    </legend>
                    <label className="block text-sm sm:col-span-2">
                        {t('checkout.country')}
                        <select
                            className="field mt-1"
                            autoComplete="country"
                            value={country}
                            onChange={(e) =>
                                requote({
                                    country: e.target.value,
                                    payment: undefined,
                                })
                            }
                        >
                            {Object.entries(countries).map(([code, name]) => (
                                <option key={code} value={code}>
                                    {name}
                                </option>
                            ))}
                        </select>
                    </label>
                    {field('first_name', t('checkout.first_name'), {
                        autoComplete: 'given-name',
                    })}
                    {field('last_name', t('checkout.last_name'), {
                        autoComplete: 'family-name',
                    })}
                    {field('line1', t('checkout.line1'), {
                        autoComplete: 'address-line1',
                    })}
                    {field('line2', t('checkout.line2'), {
                        autoComplete: 'address-line2',
                    })}
                    {field('city', t('checkout.city'), {
                        autoComplete: 'address-level2',
                    })}
                    {field('state', t('checkout.state'), {
                        autoComplete: 'address-level1',
                    })}
                    {field('postcode', t('checkout.postcode'), {
                        autoComplete: 'postal-code',
                    })}
                </fieldset>

                <fieldset>
                    <legend className="mb-2 font-display text-xl">
                        {t('checkout.payment')}
                    </legend>
                    {Object.keys(methods).length > 1 ? (
                        Object.keys(methods).map((method) => (
                            <label
                                key={method}
                                className="flex min-h-11 items-center gap-3"
                            >
                                <input
                                    type="radio"
                                    name="payment"
                                    className="size-5"
                                    checked={payment === method}
                                    onChange={() =>
                                        requote({ payment: method })
                                    }
                                />
                                {t(`checkout.${method}`)}
                            </label>
                        ))
                    ) : (
                        <p className="flex min-h-11 items-center">
                            {payment && t(`checkout.${payment}`)}
                        </p>
                    )}
                    {!methods[payment] && (
                        <p className="text-sm text-destructive">
                            {t('checkout.payment_unavailable')}
                        </p>
                    )}
                </fieldset>
            </div>

            <aside className="h-fit space-y-3 rounded-md border bg-card p-4">
                <ul className="space-y-2 text-sm">
                    {lines.map((line) => (
                        <li
                            key={line.key}
                            className="flex justify-between gap-3"
                        >
                            <span>
                                {line.quantity} × {line.name} {line.variant}
                            </span>
                            <span>{money(line.price * line.quantity)}</span>
                        </li>
                    ))}
                </ul>
                {totals && (
                    <>
                        <dl className="space-y-1 border-t pt-3 text-sm">
                            <div className="flex justify-between">
                                <dt>{t('cart.subtotal')}</dt>
                                <dd>{money(totals.subtotalIdr)}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt>
                                    {t('checkout.shipping')} (
                                    {totals.shipping.label})
                                </dt>
                                <dd>{money(totals.shipping.costIdr)}</dd>
                            </div>
                            {totals.discountIdr > 0 && (
                                <div className="flex justify-between">
                                    <dt>{t('checkout.discount')}</dt>
                                    <dd>-{money(totals.discountIdr)}</dd>
                                </div>
                            )}
                            <div className="flex justify-between text-base font-semibold">
                                <dt>{t('checkout.total')}</dt>
                                <dd>
                                    {format(totals.charge, totals.currency)}
                                </dd>
                            </div>
                        </dl>
                        {totals.shipping.placeholder && (
                            <p className="text-xs text-muted-foreground">
                                {t('checkout.shipping_placeholder')}
                            </p>
                        )}
                        <p className="text-sm font-medium">
                            {t('checkout.charged_as', {
                                amount: format(totals.charge, totals.currency),
                            })}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {t('checkout.rate_note')}
                        </p>
                    </>
                )}
                <button
                    type="submit"
                    className="btn w-full"
                    disabled={form.processing || !totals}
                >
                    {form.processing
                        ? t('checkout.processing')
                        : t('checkout.place')}
                </button>
            </aside>
        </form>
    );
}
