import { Form, Head } from '@inertiajs/react';
import { PackageSearch, Search } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { volgen } from '@/routes';

type StatusLog = {
    id: number;
    status: string | null;
    phase: string | null;
    date: string | null;
};

type TrackedPackage = {
    tracking_code: string;
    package_number: string;
    status: string | null;
    status_color: string | null;
    expected_delivery_date: string | null;
    delivered_at: string | null;
    delivered_to: string | null;
    weight_kg: string;
    logs: StatusLog[];
};

const deliveredToLabels: Record<string, string> = {
    receiver: 'Ontvanger',
    neighbor: 'Buren',
    returned: 'Retour afzender',
    broken: 'Beschadigd',
    package_pickup: 'Ophaalpunt',
};

export default function Volgen({
    code,
    package: pkg,
}: {
    code: string;
    package: TrackedPackage | null;
}) {
    return (
        <>
            <Head title="Pakket volgen" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Pakket volgen</h1>
                    <p className="text-sm text-muted-foreground">
                        Vul je trackingcode in om te zien waar je pakket is.
                    </p>
                </div>

                <Form
                    action={volgen()}
                    method="get"
                    className="flex flex-col gap-2 sm:flex-row"
                >
                    <div className="relative flex-1">
                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="code"
                            defaultValue={code}
                            placeholder="Bijv. 3SPKT1234567890"
                            className="pl-9"
                            aria-label="Trackingcode"
                            required
                        />
                    </div>
                    <Button type="submit">Volgen</Button>
                </Form>

                {code !== '' && !pkg && (
                    <div className="rounded-xl border border-dashed p-8 text-center">
                        <PackageSearch className="mx-auto size-10 text-muted-foreground" />
                        <p className="mt-3 font-medium">
                            Geen pakket gevonden met trackingcode{' '}
                            <span className="font-mono">{code}</span>
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Controleer de code en probeer het opnieuw.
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
                                    Pakketnummer {pkg.package_number} ·{' '}
                                    {pkg.weight_kg} kg
                                </p>
                            </div>
                            {pkg.status && (
                                <span
                                    className="rounded-full px-3 py-1 text-sm font-semibold text-white"
                                    style={{
                                        backgroundColor:
                                            pkg.status_color ?? '#3753a2',
                                    }}
                                >
                                    {pkg.status}
                                </span>
                            )}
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
                            <h2 className="font-semibold">
                                Statusgeschiedenis
                            </h2>
                            {pkg.logs.length === 0 ? (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    Er zijn nog geen statusupdates.
                                </p>
                            ) : (
                                <ol className="mt-4 space-y-4 border-l pl-6">
                                    {pkg.logs.map((log, i) => (
                                        <li key={log.id} className="relative">
                                            <span
                                                className={
                                                    'absolute top-1.5 -left-[1.95rem] size-3 rounded-full ' +
                                                    (i === 0
                                                        ? 'bg-[#3753a2]'
                                                        : 'bg-muted-foreground/40')
                                                }
                                            />
                                            <p className="font-medium">
                                                {log.phase ?? log.status}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {log.date}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            )}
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
