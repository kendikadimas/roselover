import { Head, router } from '@inertiajs/react';
import { useShop } from '@/lib/shop';
import type { OrderData } from '@/types/shop';

export default function Order({
    order,
    canPay,
}: {
    order: OrderData;
    canPay: boolean;
}) {
    const { t, url, format } = useShop();
    // Pesanan menyimpan kurs saat dibuat; tampilkan dengan mata uang yang ditagihkan.
    const charged = (idr: number) => format(idr / order.rate, order.currency);

    return (
        <div className="mx-auto max-w-2xl space-y-5">
            <Head title={t('order.title', { number: order.number ?? '' })} />
            <h1 className="font-display text-3xl">
                {t('order.title', { number: order.number ?? '' })}
            </h1>
            <p
                role="status"
                className="rounded-md bg-secondary p-3 font-medium"
            >
                {t(`order.${order.status}`)}
            </p>

            {order.tracking && (
                <p className="text-sm">
                    {t('order.tracking')}: {order.tracking.courier}{' '}
                    <strong className="break-all">
                        {order.tracking.number}
                    </strong>
                </p>
            )}

            {order.status === 'pending' && (
                <div className="space-y-2">
                    <p className="text-sm text-muted-foreground">
                        {t('order.waiting')}
                    </p>
                    {!order.payable && (
                        <p className="text-sm text-destructive">
                            {t('order.expired_pay')}
                        </p>
                    )}
                    {canPay && (
                        <button
                            type="button"
                            className="btn"
                            onClick={() =>
                                router.post(url(`pesanan/${order.uuid}/bayar`))
                            }
                        >
                            {t('order.pay_now')} ·{' '}
                            {format(order.total, order.currency)}
                        </button>
                    )}
                </div>
            )}

            <section>
                <h2 className="font-display text-xl">{t('order.items')}</h2>
                <ul className="divide-y border-y text-sm">
                    {order.items.map((item, i) => (
                        <li key={i} className="flex justify-between gap-3 py-2">
                            <span>
                                {item.quantity} × {item.name} {item.variant}
                            </span>
                            <span>{charged(item.price * item.quantity)}</span>
                        </li>
                    ))}
                </ul>
                <dl className="mt-2 space-y-1 text-sm">
                    <div className="flex justify-between">
                        <dt>{t('checkout.shipping')}</dt>
                        <dd>{charged(order.shippingIdr)}</dd>
                    </div>
                    {order.discountIdr > 0 && (
                        <div className="flex justify-between">
                            <dt>{t('checkout.discount')}</dt>
                            <dd>-{charged(order.discountIdr)}</dd>
                        </div>
                    )}
                    <div className="flex justify-between text-base font-semibold">
                        <dt>{t('checkout.total')}</dt>
                        <dd>{format(order.total, order.currency)}</dd>
                    </div>
                </dl>
            </section>

            <section className="text-sm">
                <h2 className="font-display text-xl">{t('order.ship_to')}</h2>
                <p>
                    {order.address.first_name} {order.address.last_name}
                    <br />
                    {order.address.line1} {order.address.line2}
                    <br />
                    {order.address.city} {order.address.state}{' '}
                    {order.address.postcode} {order.address.country}
                </p>
            </section>
        </div>
    );
}
