import { Form, Head } from '@inertiajs/react';
import { Clock, MapPin, Search } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import pickupPoints from '@/routes/pickup-points';

type PickupPoint = {
    id: number;
    name: string;
    address: string;
    postal_code: string;
    city: string;
    province: string | null;
    opening_hours: string;
};

type Props = {
    postcode: string;
    points: PickupPoint[] | null;
    unavailable: boolean;
};

export default function PickupPointsIndex({
    postcode,
    points,
    unavailable,
}: Props) {
    return (
        <>
            <Head title="Ophaalpunt vinden" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Ophaalpunt vinden</h1>
                    <p className="text-sm text-muted-foreground">
                        Vul je postcode in en zie de ophaalpunten bij jou in de
                        buurt. Niet thuis? Dan kan de koerier je pakket hier
                        afleveren.
                    </p>
                </div>

                <Form
                    action={pickupPoints.index()}
                    method="get"
                    className="grid gap-2 sm:max-w-md"
                >
                    {({ errors, processing }) => (
                        <>
                            <Label htmlFor="postcode">Postcode</Label>
                            <div className="flex gap-2">
                                <div className="relative flex-1">
                                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        id="postcode"
                                        name="postcode"
                                        defaultValue={postcode}
                                        placeholder="1234 AB"
                                        className="pl-9"
                                        required
                                    />
                                </div>
                                <Button
                                    type="submit"
                                    className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                    disabled={processing}
                                >
                                    Zoeken
                                </Button>
                            </div>
                            <InputError message={errors.postcode} />
                        </>
                    )}
                </Form>

                {unavailable && (
                    <p className="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 sm:max-w-md dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        De ophaalpunten kunnen nu niet worden opgehaald.
                        Probeer het over een paar minuten opnieuw.
                    </p>
                )}

                {points && points.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Geen ophaalpunten gevonden bij{' '}
                        {postcode.toUpperCase()}. Controleer de postcode.
                    </p>
                )}

                {points && points.length > 0 && (
                    <div>
                        <h2 className="mb-3 font-semibold">
                            Ophaalpunten bij {postcode.toUpperCase()}
                        </h2>
                        <ul className="grid gap-4 md:grid-cols-2">
                            {points.map((point, i) => (
                                <li
                                    key={point.id}
                                    className="flex gap-4 rounded-xl border p-5"
                                >
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-500 dark:bg-orange-500/10">
                                        <MapPin className="size-5" />
                                    </span>
                                    <div>
                                        <p className="font-semibold">
                                            {point.name}
                                            {i === 0 && (
                                                <span className="ml-2 rounded-full bg-[#3753a2]/10 px-2 py-0.5 text-xs font-medium text-[#3753a2]">
                                                    Dichtstbij
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-sm">
                                            {point.address}, {point.postal_code}{' '}
                                            {point.city}
                                        </p>
                                        {point.province && (
                                            <p className="text-sm text-muted-foreground">
                                                {point.province}
                                            </p>
                                        )}
                                        <p className="mt-2 flex items-center gap-1.5 text-sm text-muted-foreground">
                                            <Clock className="size-4" />
                                            {point.opening_hours}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-3 text-xs text-muted-foreground">
                            Servicepunten, postkantoren en pakketautomaten uit
                            OpenStreetMap (© OpenStreetMap-bijdragers).
                        </p>
                    </div>
                )}
            </div>
        </>
    );
}

PickupPointsIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Ophaalpunt vinden', href: pickupPoints.index() },
    ],
};
