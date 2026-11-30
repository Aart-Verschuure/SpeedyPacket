import { Form, Head, Link } from '@inertiajs/react';
import { CheckCircle2, MapPin, Phone, ScanLine } from 'lucide-react';
import { useState } from 'react';
import DeviationForm from '@/components/deviation-form';
import DeviationList from '@/components/deviation-list';
import InputError from '@/components/input-error';
import PackageStatusBadge from '@/components/package-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Deviation, TimeSlot } from '@/lib/packages';
import { timeSlotLabels } from '@/lib/packages';
import courier from '@/routes/courier';

type Props = {
    package: {
        id: number;
        tracking_code: string;
        status: string;
        status_color: string;
        step: number;
        receiver_name: string;
        address: string;
        postal_code: string;
        city: string;
        phone: string | null;
        time_slot: TimeSlot;
        weight_kg: string | null;
        delivered_at: string | null;
        deviations: Deviation[];
    };
    canDeliver: boolean;
    scanned: boolean;
    pickupPoints: { id: number; label: string }[];
    deviationTypes: Record<string, string>;
    deliveredToOptions: Record<string, string>;
};

/**
 * Een pakket bekijken en afleveren. De koerier kan niets aan de gegevens
 * veranderen; hij kiest alleen waar hij het pakket heeft afgeleverd.
 */
export default function CourierShow({
    package: pkg,
    canDeliver,
    scanned,
    pickupPoints,
    deviationTypes,
    deliveredToOptions,
}: Props) {
    const [deliveredTo, setDeliveredTo] = useState('receiver');
    const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${pkg.address}, ${pkg.postal_code} ${pkg.city}`)}`;

    return (
        <>
            <Head title={`Bezorgen ${pkg.tracking_code}`} />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-5 p-2 sm:p-4">
                {scanned && (
                    <p className="flex items-center gap-2 rounded-lg bg-green-50 p-3 text-sm font-medium text-green-800 dark:bg-green-500/10 dark:text-green-300">
                        <ScanLine className="size-4" />
                        QR-code gescand: dit is het juiste pakket.
                    </p>
                )}

                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-2xl font-bold">{pkg.address}</p>
                        <p className="text-muted-foreground">
                            {pkg.postal_code} {pkg.city}
                        </p>
                        <p className="mt-1 font-medium">{pkg.receiver_name}</p>
                        <p className="text-sm text-muted-foreground">
                            {timeSlotLabels[pkg.time_slot]}
                            {pkg.weight_kg && ` · ${pkg.weight_kg} kg`}
                        </p>
                    </div>
                    <PackageStatusBadge
                        status={pkg.status}
                        color={pkg.status_color}
                    />
                </div>

                <div className="grid grid-cols-2 gap-2">
                    <Button asChild variant="outline" size="lg">
                        <a href={mapsUrl} target="_blank" rel="noreferrer">
                            <MapPin />
                            Route
                        </a>
                    </Button>
                    {pkg.phone ? (
                        <Button asChild variant="outline" size="lg">
                            <a href={`tel:${pkg.phone}`}>
                                <Phone />
                                Bellen
                            </a>
                        </Button>
                    ) : (
                        <Button variant="outline" size="lg" disabled>
                            <Phone />
                            Geen nummer
                        </Button>
                    )}
                </div>

                <p className="font-mono text-sm text-muted-foreground">
                    {pkg.tracking_code}
                </p>

                <DeviationList deviations={pkg.deviations} />

                {canDeliver && (
                    <Form
                        {...courier.packages.deliver.form(pkg.id)}
                        className="grid gap-4 rounded-xl border p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <h2 className="text-lg font-bold">Afleveren</h2>
                                <fieldset className="grid gap-2">
                                    <legend className="mb-1 text-sm font-medium">
                                        Afgeleverd bij
                                    </legend>
                                    {Object.entries(deliveredToOptions).map(
                                        ([value, label]) => (
                                            <label
                                                key={value}
                                                className="flex cursor-pointer items-center gap-3 rounded-lg border p-4 has-checked:border-[#3753a2] has-checked:bg-[#3753a2]/5"
                                            >
                                                <input
                                                    type="radio"
                                                    name="delivered_to"
                                                    value={value}
                                                    checked={
                                                        deliveredTo === value
                                                    }
                                                    onChange={() =>
                                                        setDeliveredTo(value)
                                                    }
                                                    className="size-5 accent-[#3753a2]"
                                                />
                                                {label}
                                            </label>
                                        ),
                                    )}
                                    <InputError message={errors.delivered_to} />
                                </fieldset>

                                {deliveredTo === 'neighbor' && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="delivered_note">
                                            Bij welke buren?
                                        </Label>
                                        <Input
                                            id="delivered_note"
                                            name="delivered_note"
                                            placeholder="Bijv. huisnummer 14"
                                            required
                                        />
                                        <InputError
                                            message={errors.delivered_note}
                                        />
                                    </div>
                                )}

                                {deliveredTo === 'package_pickup' && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="delivered_note">
                                            Welk ophaalpunt?
                                        </Label>
                                        <select
                                            id="delivered_note"
                                            name="delivered_note"
                                            required
                                            className="h-11 rounded-md border bg-background px-3 text-sm"
                                        >
                                            {pickupPoints.map((p) => (
                                                <option
                                                    key={p.id}
                                                    value={p.label}
                                                >
                                                    {p.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.delivered_note}
                                        />
                                    </div>
                                )}

                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={processing}
                                    className="h-14 bg-green-600 text-base text-white hover:bg-green-700"
                                >
                                    <CheckCircle2 className="size-5" />
                                    Pakket afgeleverd
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                {!canDeliver && !pkg.delivered_at && (
                    <p className="rounded-lg bg-muted p-3 text-sm">
                        Dit pakket breng je naar het lokale verzamelpunt. Daar
                        wordt het gescand.
                    </p>
                )}

                <details className="rounded-xl border p-4">
                    <summary className="cursor-pointer font-semibold">
                        Afwijking melden
                    </summary>
                    <div className="mt-3">
                        <DeviationForm
                            packageId={pkg.id}
                            types={deviationTypes}
                        />
                    </div>
                </details>

                <Button asChild variant="ghost">
                    <Link href={courier.index()}>Terug naar mijn rit</Link>
                </Button>
            </div>
        </>
    );
}

CourierShow.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Mijn rit', href: courier.index() },
        {
            title: props.package.address,
            href: courier.packages.show(props.package.id),
        },
    ],
});
