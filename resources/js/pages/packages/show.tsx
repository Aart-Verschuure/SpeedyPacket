import { Form, Head, Link } from '@inertiajs/react';
import { Copy, Pencil, RotateCcw, Trash2 } from 'lucide-react';
import PackageProgress from '@/components/package-progress';
import PackageStatusBadge from '@/components/package-status-badge';
import StatusTimeline from '@/components/status-timeline';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useClipboard } from '@/hooks/use-clipboard';
import type { PackageSummary, StatusLog } from '@/lib/packages';
import { deliveredToLabels, formatPrice, timeSlotLabels } from '@/lib/packages';
import packages from '@/routes/packages';

type PackageDetail = PackageSummary & {
    package_number: string;
    weight_kg: string;
    dimensions: string;
    price: string;
    province: string | null;
    delivered_at: string | null;
    delivered_to: string | null;
    delivered_note: string | null;
    step: number;
    total_steps: number;
    logs: StatusLog[];
    retour: { requested_at: string; cost: string; is_paid: boolean } | null;
};

type Props = {
    package: PackageDetail;
    can: { update: boolean; delete: boolean; requestRetour: boolean };
};

function Detail({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground uppercase">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

export default function PackagesShow({ package: pkg, can }: Props) {
    const [copiedText, copy] = useClipboard();

    return (
        <>
            <Head title={`Zending ${pkg.tracking_code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
                {/* Kop */}
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            Trackingcode
                        </p>
                        <div className="flex items-center gap-2">
                            <h1 className="font-mono text-2xl font-bold">
                                {pkg.tracking_code}
                            </h1>
                            <button
                                type="button"
                                onClick={() => copy(pkg.tracking_code)}
                                className="rounded-md p-1.5 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                                aria-label="Trackingcode kopiëren"
                            >
                                <Copy className="size-4" />
                            </button>
                            {copiedText === pkg.tracking_code && (
                                <span className="text-xs text-green-600">
                                    Gekopieerd
                                </span>
                            )}
                        </div>
                    </div>
                    <PackageStatusBadge
                        status={pkg.status}
                        color={pkg.status_color}
                    />
                </div>

                {/* Voortgang */}
                <div className="rounded-xl border p-6">
                    <PackageProgress step={pkg.step} />
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="grid h-fit gap-6">
                        {/* Gegevens */}
                        <div className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">Bezorging</h2>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Ontvanger"
                                    value={pkg.receiver_name}
                                />
                                <Detail
                                    label="Adres"
                                    value={
                                        <>
                                            {pkg.address}
                                            <br />
                                            {pkg.postal_code} {pkg.city}
                                        </>
                                    }
                                />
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
                                        value={
                                            deliveredToLabels[
                                                pkg.delivered_to
                                            ] ?? pkg.delivered_to
                                        }
                                    />
                                )}
                                {pkg.delivered_note && (
                                    <Detail
                                        label="Opmerking koerier"
                                        value={pkg.delivered_note}
                                    />
                                )}
                            </dl>
                        </div>

                        <div className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">Pakket</h2>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Pakketnummer"
                                    value={pkg.package_number}
                                />
                                <Detail
                                    label="Verstuurd op"
                                    value={pkg.created_at}
                                />
                                <Detail
                                    label="Gewicht"
                                    value={`${pkg.weight_kg} kg`}
                                />
                                <Detail
                                    label="Afmetingen"
                                    value={pkg.dimensions}
                                />
                                <Detail
                                    label="Prijs"
                                    value={formatPrice(pkg.price)}
                                />
                                {pkg.province && (
                                    <Detail
                                        label="Provincie"
                                        value={pkg.province}
                                    />
                                )}
                            </dl>
                        </div>

                        <div className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">
                                Statusgeschiedenis
                            </h2>
                            <StatusTimeline logs={pkg.logs} />
                        </div>
                    </div>

                    {/* Acties */}
                    <aside className="h-fit space-y-3 rounded-xl border p-6 lg:sticky lg:top-4">
                        <h2 className="font-semibold">Acties</h2>

                        {can.update && (
                            <Button
                                asChild
                                variant="outline"
                                className="w-full justify-start"
                            >
                                <Link href={packages.edit(pkg.id)}>
                                    <Pencil />
                                    Gegevens wijzigen
                                </Link>
                            </Button>
                        )}

                        {can.delete && (
                            <Dialog>
                                <DialogTrigger asChild>
                                    <Button
                                        variant="outline"
                                        className="w-full justify-start text-red-600 hover:text-red-700"
                                    >
                                        <Trash2 />
                                        Zending annuleren
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogTitle>
                                        Zending annuleren?
                                    </DialogTitle>
                                    <DialogDescription>
                                        De zending naar {pkg.receiver_name}{' '}
                                        wordt verwijderd. Dit kan niet ongedaan
                                        worden gemaakt.
                                    </DialogDescription>
                                    <Form {...packages.destroy.form(pkg.id)}>
                                        {({ processing }) => (
                                            <DialogFooter className="gap-2">
                                                <DialogClose asChild>
                                                    <Button variant="secondary">
                                                        Terug
                                                    </Button>
                                                </DialogClose>
                                                <Button
                                                    type="submit"
                                                    variant="destructive"
                                                    disabled={processing}
                                                >
                                                    Ja, annuleren
                                                </Button>
                                            </DialogFooter>
                                        )}
                                    </Form>
                                </DialogContent>
                            </Dialog>
                        )}

                        {!can.update && !pkg.is_delivered && (
                            <p className="text-sm text-muted-foreground">
                                Het pakket wordt al verwerkt. Wijzigen of
                                annuleren is niet meer mogelijk.
                            </p>
                        )}

                        {can.requestRetour && (
                            <Form {...packages.retour.form(pkg.id)}>
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        className="w-full justify-start"
                                        disabled={processing}
                                    >
                                        <RotateCcw />
                                        Retour aanmelden (
                                        {formatPrice(pkg.price)})
                                    </Button>
                                )}
                            </Form>
                        )}

                        {pkg.retour && (
                            <div className="rounded-lg bg-muted p-3 text-sm">
                                <p className="font-medium">Retour aangemeld</p>
                                <p className="text-muted-foreground">
                                    Op {pkg.retour.requested_at} ·{' '}
                                    {formatPrice(pkg.retour.cost)} ·{' '}
                                    {pkg.retour.is_paid
                                        ? 'betaald'
                                        : 'nog niet betaald'}
                                </p>
                            </div>
                        )}

                        <Button asChild variant="ghost" className="w-full">
                            <Link href={packages.index()}>
                                Terug naar overzicht
                            </Link>
                        </Button>
                    </aside>
                </div>
            </div>
        </>
    );
}

PackagesShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Mijn zendingen', href: packages.index() },
        {
            title: props.package.tracking_code,
            href: packages.show(props.package.id),
        },
    ],
});
