import { Form, Head, Link } from '@inertiajs/react';
import { CreditCard, FileDown, Pencil, RotateCcw } from 'lucide-react';
import Detail from '@/components/detail';
import DeviationList from '@/components/deviation-list';
import PackageProgress from '@/components/package-progress';
import PackageStatusBadge from '@/components/package-status-badge';
import StatusTimeline from '@/components/status-timeline';
import { Button } from '@/components/ui/button';
import type {
    Deviation,
    RetourInfo,
    StatusLog,
    TimeSlot,
} from '@/lib/packages';
import { deliveredToLabels, formatPrice, timeSlotLabels } from '@/lib/packages';
import orders from '@/routes/orders';
import retours from '@/routes/retours';

type Props = {
    package: {
        id: number;
        tracking_code: string;
        description: string | null;
        sender: string;
        status: string;
        status_color: string;
        step: number;
        receiver_name: string;
        address: string;
        desired_delivery_date: string;
        time_slot: TimeSlot;
        price: string | null;
        delivered_at: string | null;
        delivered_to: string | null;
        delivered_note: string | null;
        logs: StatusLog[];
        deviations: Deviation[];
        retour: RetourInfo | null;
        retour_deadline: string | null;
    };
    can: {
        changeDelivery: boolean;
        changeAddress: boolean;
        requestRetour: boolean;
    };
};

export default function OrdersShow({ package: pkg, can }: Props) {
    return (
        <>
            <Head title={`Bestelling ${pkg.tracking_code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            {pkg.description ?? 'Pakket'} · {pkg.sender}
                        </p>
                        <h1 className="font-mono text-2xl font-bold">
                            {pkg.tracking_code}
                        </h1>
                    </div>
                    <PackageStatusBadge
                        status={pkg.status}
                        color={pkg.status_color}
                    />
                </div>

                <div className="rounded-xl border p-6">
                    <PackageProgress step={pkg.step} />
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="grid h-fit gap-6">
                        <section className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">Bezorging</h2>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Naam"
                                    value={pkg.receiver_name}
                                />
                                <Detail label="Adres" value={pkg.address} />
                                <Detail
                                    label={
                                        pkg.delivered_at
                                            ? 'Bezorgd op'
                                            : 'Gewenste bezorgdatum'
                                    }
                                    value={
                                        pkg.delivered_at ??
                                        pkg.desired_delivery_date
                                    }
                                />
                                <Detail
                                    label="Tijdvak"
                                    value={timeSlotLabels[pkg.time_slot]}
                                />
                                {pkg.delivered_to && (
                                    <Detail
                                        label="Afgeleverd bij"
                                        value={`${deliveredToLabels[pkg.delivered_to] ?? pkg.delivered_to}${pkg.delivered_note ? ` – ${pkg.delivered_note}` : ''}`}
                                    />
                                )}
                            </dl>
                        </section>

                        {pkg.deviations.length > 0 && (
                            <section className="rounded-xl border p-6">
                                <h2 className="mb-4 font-semibold">
                                    Meldingen
                                </h2>
                                <DeviationList deviations={pkg.deviations} />
                            </section>
                        )}

                        <section className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">
                                Track & trace
                            </h2>
                            <StatusTimeline logs={pkg.logs} />
                        </section>
                    </div>

                    <aside className="h-fit space-y-3 rounded-xl border p-6 lg:sticky lg:top-4">
                        <h2 className="font-semibold">Acties</h2>

                        {can.changeDelivery && (
                            <Button
                                asChild
                                variant="outline"
                                className="w-full justify-start"
                            >
                                <Link href={orders.edit(pkg.id)}>
                                    <Pencil />
                                    {can.changeAddress
                                        ? 'Adres of bezorgdatum wijzigen'
                                        : 'Bezorgdatum wijzigen'}
                                </Link>
                            </Button>
                        )}

                        {can.requestRetour && (
                            <Form {...retours.store.form(pkg.id)}>
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        className="w-full justify-start"
                                        disabled={processing}
                                    >
                                        <RotateCcw />
                                        Retour aanmelden
                                        {pkg.price &&
                                            ` (${formatPrice(pkg.price)})`}
                                    </Button>
                                )}
                            </Form>
                        )}
                        {can.requestRetour && pkg.retour_deadline && (
                            <p className="text-xs text-muted-foreground">
                                Retourneren kan tot en met {pkg.retour_deadline}
                                .
                            </p>
                        )}

                        {pkg.retour && (
                            <div className="grid gap-2 rounded-lg bg-muted p-3 text-sm">
                                <p className="font-medium">Retour</p>
                                <p className="text-muted-foreground">
                                    {pkg.retour.stage}
                                    {pkg.retour.cost &&
                                        ` · ${formatPrice(pkg.retour.cost)}`}
                                </p>
                                {!pkg.retour.is_paid && (
                                    <Form {...retours.pay.form(pkg.id)}>
                                        <Button
                                            type="submit"
                                            size="sm"
                                            className="w-full bg-orange-500 text-white hover:bg-orange-600"
                                        >
                                            <CreditCard />
                                            Retourkosten betalen
                                        </Button>
                                    </Form>
                                )}
                            </div>
                        )}

                        {pkg.delivered_at && (
                            <Button
                                asChild
                                variant="outline"
                                className="w-full justify-start"
                            >
                                <a href={retours.slip.url(pkg.id)}>
                                    <FileDown />
                                    Retourbon (PDF)
                                </a>
                            </Button>
                        )}

                        <Button asChild variant="ghost" className="w-full">
                            <Link href={orders.index()}>
                                Terug naar overzicht
                            </Link>
                        </Button>
                    </aside>
                </div>
            </div>
        </>
    );
}

OrdersShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Mijn bestellingen', href: orders.index() },
        {
            title: props.package.tracking_code,
            href: orders.show(props.package.id),
        },
    ],
});
