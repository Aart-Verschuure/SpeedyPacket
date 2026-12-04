import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    ClipboardCheck,
    Copy,
    FileDown,
    Pencil,
    Printer,
    Trash2,
} from 'lucide-react';
import Detail from '@/components/detail';
import DeviationList from '@/components/deviation-list';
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
import type {
    Deviation,
    PackageSummary,
    RetourInfo,
    StatusLog,
} from '@/lib/packages';
import { deliveredToLabels, formatPrice, timeSlotLabels } from '@/lib/packages';
import packages from '@/routes/packages';
import retours from '@/routes/retours';

type PackageDetail = PackageSummary & {
    package_number: string;
    description: string | null;
    weight_kg: string | null;
    dimensions: string | null;
    price: string | null;
    province: string;
    delivered_at: string | null;
    delivered_to: string | null;
    delivered_note: string | null;
    step: number;
    total_steps: number;
    next_phase: string | null;
    logs: StatusLog[];
    deviations: Deviation[];
    retour: RetourInfo | null;
};

type Props = {
    package: PackageDetail;
    can: {
        update: boolean;
        delete: boolean;
        register: boolean;
        advance: boolean;
        printLabel: boolean;
    };
};

/**
 * De zending zoals de verzender hem ziet: zijn eigen gegevens en de status,
 * niet de opslaglocatie of de contactgegevens van de ontvanger.
 */
export default function PackagesShow({ package: pkg, can }: Props) {
    const [copiedText, copy] = useClipboard();

    return (
        <>
            <Head title={`Zending ${pkg.tracking_code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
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

                {can.register && (
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border-2 border-orange-300 bg-orange-50 p-5 dark:bg-orange-500/10">
                        <div>
                            <p className="font-semibold">
                                Nieuwe bestelling: meld het pakket aan
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Vul gewicht en afmetingen in. Daarna kun je het
                                verzendlabel printen.
                            </p>
                        </div>
                        <Button
                            asChild
                            className="bg-orange-500 text-white hover:bg-orange-600"
                        >
                            <Link href={packages.registration.create(pkg.id)}>
                                <ClipboardCheck />
                                Aanmelden
                            </Link>
                        </Button>
                    </div>
                )}

                <div className="rounded-xl border p-6">
                    <PackageProgress step={pkg.step} />
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="grid h-fit gap-6">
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
                            </dl>
                        </div>

                        <div className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">Pakket</h2>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Pakketnummer"
                                    value={pkg.package_number}
                                />
                                {pkg.description && (
                                    <Detail
                                        label="Inhoud"
                                        value={pkg.description}
                                    />
                                )}
                                <Detail
                                    label="Gewicht"
                                    value={
                                        pkg.weight_kg
                                            ? `${pkg.weight_kg} kg`
                                            : 'Nog niet aangemeld'
                                    }
                                />
                                <Detail
                                    label="Afmetingen"
                                    value={pkg.dimensions}
                                />
                                <Detail
                                    label="Prijs"
                                    value={
                                        pkg.price
                                            ? formatPrice(pkg.price)
                                            : null
                                    }
                                />
                                <Detail label="Rayon" value={pkg.province} />
                            </dl>
                        </div>

                        {pkg.deviations.length > 0 && (
                            <div className="rounded-xl border p-6">
                                <h2 className="mb-4 font-semibold">
                                    Meldingen
                                </h2>
                                <DeviationList deviations={pkg.deviations} />
                            </div>
                        )}

                        <div className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">
                                Statusgeschiedenis
                            </h2>
                            <StatusTimeline logs={pkg.logs} />
                        </div>
                    </div>

                    <aside className="h-fit space-y-3 rounded-xl border p-6 lg:sticky lg:top-4">
                        <h2 className="font-semibold">Acties</h2>

                        {can.advance && pkg.next_phase && (
                            <Form {...packages.advance.form(pkg.id)}>
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="h-auto w-full justify-start bg-[#3753a2] py-3 text-left whitespace-normal text-white hover:bg-[#2c4485]"
                                    >
                                        <ArrowRight />
                                        {pkg.next_phase}
                                    </Button>
                                )}
                            </Form>
                        )}

                        {can.printLabel && (
                            <Button
                                asChild
                                variant="outline"
                                className="w-full justify-start"
                            >
                                <a
                                    href={packages.label.url(pkg.id)}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer />
                                    Verzendlabel printen
                                </a>
                            </Button>
                        )}

                        {can.printLabel && (
                            <Button
                                asChild
                                variant="outline"
                                className="w-full justify-start"
                            >
                                <a href={packages.packingSlip.url(pkg.id)}>
                                    <FileDown />
                                    Pakbon voor in het pakket
                                </a>
                            </Button>
                        )}

                        {can.printLabel && (
                            <Button
                                asChild
                                variant="outline"
                                className="w-full justify-start"
                            >
                                <a href={retours.slip.url(pkg.id)}>
                                    <FileDown />
                                    Retourbon voor in het pakket
                                </a>
                            </Button>
                        )}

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

                        {pkg.retour && (
                            <div className="rounded-lg bg-muted p-3 text-sm">
                                <p className="font-medium">Retour</p>
                                <p className="text-muted-foreground">
                                    {pkg.retour.stage}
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
