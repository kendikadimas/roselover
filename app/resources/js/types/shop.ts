export type Image = { src: string; alt: string; srcset: string };

export type ProductCardData = {
    id: number;
    name: string;
    slug: string;
    price: number;
    regularPrice: number;
    inStock: boolean;
    image: Image | null;
};

export type Variation = {
    id: number;
    attributes: Record<string, string>;
    price: number;
    inStock: boolean;
    stock: number | null;
    image: string | null;
};

export type ProductDetail = {
    id: number;
    name: string;
    sku: string;
    price: number;
    regularPrice: number;
    inStock: boolean;
    stock: number | null;
    type: string;
    description: string;
    material: string;
    care: string;
    categories: { id: number; name: string; slug: string }[];
    images: Image[];
    attributes: Record<string, string[]>;
    variations: Variation[];
};

export type Brand = {
    name: string;
    tagline: string;
    city: string;
    instagram: string | null;
    tiktok: string | null;
    shopee: string | null;
    whatsapp: string | null;
    email: string | null;
    address: string | null;
};

export type CurrencyState = {
    code: string;
    rate: number; // IDR per 1 unit
    decimals: number;
    options: string[];
};

export type SharedShop = {
    locale: 'id' | 'en';
    messages: Record<string, string>;
    currency: CurrencyState;
    brand: Brand;
    cartCount: number;
    flash: { success: string | null; error: string | null };
};
