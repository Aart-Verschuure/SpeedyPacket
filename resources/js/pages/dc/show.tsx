import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    MapPin,
    PackageCheck,
    RotateCcw,
    Truck,
} from 'lucide-react';
import Detail from '@/components/detail';
import DeviationForm from '@/components/deviation-form';
import DeviationList from '@/components/deviation-list';
import InputError from '@/components/input-error';
import PackageStatusBadge from '@/components/package-status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Deviation, TimeSlot } from '@/lib/packages';
import { deliveredToLabels, timeSlotLabels } from '@/lib/packages';
import dc from '@/routes/dc';

type Log = {
    id: number;
    phase: string;
    date: string | null;
    by: string | null;
    source: string;
};

type Props = {
    package: {
        id: number;
        tracking_code: string;
        package_number: string;
        status: string;
        status_color: string;
        phase: string;
        step: number;
        location: string | null;
        province: string;
        receiver: {
            name: string;
            address: string;
            email: string | null;
            phone: string | null;
        };
        sender: { name: string; address: string | null };
        description: string | null;
        weight_kg: string | null;
        dimensions: string | null;
        desired_delivery_date: string;
        time_slot: TimeSlot;
        courier: string | null;
        delivered_at: string | null;
        delivered_to: string | null;
        delivered_note: string | null;
        invoiced_at: string | null;
        logs: Log[];
        deviations: Deviation[];
        retour: {
            requested_at: string;
            is_paid: boolean;
            stage: string;
            received: boolean;
            returned: boolean;
        } | null;
    };
    nextStep: string | null;
    checkoutStep: string | null;
    couriers: { id: number; name: string; center: string | null }[];
    deviationTypes: Record<string, string>;
};

export default function DcShow({
    package: pkg,
    nextStep,
    checkoutStep,
    couriers,
    deviationTypes,
}: Props) {
    return (
        <>
            <Head title={`Pakket ${pkg.tracking_code}`} />

            <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            {pkg.package_number}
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

                {/* De opslaglocatie groot in beeld, zodat de medewerker meteen weet waar het pakket heen moet. */}
                <div className="flex items-center gap-4 rounded-xl border-2 border-[#3753a2] bg-[#3753a2]/5 p-5">
                    <MapPin className="size-8 shrink-0 text-[#3753a2]" />
                    <div>
                        <p className="text-xs text-muted-foreground uppercase">
                            Opslaglocatie
                        </p>
                        <p className="text-xl font-bold">
                            {pkg.location ?? `Nog geen plek (${pkg.province})`}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Huidige fase: {pkg.phase}
                        </p>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                    <div className="grid h-fit gap-6">
                        <section className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">Ontvanger</h2>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Naam"
                                    value={pkg.receiver.name}
                                />
                                <Detail
                                    label="Adres"
                                    value={pkg.receiver.address}
                                />
                                <Detail
                                    label="E-mail"
                                    value={pkg.receiver.email}
                                />
                                <Detail
                                    label="Telefoon"
                                    value={pkg.receiver.phone}
                                />
                                <Detail
                                    label="Bezorgdatum"
                                    value={`${pkg.desired_delivery_date}, ${timeSlotLabels[pkg.time_slot]}`}
                                />
                                <Detail label="Rayon" value={pkg.province} />
                            </dl>
                        </section>

                        <section className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">Pakket</h2>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <Detail
                                    label="Verzender"
                                    value={pkg.sender.name}
                                />
                                <Detail
                                    label="Inhoud"
                                    value={pkg.description}
                                />
                                <Detail
                                    label="Gewicht"
                                    value={
                                        pkg.weight_kg
                                            ? `${pkg.weight_kg} kg`
                                            : null
                                    }
                                />
                                <Detail
                                    label="Afmetingen"
                                    value={pkg.dimensions}
                                />
                                <Detail label="Koerier" value={pkg.courier} />
                                {pkg.delivered_at && (
                                    <Detail
                                        label="Afgeleverd"
                                        value={`${pkg.delivered_at} · ${deliveredToLabels[pkg.delivered_to ?? ''] ?? ''} ${pkg.delivered_note ?? ''}`}
                                    />
                                )}
                                {pkg.invoiced_at && (
                                    <Detail
                                        label="Gefactureerd"
                                        value={pkg.invoiced_at}
                                    />
                                )}
                            </dl>
                        </section>

                        {pkg.deviations.length > 0 && (
                            <section className="rounded-xl border p-6">
                                <h2 className="mb-4 font-semibold">
                                    Afwijkingen
                                </h2>
                                <DeviationList deviations={pkg.deviations} />
                            </section>
                        )}

                        <section className="rounded-xl border p-6">
                            <h2 className="mb-4 font-semibold">
                                Statusgeschiedenis
                            </h2>
                            <ol className="space-y-3 text-sm">
                                {pkg.logs.map((log) => (
                                    <li
                                        key={log.id}
                                        className="flex flex-wrap justify-between gap-2 border-b pb-2 last:border-0"
                                    >
                                        <span className="font-medium">
                                            {log.phase}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {log.date} ·{' '}
                                            {log.source === 'system'
                                                ? 'automatisch'
                                                : log.by}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        </section>
                    </div>

                    <aside className="grid h-fit gap-4 lg:sticky lg:top-4">
                        <section className="grid gap-3 rounded-xl border p-6">
                            <h2 className="font-semibold">Volgende stap</h2>

                            {nextStep && (
                                <Form {...dc.packages.advance.form(pkg.id)}>
                                    {({ processing, errors }) => (
                                        <>
                                            <Button
                                                type="submit"
                                                size="lg"
                                                disabled={processing}
                                                className="h-auto w-full justify-start bg-[#3753a2] py-3 text-left whitespace-normal text-white hover:bg-[#2c4485]"
                                            >
                                                <ArrowRight />
                                                {nextStep}
                                            </Button>
                                            <InputError
                                                message={errors.status}
                                            />
                                        </>
                                    )}
                                </Form>
                            )}

                            {checkoutStep && (
                                <Form
                                    {...dc.packages.checkout.form(pkg.id)}
                                    className="grid gap-2"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <Label htmlFor="courier_id">
                                                Uitschrijven: meegeven aan
                                                koerier
                                            </Label>
                                            <select
                                                id="courier_id"
                                                name="courier_id"
                                                required
                                                defaultValue=""
                                                className="h-10 rounded-md border bg-background px-3 text-sm"
                                            >
                                                <option value="" disabled>
                                                    Kies een koerier
                                                </option>
                                                {couriers.map((c) => (
                                                    <option
                                                        key={c.id}
                                                        value={c.id}
                                                    >
                                                        {c.name}
                                                        {c.center &&
                                                            ` (${c.center})`}
                                                    </option>
                                                ))}
                                            </select>
                                            {couriers.length === 0 && (
                                                <p className="text-sm text-amber-700 dark:text-amber-400">
                                                    Er zijn nog geen koeriers.
                                                    De beheerder kan die
                                                    aanmaken bij Gebruikers.
                                                </p>
                                            )}
                                            <InputError
                                                message={errors.courier_id}
                                            />
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                                className="h-auto justify-start py-3 text-left whitespace-normal"
                                            >
                                                <Truck />
                                                {checkoutStep}
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}

                            {!nextStep && !checkoutStep && (
                                <p className="text-sm text-muted-foreground">
                                    {pkg.step < 5
                                        ? 'Het pakket is nog niet binnen. Scan het bij binnenkomst.'
                                        : pkg.step === 9
                                          ? 'Onderweg naar het verzamelpunt. Scan het pakket bij aankomst.'
                                          : pkg.step === 8 || pkg.step === 12
                                            ? 'Klaargezet. Een magazijnmedewerker schrijft het pakket uit aan de koerier.'
                                            : 'Er is nu niets te doen in het distributiecentrum.'}
                                </p>
                            )}
                        </section>

                        {pkg.retour && (
                            <section className="grid gap-3 rounded-xl border p-6">
                                <h2 className="flex items-center gap-2 font-semibold">
                                    <RotateCcw className="size-4" />
                                    Retour
                                </h2>
                                <p className="text-sm">{pkg.retour.stage}</p>
                                {!pkg.retour.received && (
                                    <Form
                                        {...dc.packages.retour.receive.form(
                                            pkg.id,
                                        )}
                                    >
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            className="w-full justify-start"
                                        >
                                            <PackageCheck />
                                            Retourpakket ontvangen
                                        </Button>
                                    </Form>
                                )}
                                {pkg.retour.received &&
                                    !pkg.retour.returned && (
                                        <Form
                                            {...dc.packages.retour.return.form(
                                                pkg.id,
                                            )}
                                        >
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                className="w-full justify-start"
                                            >
                                                <Truck />
                                                Terugsturen naar verzender
                                            </Button>
                                        </Form>
                                    )}
                            </section>
                        )}

                        <section className="rounded-xl border p-6">
                            <h2 className="mb-3 font-semibold">
                                Afwijking melden
                            </h2>
                            <DeviationForm
                                packageId={pkg.id}
                                types={deviationTypes}
                            />
                        </section>

                        <Button asChild variant="ghost">
                            <Link href={dc.index()}>Terug naar overzicht</Link>
                        </Button>
                    </aside>
                </div>
            </div>
        </>
    );
}

DcShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Distributiecentrum', href: dc.index() },
        {
            title: props.package.tracking_code,
            href: dc.packages.show(props.package.id),
        },
    ],
});
