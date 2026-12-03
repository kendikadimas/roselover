import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';

type Shipment = {
    uuid: string;
    number: string | null;
    needsAttention: boolean;
    name: string;
    email: string;
    phone: string;
    street: string;
    city: string;
    state: string;
    postcode: string;
    country: string;
    countryName: string;
    weightKg: number;
    valueIdr: number;
    items: {
        name: string;
        sku: string;
        quantity: number;
        dimensions: string;
    }[];
    courier: string | null;
    trackingNumber: string | null;
    pickupDate: string | null;
};

type Props = {
    orders: {
        data: Shipment[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    tab: 'diproses' | 'dikirim';
};

const portalText = (o: Shipment) =>
    [
        `Nama: ${o.name}`,
        `Telepon: ${o.phone}`,
        `Email: ${o.email}`,
        `Alamat: ${o.street}`,
        `Kota: ${o.city}`,
        `Provinsi: ${o.state}`,
        `Kode pos: ${o.postcode}`,
        `Negara: ${o.countryName} (${o.country})`,
        `Berat barang: ${o.weightKg} kg`,
        'Isi paket:',
        ...o.items.map(
            (i) =>
                `- ${i.quantity} x ${i.name}${i.sku ? ` [${i.sku}]` : ''}, dimensi per barang: ${i.dimensions || 'belum diisi'}`,
        ),
        `Nilai barang: IDR ${o.valueIdr}`,
    ].join('\n');

function Card({ order }: { order: Shipment }) {
    const form = useForm({
        courier: order.courier ?? 'FedEx',
        tracking_number: order.trackingNumber ?? '',
        pickup_date: order.pickupDate ?? '',
    });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`/admin/pengiriman/${order.uuid}`, { preserveScroll: true });
    };
    const copy = () =>
        navigator.clipboard.writeText(portalText(order)).then(
            () => toast.success('Data disalin'),
            () =>
                toast.error(
                    'Tidak bisa menyalin; blok teksnya lalu salin manual',
                ),
        );
    const field = (
        name: keyof typeof form.data,
        label: string,
        type = 'text',
    ) => (
        <label className="block text-sm">
            {label}
            <input
                className="field mt-1"
                type={type}
                name={name}
                required
                value={form.data[name]}
                onChange={(e) => form.setData(name, e.target.value)}
                aria-invalid={Boolean(form.errors[name])}
            />
            {form.errors[name] && (
                <span className="text-destructive">{form.errors[name]}</span>
            )}
        </label>
    );

    return (
        <li className="space-y-3 rounded-md border bg-card p-4">
            <h2 className="font-display text-xl">Pesanan #{order.number}</h2>
            {order.needsAttention && (
                <p className="text-sm font-medium text-destructive">
                    Perlu tindakan: periksa pembayaran sebelum mengirim.
                </p>
            )}
            <pre className="rounded-md bg-secondary p-3 text-sm break-words whitespace-pre-wrap">
                {portalText(order)}
            </pre>
            <button type="button" className="btn-outline" onClick={copy}>
                Salin data
            </button>
            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-3">
                {field('courier', 'Kurir')}
                {field('tracking_number', 'Nomor resi')}
                {field('pickup_date', 'Tanggal pickup', 'date')}
                <button
                    type="submit"
                    className="btn sm:col-span-3"
                    disabled={form.processing}
                >
                    Simpan resi dan kabari pembeli
                </button>
            </form>
        </li>
    );
}

export default function Shipments({ orders, tab }: Props) {
    return (
        <div className="mx-auto max-w-3xl space-y-5">
            <Head title="Pengiriman" />
            <h1 className="font-display text-3xl">Pengiriman</h1>
            <nav
                className="flex flex-wrap gap-4"
                aria-label="Status pengiriman"
            >
                <Link
                    href="/admin/pengiriman"
                    className={`tap ${tab === 'diproses' ? 'font-semibold underline' : ''}`}
                    aria-current={tab === 'diproses' ? 'page' : undefined}
                >
                    Siap dikirim
                </Link>
                <Link
                    href="/admin/pengiriman?tab=dikirim"
                    className={`tap ${tab === 'dikirim' ? 'font-semibold underline' : ''}`}
                    aria-current={tab === 'dikirim' ? 'page' : undefined}
                >
                    Sudah dikirim (koreksi resi)
                </Link>
            </nav>
            <p className="text-sm text-muted-foreground">
                Berat berasal dari data produk (0,5 kg bila kosong). Timbang dan
                ukur paket sebenarnya sebelum mengisi portal kurir.
            </p>
            {orders.data.length === 0 && <p>Tidak ada pesanan.</p>}
            <ul className="space-y-4">
                {orders.data.map((order) => (
                    <Card key={order.uuid} order={order} />
                ))}
            </ul>
            <div className="flex justify-between">
                {orders.prev_page_url ? (
                    <Link className="tap" href={orders.prev_page_url}>
                        Sebelumnya
                    </Link>
                ) : (
                    <span />
                )}
                {orders.next_page_url && (
                    <Link className="tap" href={orders.next_page_url}>
                        Berikutnya
                    </Link>
                )}
            </div>
        </div>
    );
}
