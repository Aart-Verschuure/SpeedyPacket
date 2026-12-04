import { Head, Link } from '@inertiajs/react';
import { ChevronRight, MapPin, ScanLine, Warehouse } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { TimeSlot } from '@/lib/packages';
import { timeSlotLabels } from '@/lib/packages';
import courier from '@/routes/courier';

type Stop = {
    id: number;
    tracking_code: string;
    receiver_name: string;
    address: string;
    postal_code: string;
    city: string;
    time_slot: TimeSlot;
    province: string;
};

type Props = {
    toDeliver: Stop[];
    toCollectionPoint: Stop[];
};

/**
 * De lijst van de koerier, gemaakt voor een telefoonscherm: grote
 * knoppen, één kolom en de belangrijkste informatie bovenaan.
 */
export default function CourierIndex({ toDeliver, toCollectionPoint }: Props) {
    return (
        <>
            <Head title="Mijn rit" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-2 sm:p-4">
                <Button
                    asChild
                    size="lg"
                    className="h-14 bg-[#3753a2] text-base text-white hover:bg-[#2c4485]"
                >
                    <Link href={courier.scan()}>
                        <ScanLine className="size-5" />
                        Pakket scannen bij aflevering
                    </Link>
                </Button>

                <section>
                    <h2 className="mb-2 text-lg font-bold">
                        Te bezorgen ({toDeliver.length})
                    </h2>
                    {toDeliver.length === 0 ? (
                        <p className="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Geen pakketten om te bezorgen.
                        </p>
                    ) : (
                        <StopList stops={toDeliver} />
                    )}
                    <p className="mt-2 text-xs text-muted-foreground">
                        Gesorteerd op postcode. Je bepaalt zelf je route.
                    </p>
                </section>

                {toCollectionPoint.length > 0 && (
                    <section>
                        <h2 className="mb-2 flex items-center gap-2 text-lg font-bold">
                            <Warehouse className="size-5" />
                            Naar lokaal verzamelpunt ({toCollectionPoint.length}
                            )
                        </h2>
                        <StopList stops={toCollectionPoint} />
                    </section>
                )}
            </div>
        </>
    );
}

function StopList({ stops }: { stops: Stop[] }) {
    return (
        <ul className="divide-y rounded-xl border">
            {stops.map((stop) => (
                <li key={stop.id}>
                    <Link
                        href={courier.packages.show(stop.id)}
                        className="flex items-center gap-3 p-4 active:bg-muted"
                    >
                        <MapPin className="size-5 shrink-0 text-[#3753a2]" />
                        <div className="min-w-0 flex-1">
                            <p className="font-semibold">{stop.address}</p>
                            <p className="text-sm text-muted-foreground">
                                {stop.postal_code} {stop.city} ·{' '}
                                {stop.receiver_name}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {timeSlotLabels[stop.time_slot]}
                            </p>
                        </div>
                        <ChevronRight className="size-5 text-muted-foreground" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}

CourierIndex.layout = {
    breadcrumbs: [{ title: 'Mijn rit', href: courier.index() }],
};
