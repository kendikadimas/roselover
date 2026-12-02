import { Head, usePage } from '@inertiajs/react';
import { useShop } from '@/lib/shop';

type Props = {
    title: string;
    sections: { heading: string; body: string }[];
    showContact: boolean;
};

export default function ContentPage({ title, sections, showContact }: Props) {
    const { t } = useShop();
    const { brand } = usePage().props;

    return (
        <article className="mx-auto max-w-2xl">
            <Head title={title} />
            <h1 className="mb-6 font-display text-3xl">{title}</h1>
            {sections.map((s) => (
                <section key={s.heading} className="mb-6">
                    <h2 className="font-display text-xl">{s.heading}</h2>
                    <p className="whitespace-pre-line leading-relaxed">{s.body}</p>
                </section>
            ))}
            {showContact && (
                <dl>
                    {[
                        [t('contact.whatsapp'), brand.whatsapp],
                        [t('contact.email'), brand.email],
                        [t('contact.address'), brand.address],
                    ].map(([label, value]) => (
                        <div key={label} className="mb-3">
                            <dt className="text-sm text-muted-foreground">{label}</dt>
                            <dd>{value ?? 'ISI DARI KLIEN'}</dd>
                        </div>
                    ))}
                </dl>
            )}
        </article>
    );
}
