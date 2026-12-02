import { Head, Link, router } from '@inertiajs/react';
import { Photo } from '@/components/shop/product-card';
import { useShop } from '@/lib/shop';
import type { CartLine } from '@/types/shop';

type Props = { lines: CartLine[]; subtotal: number; notices: string[] };

export default function Cart({ lines, subtotal, notices }: Props) {
    const { t, url, money } = useShop();
    const keep = { preserveScroll: true };

    return (
        <div className="mx-auto max-w-3xl">
            <Head title={t('cart.title')} />
            <h1 className="mb-4 font-display text-3xl">{t('cart.title')}</h1>

            {notices.map((notice) => (
                <p key={notice} role="alert" className="mb-3 rounded-md border border-destructive p-3 text-sm">
                    {notice}
                </p>
            ))}

            {lines.length === 0 ? (
                <div className="py-16 text-center">
                    <p className="mb-4">{t('cart.empty')}</p>
                    <Link href={url('katalog')} className="btn">
                        {t('home.hero_cta')}
                    </Link>
                </div>
            ) : (
                <>
                    <ul className="divide-y border-y">
                        {lines.map((line) => (
                            <li key={line.key} className="flex gap-3 py-4">
                                <div className="w-20 shrink-0">
                                    <Photo
                                        image={line.image ? { src: line.image, srcset: '', alt: line.name } : null}
                                        alt={line.name}
                                        sizes="80px"
                                    />
                                </div>
                                <div className="flex-1">
                                    <Link href={url(`produk/${line.slug}`)} className="font-medium">
                                        {line.name}
                                    </Link>
                                    <p className="text-sm text-muted-foreground">{line.variant}</p>
                                    <p className="text-sm">{money(line.price)}</p>
                                    <div className="mt-2 flex flex-wrap items-center gap-2">
                                        <label className="flex items-center gap-2 text-sm">
                                            <span className="sr-only">{t('product.quantity')}</span>
                                            <select
                                                className="field w-20"
                                                value={line.quantity}
                                                onChange={(e) =>
                                                    router.patch(url(`keranjang/${line.key}`), { quantity: Number(e.target.value) }, keep)
                                                }
                                            >
                                                {Array.from({ length: line.max }, (_, i) => i + 1).map((n) => (
                                                    <option key={n}>{n}</option>
                                                ))}
                                            </select>
                                        </label>
                                        <button
                                            type="button"
                                            className="tap text-sm underline"
                                            onClick={() => router.delete(url(`keranjang/${line.key}`), keep)}
                                        >
                                            {t('cart.remove')}
                                        </button>
                                    </div>
                                </div>
                                <p className="text-sm font-medium">{money(line.price * line.quantity)}</p>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-4 flex justify-between text-lg">
                        <span>{t('cart.subtotal')}</span>
                        <span className="font-medium">{money(subtotal)}</span>
                    </div>
                    <p className="text-sm text-muted-foreground">{t('cart.shipping_later')}</p>
                    <Link href={url('checkout')} className="btn mt-4 w-full">
                        {t('cart.checkout')}
                    </Link>
                </>
            )}
        </div>
    );
}
