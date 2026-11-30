import { Form, Head, Link } from '@inertiajs/react';
import { CreditCard, FileDown, PackageOpen, RotateCcw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { RetourInfo } from '@/lib/packages';
import { formatPrice } from '@/lib/packages';
import orders from '@/routes/orders';
import retours from '@/routes/retours';

type RetourPackage = {
    id: number;
    tracking_code: string;
    description: string | null;
    sender: string;
    delivered_at: string | null;
    retour_deadline: string | null;
    price: string | null;
    can_request: boolean;
    retour: RetourInfo | null;
};

type Props = {
    packages: RetourPackage[];
    retourDays: number;
};

export default function RetoursIndex({ packages: list, retourDays }: Props) {
    const steps = [
        `Meld de retour aan, binnen ${retourDays} dagen na bezorging.`,
        'Betaal de retourkosten en print de retourbon (PDF).',
        'Breng het pakket naar het distributiecentrum. Wij sturen het terug naar de webwinkel.',
    ];

    return (
        <>
            <Head title="Retourneren" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Retourneren</h1>
                    <p className="text-sm text-muted-foreground">
                        Stuur een bezorgd pakket eenvoudig terug. Jij betaalt de
                        retourkosten.
                    </p>
                </div>

                <ol className="grid gap-3 sm:grid-cols-3">
                    {steps.map((step, i) => (
                        <li
                            key={step}
                            className="flex gap-3 rounded-xl bg-muted/60 p-4 text-sm"
                        >
                            <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-orange-500 text-xs font-bold text-white">
                                {i + 1}
                            </span>
                            {step}
                        </li>
                    ))}
                </ol>

                {list.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <PackageOpen className="mx-auto size-10 text-muted-foreground" />
                        <p className="mt-3 font-medium">
                            Je hebt nog geen bezorgde pakketten
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y rounded-xl border">
                        {list.map((p) => (
                            <li
                                key={p.id}
                                className="flex flex-wrap items-center justify-between gap-4 p-4"
                            >
                                <div>
                                    <Link
                                        href={orders.show(p.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {p.description ?? 'Pakket'}
                                    </Link>
                                    <p className="text-sm text-muted-foreground">
                                        {p.sender} ·{' '}
                                        <span className="font-mono">
                                            {p.tracking_code}
                                        </span>{' '}
                                        · bezorgd {p.delivered_at}
                                    </p>
                                    {p.retour ? (
                                        <p className="text-sm">
                                            Retour: {p.retour.stage}
                                        </p>
                                    ) : p.can_request ? (
                                        <p className="text-xs text-muted-foreground">
                                            Retourneren kan tot en met{' '}
                                            {p.retour_deadline}
                                        </p>
                                    ) : (
                                        <p className="text-xs text-muted-foreground">
                                            De retourtermijn is verlopen.
                                        </p>
                                    )}
                                </div>

                                <div className="flex flex-wrap gap-2">
                                    {p.can_request && (
                                        <Form {...retours.store.form(p.id)}>
                                            {({ processing }) => (
                                                <Button
                                                    type="submit"
                                                    variant="outline"
                                                    disabled={processing}
                                                >
                                                    <RotateCcw />
                                                    Retour aanmelden
                                                    {p.price &&
                                                        ` (${formatPrice(p.price)})`}
                                                </Button>
                                            )}
                                        </Form>
                                    )}
                                    {p.retour && !p.retour.is_paid && (
                                        <Form {...retours.pay.form(p.id)}>
                                            <Button
                                                type="submit"
                                                className="bg-orange-500 text-white hover:bg-orange-600"
                                            >
                                                <CreditCard />
                                                Betalen
                                                {p.retour.cost &&
                                                    ` (${formatPrice(p.retour.cost)})`}
                                            </Button>
                                        </Form>
                                    )}
                                    {p.retour && (
                                        <Button asChild variant="outline">
                                            <a href={retours.slip.url(p.id)}>
                                                <FileDown />
                                                Retourbon
                                            </a>
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

RetoursIndex.layout = {
    breadcrumbs: [{ title: 'Retourneren', href: retours.index() }],
};
