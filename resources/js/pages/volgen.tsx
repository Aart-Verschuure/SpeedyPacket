import { Form, Head } from '@inertiajs/react';
import { PackageSearch, Search, ShieldCheck } from 'lucide-react';
import InputError from '@/components/input-error';
import PackageProgress from '@/components/package-progress';
import PackageStatusBadge from '@/components/package-status-badge';
import StatusTimeline from '@/components/status-timeline';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { StatusLog, TimeSlot } from '@/lib/packages';
import { deliveredToLabels, timeSlotLabels } from '@/lib/packages';
import { volgen } from '@/routes';

type TrackedPackage = {
    tracking_code: string;
    status: string;
    status_color: string;
    step: number;
    total_steps: number;
    city: string;
    time_slot: TimeSlot;
    expected_delivery_date: string | null;
    delivered_at: string | null;
    delivered_to: string | null;
    logs: StatusLog[];
};

type Props = {
    code: string;
    postcode: string;
    houseNumber: string;
    searched: boolean;
    package: TrackedPackage | null;
};

export default function Volgen({
    code,
    postcode,
    houseNumber,
    searched,
    package: pkg,
}: Props) {
    return (
        <>
            <Head title="Pakket volgen" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Pakket volgen</h1>
                    <p className="text-sm text-muted-foreground">
                        Vul je trackingcode in, en ter controle de postcode en
                        het huisnummer van het bezorgadres.
                    </p>
                </div>

                <Form
                    action={volgen()}
                    method="get"
                    className="grid gap-4 rounded-xl border p-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[1fr_9rem_7rem]">
                                <div className="grid gap-2">
                                    <Label htmlFor="code">Trackingcode</Label>
                                    <div className="relative">
                                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            id="code"
                                            name="code"
                                            defaultValue={code}
                                            placeholder="Bijv. SP123456789012"
                                            className="pl-9 font-mono"
                                            required
                                        />
                                    </div>
                                    <InputError message={errors.code} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="postcode">Postcode</Label>
                                    <Input
                                        id="postcode"
                                        name="postcode"
                                        defaultValue={postcode}
                                        placeholder="1234 AB"
                                        required
                                    />
                                    <InputError message={errors.postcode} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="huisnummer">
                                        Huisnummer
                                    </Label>
                                    <Input
                                        id="huisnummer"
                                        name="huisnummer"
                                        defaultValue={houseNumber}
                                        placeholder="12a"
                                        required
                                    />
                                    <InputError message={errors.huisnummer} />
                                </div>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                    <ShieldCheck className="size-4 text-[#3753a2]" />
                                    Postcode en huisnummer zijn een extra
                                    controle, zodat alleen jij je pakket kunt
                                    volgen.
                                </p>
                                <Button
                                    type="submit"
                                    className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                    disabled={processing}
                                >
                                    Volgen
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                {searched &&
                    !pkg &&
                    code !== '' &&
                    postcode !== '' &&
                    houseNumber !== '' && (
                        <div className="rounded-xl border border-dashed p-8 text-center">
                            <PackageSearch className="mx-auto size-10 text-muted-foreground" />
                            <p className="mt-3 font-medium">
                                Geen pakket gevonden
                            </p>
                            <p className="text-sm text-muted-foreground">
                                De combinatie van trackingcode, postcode en
                                huisnummer klopt niet. Controleer de gegevens en
                                probeer het opnieuw.
                            </p>
                        </div>
                    )}

                {pkg && (
                    <div className="rounded-xl border">
                        <div className="flex flex-wrap items-start justify-between gap-4 border-b p-6">
                            <div>
                                <p className="text-xs text-muted-foreground uppercase">
                                    Trackingcode
                                </p>
                                <p className="font-mono text-lg font-semibold">
                                    {pkg.tracking_code}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Bezorging in {pkg.city}
                                </p>
                            </div>
                            <PackageStatusBadge
                                status={pkg.status}
                                color={pkg.status_color}
                            />
                        </div>

                        <div className="border-b p-6">
                            <PackageProgress step={pkg.step} />
                        </div>

                        <div className="grid gap-4 border-b p-6 sm:grid-cols-2">
                            <div>
                                <p className="text-xs text-muted-foreground uppercase">
                                    {pkg.delivered_at
                                        ? 'Bezorgd op'
                                        : 'Verwachte bezorging'}
                                </p>
                                <p className="font-semibold">
                                    {pkg.delivered_at ??
                                        pkg.expected_delivery_date ??
                                        'Nog niet bekend'}
                                </p>
                                {!pkg.delivered_at && (
                                    <p className="text-sm text-muted-foreground">
                                        {timeSlotLabels[pkg.time_slot]}
                                    </p>
                                )}
                            </div>
                            {pkg.delivered_to && (
                                <div>
                                    <p className="text-xs text-muted-foreground uppercase">
                                        Afgeleverd bij
                                    </p>
                                    <p className="font-semibold">
                                        {deliveredToLabels[pkg.delivered_to] ??
                                            pkg.delivered_to}
                                    </p>
                                </div>
                            )}
                        </div>

                        <div className="p-6">
                            <h2 className="mb-4 font-semibold">
                                Statusgeschiedenis
                            </h2>
                            <StatusTimeline logs={pkg.logs} />
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

Volgen.layout = {
    breadcrumbs: [
        {
            title: 'Pakket volgen',
            href: volgen(),
        },
    ],
};
