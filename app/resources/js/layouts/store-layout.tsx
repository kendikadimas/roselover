import { Link, router, usePage } from '@inertiajs/react';
import { Menu, ShoppingBag, User } from 'lucide-react';
import { useState } from 'react';
import type { PropsWithChildren } from 'react';
import { useShop } from '@/lib/shop';

export default function StoreLayout({ children }: PropsWithChildren) {
    const { t, url, locale, currency } = useShop();
    const page = usePage();
    const { auth, brand, cartCount, flash } = page.props;
    const [open, setOpen] = useState(false);

    const path = page.url.replace(/^\/en(?=\/|\?|$)/, '') || '/';
    const isStorefront = !path.startsWith('/settings');
    const otherLocaleUrl =
        locale === 'en' ? path : `/en${path === '/' ? '' : path}`;
    const nav = [
        ['katalog', t('nav.catalog')],
        ['tentang', t('nav.about')],
        ['kontak', t('nav.contact')],
    ];
    const accountUrl = auth.user ? url('akun') : '/login';

    const preferences = (
        <div className="flex items-center gap-2">
            {isStorefront && (
                <a
                    href={otherLocaleUrl}
                    hrefLang={locale === 'en' ? 'id' : 'en'}
                    className="tap text-sm font-medium"
                    aria-label={t('nav.language')}
                >
                    {locale === 'en' ? 'ID' : 'EN'}
                </a>
            )}
            <select
                aria-label={t('nav.currency')}
                className="field w-auto"
                value={currency.code}
                onChange={(e) =>
                    router.post(
                        '/preferensi',
                        { currency: e.target.value },
                        { preserveScroll: true },
                    )
                }
            >
                {currency.options.map((code) => (
                    <option key={code}>{code}</option>
                ))}
            </select>
        </div>
    );

    return (
        <div className="flex min-h-dvh flex-col">
            <a
                href="#konten"
                className="btn sr-only focus:not-sr-only focus:absolute focus:z-50"
            >
                {t('nav.skip')}
            </a>
            <header className="sticky top-0 z-40 border-b bg-background">
                <div className="mx-auto flex h-16 max-w-6xl items-center gap-2 px-3 md:px-6">
                    <button
                        type="button"
                        className="tap md:hidden"
                        aria-expanded={open}
                        aria-controls="menu-hp"
                        aria-label={t('nav.menu')}
                        onClick={() => setOpen(!open)}
                    >
                        <Menu className="size-5" />
                    </button>
                    <Link
                        href={url()}
                        className="tap font-display text-2xl font-semibold tracking-widest uppercase"
                    >
                        {brand.name}
                    </Link>
                    <nav className="ml-6 hidden gap-4 md:flex">
                        {nav.map(([to, label]) => (
                            <Link key={to} href={url(to)} className="tap text-sm">
                                {label}
                            </Link>
                        ))}
                    </nav>
                    <div className="ml-auto flex items-center gap-1">
                        <div className="hidden md:block">{preferences}</div>
                        <Link
                            href={accountUrl}
                            className="tap"
                            aria-label={
                                auth.user ? t('nav.account') : t('nav.login')
                            }
                        >
                            <User className="size-5" />
                        </Link>
                        <Link
                            href={url('keranjang')}
                            className="tap relative"
                            aria-label={`${t('nav.cart')} (${cartCount})`}
                        >
                            <ShoppingBag className="size-5" />
                            {cartCount > 0 && (
                                <span className="absolute top-1 right-0 min-w-5 rounded-full bg-brand px-1 text-center text-xs text-primary-foreground">
                                    {cartCount}
                                </span>
                            )}
                        </Link>
                    </div>
                </div>
                {open && (
                    <nav
                        id="menu-hp"
                        className="flex flex-col border-t px-3 pb-3 md:hidden"
                        onClick={() => setOpen(false)}
                    >
                        {nav.map(([to, label]) => (
                            <Link
                                key={to}
                                href={url(to)}
                                className="flex min-h-11 items-center"
                            >
                                {label}
                            </Link>
                        ))}
                        <div onClick={(e) => e.stopPropagation()}>
                            {preferences}
                        </div>
                    </nav>
                )}
            </header>

            <main id="konten" className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 md:px-6">
                {flash.success && (
                    <p role="status" className="mb-4 rounded-md bg-accent p-3 text-sm">
                        {flash.success}
                    </p>
                )}
                {flash.error && (
                    <p role="alert" className="mb-4 rounded-md border border-destructive p-3 text-sm text-destructive">
                        {flash.error}
                    </p>
                )}
                {currency.code !== 'IDR' && (
                    <p className="mb-4 text-xs text-muted-foreground">
                        {t('price.estimate')}
                    </p>
                )}
                {children}
            </main>

            <footer className="border-t bg-secondary">
                <div className="mx-auto grid max-w-6xl gap-6 px-4 py-8 md:grid-cols-3 md:px-6">
                    <div>
                        <p className="font-display text-xl tracking-widest uppercase">
                            {brand.name}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {brand.tagline} · {brand.city}
                        </p>
                    </div>
                    <nav aria-label={t('footer.policies')} className="grid grid-cols-2">
                        {[
                            ['kebijakan/privasi', t('footer.privacy')],
                            ['kebijakan/pengembalian', t('footer.returns')],
                            ['kebijakan/pengiriman', t('footer.shipping')],
                            ['faq', t('footer.faq')],
                        ].map(([to, label]) => (
                            <Link key={to} href={url(to)} className="flex min-h-11 items-center text-sm">
                                {label}
                            </Link>
                        ))}
                    </nav>
                    <div className="flex flex-wrap items-start gap-3">
                        <SocialLinks />
                        {auth.user?.role === 'admin' && (
                            <a href="/admin" className="tap text-sm underline">
                                {t('nav.admin')}
                            </a>
                        )}
                    </div>
                </div>
            </footer>
        </div>
    );
}

export function SocialLinks() {
    const { brand } = usePage().props;
    const links = [
        ['Instagram', brand.instagram],
        ['TikTok', brand.tiktok],
        ['Shopee', brand.shopee],
    ];

    return (
        <ul className="flex flex-wrap gap-3">
            {links.map(([label, href]) => (
                <li key={label}>
                    {href ? (
                        <a href={href} className="tap text-sm underline" target="_blank" rel="noreferrer">
                            {label}
                        </a>
                    ) : (
                        <span className="tap text-sm text-muted-foreground">
                            {label}: ISI DARI KLIEN
                        </span>
                    )}
                </li>
            ))}
        </ul>
    );
}
