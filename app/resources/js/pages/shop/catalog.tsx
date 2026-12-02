import { Head, Link, router } from '@inertiajs/react';
import { ProductGrid } from '@/components/shop/product-card';
import { useShop } from '@/lib/shop';
import type { ProductCardData } from '@/types/shop';

type Filters = {
    kategori?: string;
    ukuran?: string;
    warna?: string;
    urut?: string;
};

type Props = {
    title: string;
    products: ProductCardData[];
    total: number;
    page: number;
    pages: number;
    filters: Filters;
    options: {
        categories: { name: string; slug: string }[];
        sizes: string[];
        colors: string[];
        sorts: string[];
    };
};

export default function Catalog({ title, products, total, page, pages, filters, options }: Props) {
    const { t, url } = useShop();

    const apply = (change: Filters) =>
        router.get(
            url('katalog'),
            Object.fromEntries(Object.entries({ ...filters, ...change }).filter(([, v]) => v)),
            { preserveScroll: true },
        );

    const select = (
        name: keyof Filters,
        label: string,
        choices: [string, string][],
        all = true,
    ) => (
        <label className="text-xs text-muted-foreground">
            {label}
            <select
                className="field text-foreground"
                value={filters[name] ?? (all ? '' : choices[0][0])}
                onChange={(e) => apply({ [name]: e.target.value })}
            >
                {all && <option value="">{t('catalog.all')}</option>}
                {choices.map(([value, text]) => (
                    <option key={value} value={value}>
                        {text}
                    </option>
                ))}
            </select>
        </label>
    );

    const pageLink = (to: number, label: string) => (
        <Link
            href={url('katalog')}
            data={{ ...filters, page: to }}
            className="btn-outline"
        >
            {label}
        </Link>
    );

    return (
        <>
            <Head title={title} />
            <h1 className="font-display text-3xl">{title}</h1>
            <p className="text-sm text-muted-foreground">
                {t('catalog.count', { count: total })}
            </p>

            <fieldset className="my-4 grid grid-cols-2 gap-3 md:grid-cols-4">
                <legend className="sr-only">{t('catalog.filters')}</legend>
                {select('kategori', t('catalog.category'), options.categories.map((c) => [c.slug, c.name]))}
                {select('ukuran', t('catalog.size'), options.sizes.map((s) => [s, s]))}
                {select('warna', t('catalog.color'), options.colors.map((c) => [c, c]))}
                {select('urut', t('catalog.sort'), options.sorts.map((s) => [s, t(`catalog.sort.${s}`)]), false)}
            </fieldset>

            {products.length > 0 ? (
                <ProductGrid products={products} />
            ) : (
                <div className="py-16 text-center">
                    <p className="mb-4">{t('catalog.empty')}</p>
                    <Link href={url('katalog')} className="btn-outline">
                        {t('catalog.reset')}
                    </Link>
                </div>
            )}

            {pages > 1 && (
                <nav className="mt-8 flex items-center justify-center gap-4">
                    {page > 1 && pageLink(page - 1, t('catalog.prev'))}
                    <span className="text-sm">{t('catalog.page', { page, pages })}</span>
                    {page < pages && pageLink(page + 1, t('catalog.next'))}
                </nav>
            )}
        </>
    );
}
