import { Link } from '@inertiajs/react';
import { useShop } from '@/lib/shop';
import type { Image, ProductCardData } from '@/types/shop';

/** Bingkai 3:4 tetap + width/height eksplisit: tidak ada pergeseran layout. */
export function Photo({
    image,
    alt,
    sizes,
    eager = false,
}: {
    image: Image | null | undefined;
    alt: string;
    sizes: string;
    eager?: boolean;
}) {
    const { t } = useShop();

    return (
        <div className="aspect-[3/4] w-full overflow-hidden rounded-md bg-muted">
            {image ? (
                <img
                    src={image.src}
                    srcSet={image.srcset || undefined}
                    sizes={sizes}
                    alt={image.alt || alt}
                    width={900}
                    height={1200}
                    loading={eager ? 'eager' : 'lazy'}
                    decoding="async"
                    className="size-full object-cover"
                />
            ) : (
                <span className="flex size-full items-center justify-center text-sm text-muted-foreground">
                    {t('product.no_photo')}
                </span>
            )}
        </div>
    );
}

export function Price({ price, regular }: { price: number; regular: number }) {
    const { money } = useShop();

    return (
        <span className="flex flex-wrap gap-2">
            <span className="font-medium">{money(price)}</span>
            {regular > price && (
                <s className="text-muted-foreground">{money(regular)}</s>
            )}
        </span>
    );
}

export function ProductGrid({ products }: { products: ProductCardData[] }) {
    const { t, url } = useShop();

    return (
        <ul className="grid grid-cols-2 gap-x-3 gap-y-6 md:grid-cols-3 md:gap-x-5 lg:grid-cols-4">
            {products.map((p) => (
                <li key={p.id}>
                    <Link href={url(`produk/${p.slug}`)} className="block">
                        <Photo
                            image={p.image}
                            alt={p.name}
                            sizes="(min-width: 1024px) 270px, (min-width: 768px) 33vw, 50vw"
                        />
                        <span className="mt-2 block text-sm leading-snug">
                            {p.name}
                        </span>
                        <span className="text-sm">
                            <Price price={p.price} regular={p.regularPrice} />
                        </span>
                        {!p.inStock && (
                            <span className="text-xs text-destructive">
                                {t('product.sold_out')}
                            </span>
                        )}
                    </Link>
                </li>
            ))}
        </ul>
    );
}
