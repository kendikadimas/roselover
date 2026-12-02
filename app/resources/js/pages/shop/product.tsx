import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Photo, Price } from '@/components/shop/product-card';
import { useShop } from '@/lib/shop';
import type { ProductDetail, Variation } from '@/types/shop';

const same = (a: string, b: string) => a.toLowerCase() === b.toLowerCase();

/** Variasi cocok bila setiap atributnya sama dengan pilihan ('' = apa saja). */
function matches(variation: Variation, picked: Record<string, string>) {
    return Object.entries(picked).every(([name, value]) => {
        const own = Object.entries(variation.attributes).find(([n]) => same(n, name));

        return !own || own[1] === '' || same(own[1], value);
    });
}

export default function Product({ product }: { product: ProductDetail }) {
    const { t, url } = useShop();
    const [picked, setPicked] = useState<Record<string, string>>({});
    const [active, setActive] = useState(0);
    const form = useForm({ product_id: product.id, variation_id: 0, quantity: 1 });

    const names = Object.keys(product.attributes);
    const variable = product.type === 'variable';
    const complete = names.every((n) => picked[n]);
    const variation = variable && complete ? product.variations.find((v) => matches(v, picked)) : undefined;

    const inStock = variable ? (complete ? Boolean(variation?.inStock) : product.inStock) : product.inStock;
    const stock = variable ? (variation?.stock ?? null) : product.stock;
    const image = variation?.image
        ? { src: variation.image, srcset: '', alt: product.name }
        : product.images[active];

    const add = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({ ...data, variation_id: variation?.id ?? 0 }));
        form.post(url('keranjang'), { preserveScroll: true });
    };

    return (
        <>
            <Head title={product.name} />
            <article className="grid gap-6 md:grid-cols-2 md:gap-10">
                <div>
                    <Photo image={image} alt={product.name} sizes="(min-width: 768px) 50vw, 100vw" eager />
                    {product.images.length > 1 && (
                        <div className="mt-2 grid grid-cols-5 gap-2">
                            {product.images.map((img, i) => (
                                <button
                                    key={img.src}
                                    type="button"
                                    onClick={() => setActive(i)}
                                    aria-label={t('product.photo', { n: i + 1 })}
                                    aria-pressed={i === active}
                                    className="rounded-md aria-pressed:ring-2 aria-pressed:ring-ring"
                                >
                                    <Photo image={img} alt="" sizes="20vw" />
                                </button>
                            ))}
                        </div>
                    )}
                </div>

                <form onSubmit={add} className="space-y-5">
                    <div>
                        <h1 className="font-display text-3xl md:text-4xl">{product.name}</h1>
                        <div className="mt-2 text-xl">
                            <Price
                                price={variation?.price ?? product.price}
                                regular={variation ? 0 : product.regularPrice}
                            />
                        </div>
                    </div>

                    {names.map((name) => (
                        <fieldset key={name}>
                            <legend className="mb-2 text-sm font-medium">{name}</legend>
                            <div className="flex flex-wrap gap-2">
                                {product.attributes[name].map((value) => (
                                    <button
                                        key={value}
                                        type="button"
                                        aria-pressed={picked[name] === value}
                                        disabled={!product.variations.some((v) => v.inStock && matches(v, { ...picked, [name]: value }))}
                                        onClick={() => setPicked({ ...picked, [name]: value })}
                                        className="btn-outline disabled:line-through aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-primary-foreground"
                                    >
                                        {value}
                                    </button>
                                ))}
                            </div>
                        </fieldset>
                    ))}

                    <p className="text-sm" role="status">
                        {!inStock
                            ? t('product.sold_out')
                            : stock !== null && stock <= 5
                              ? t('product.stock_left', { count: stock })
                              : t('product.in_stock')}
                    </p>

                    <div className="flex items-end gap-3">
                        <label className="w-24 text-xs text-muted-foreground">
                            {t('product.quantity')}
                            <input
                                type="number"
                                min={1}
                                max={Math.min(stock ?? 99, 99)}
                                value={form.data.quantity}
                                onChange={(e) => form.setData('quantity', Number(e.target.value))}
                                className="field text-foreground"
                            />
                        </label>
                        <button
                            type="submit"
                            className="btn flex-1"
                            disabled={form.processing || !inStock || (variable && !variation)}
                        >
                            {variable && !complete ? t('product.choose_first') : t('product.add')}
                        </button>
                    </div>
                    {Object.values(form.errors).map((error) => (
                        <p key={error} role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    ))}

                    {product.description && (
                        <section>
                            <h2 className="mb-1 font-display text-xl">{t('product.description')}</h2>
                            {/* Sudah disanitasi di server (App\Services\WooCommerce\Html). */}
                            <div
                                className="prose-shop text-sm"
                                dangerouslySetInnerHTML={{ __html: product.description }}
                            />
                        </section>
                    )}
                    <dl className="text-sm">
                        {product.material && (
                            <>
                                <dt className="font-medium">{t('product.material')}</dt>
                                <dd className="mb-2">{product.material}</dd>
                            </>
                        )}
                        {product.care && (
                            <>
                                <dt className="font-medium">{t('product.care')}</dt>
                                <dd className="mb-2">{product.care}</dd>
                            </>
                        )}
                        {product.sku && <dd className="text-muted-foreground">SKU: {product.sku}</dd>}
                    </dl>
                </form>
            </article>
        </>
    );
}
