import { Form, Head, Link } from '@inertiajs/react';
import { CheckCircle2, PackageOpen, RotateCcw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/packages';
import { dashboard } from '@/routes';
import packages from '@/routes/packages';
import retours from '@/routes/retours';

type RetourPackage = {
    id: number;
    tracking_code: string;
    receiver_name: string;
    city: string;
    delivered_at: string | null;
    price: string;
    retour: { requested_at: string; is_paid: boolean } | null;
};

const steps = [
    'Kies hieronder het bezorgde pakket dat je terug wilt sturen.',
    'Klik op “Retour aanmelden”. De kosten zijn gelijk aan de heenzending.',
    'Breng het pakket naar een ophaalpunt bij jou in de buurt.',
];

export default function RetoursIndex({
    packages: list,
}: {
    packages: RetourPackage[];
}) {
    return (
        <>
            <Head title="Retour aanmelden" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Retour aanmelden</h1>
                    <p className="text-sm text-muted-foreground">
                        Stuur een bezorgd pakket eenvoudig terug.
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
                        <p className="text-sm text-muted-foreground">
                            Een retour kan pas worden aangemeld als een pakket
                            is bezorgd.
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
                                        href={packages.show(p.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {p.receiver_name}, {p.city}
                                    </Link>
                                    <p className="text-sm text-muted-foreground">
                                        <span className="font-mono">
                                            {p.tracking_code}
                                        </span>{' '}
                                        · bezorgd op {p.delivered_at}
                                    </p>
                                </div>

                                {p.retour ? (
                                    <span className="inline-flex items-center gap-2 text-sm text-green-700 dark:text-green-400">
                                        <CheckCircle2 className="size-4" />
                                        Retour aangemeld op{' '}
                                        {p.retour.requested_at}
                                    </span>
                                ) : (
                                    <Form {...packages.retour.form(p.id)}>
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                <RotateCcw />
                                                Retour aanmelden (
                                                {formatPrice(p.price)})
                                            </Button>
                                        )}
                                    </Form>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

RetoursIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Retour aanmelden', href: retours.index() },
    ],
};
