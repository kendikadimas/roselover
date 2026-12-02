import { Head, Link } from '@inertiajs/react';
import { Photo, ProductGrid } from '@/components/shop/product-card';
import { SocialLinks } from '@/layouts/store-layout';
import { useShop } from '@/lib/shop';
import type { ProductCardData } from '@/types/shop';

type Props = {
    categories: { name: string; slug: string; image: string | null }[];
    latest: ProductCardData[];
};

export default function Home({ categories, latest }: Props) {
    const { t, url } = useShop();

    return (
        <>
            <Head title={t('home.hero_title')} />
            <section className="rounded-md bg-secondary px-5 py-16 text-center md:py-28">
                <p className="text-sm tracking-[0.2em] text-brand">#SilentElegance</p>
                <h1 className="mx-auto mt-3 max-w-2xl font-display text-4xl font-semibold md:text-6xl">
                    {t('home.hero_title')}
                </h1>
                <p className="mx-auto mt-4 max-w-md text-muted-foreground">
                    {t('home.hero_body')}
                </p>
                <Link href={url('katalog')} className="btn mt-6">
                    {t('home.hero_cta')}
                </Link>
            </section>

            {categories.length > 0 && (
                <section className="mt-12">
                    <h2 className="mb-4 font-display text-2xl">{t('home.categories')}</h2>
                    <ul className="grid grid-cols-3 gap-3 md:gap-5">
                        {categories.map((c) => (
                            <li key={c.slug}>
                                <Link href={url(`katalog?kategori=${c.slug}`)} className="block text-center">
                                    <Photo
                                        image={c.image ? { src: c.image, srcset: '', alt: c.name } : null}
                                        alt={c.name}
                                        sizes="33vw"
                                    />
                                    <span className="tap text-sm">{c.name}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <section className="mt-12">
                <div className="mb-4 flex items-center justify-between">
                    <h2 className="font-display text-2xl">{t('home.latest')}</h2>
                    <Link href={url('katalog')} className="tap text-sm underline">
                        {t('home.view_all')}
                    </Link>
                </div>
                <ProductGrid products={latest} />
            </section>

            <section className="mt-12 grid gap-4 border-y py-8 md:grid-cols-3">
                {[1, 2, 3].map((n) => (
                    <div key={n}>
                        <h2 className="font-display text-xl">{t(`home.trust_${n}_title`)}</h2>
                        <p className="text-sm text-muted-foreground">{t(`home.trust_${n}_body`)}</p>
                    </div>
                ))}
            </section>

            <section className="mt-8">
                <h2 className="font-display text-2xl">{t('home.follow')}</h2>
                <SocialLinks />
            </section>
        </>
    );
}
