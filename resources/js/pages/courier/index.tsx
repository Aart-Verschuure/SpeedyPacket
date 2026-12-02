import { Head, Link } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import {
    Ban,
    CarFront,
    ChevronRight,
    Construction,
    ExternalLink,
    MapPin,
    ScanLine,
    TrafficCone,
    TriangleAlert,
    Warehouse,
} from 'lucide-react';
import type { Incident } from '@/lib/traffic';
import { incidentColors } from '@/lib/traffic';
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

// Leaflet pas laden als de pagina in de browser staat, en alleen hier.
const TrafficMap = lazy(() => import('@/components/traffic-map'));

type Props = {
    toDeliver: Stop[];
    toCollectionPoint: Stop[];
    traffic: {
        province: string;
        bounds: [number, number, number, number] | null;
        available: boolean;
        total: number;
        items: Incident[];
    }[];
};

const incidentIcons = {
    File: { icon: TrafficCone, className: 'text-red-600' },
    Ongeval: { icon: CarFront, className: 'text-red-600' },
    Obstakel: { icon: TriangleAlert, className: 'text-orange-500' },
    Afsluiting: { icon: Ban, className: 'text-amber-600' },
    Wegwerkzaamheden: { icon: Construction, className: 'text-amber-600' },
} as const;

function mapUrl(item: Incident): string {
    return `https://www.openstreetmap.org/?mlat=${item.lat}&mlon=${item.lon}#map=15/${item.lat}/${item.lon}`;
}

// Vertraging, lengte en tot wanneer, bijv. "+12 min · 3.5 km · tot 4 dec. 18:00".
function incidentDetails(item: Incident): string {
    return [
        item.delay_minutes !== null && `+${item.delay_minutes} min`,
        item.length_km !== null && `${item.length_km} km`,
        item.until && `tot ${formatUntil(item.until)}`,
    ]
        .filter(Boolean)
        .join(' · ');
}

function formatUntil(until: string): string {
    return new Date(until).toLocaleString('nl-NL', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

/**
 * De lijst van de koerier, gemaakt voor een telefoonscherm: grote
 * knoppen, één kolom en de belangrijkste informatie bovenaan.
 */
export default function CourierIndex({
    toDeliver,
    toCollectionPoint,
    traffic,
}: Props) {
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

                <section>
                    <h2 className="mb-2 flex items-center gap-2 text-lg font-bold">
                        <TrafficCone className="size-5 text-orange-500" />
                        Verkeer in je rayon
                    </h2>
                    {traffic.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            Geen rayon bekend.
                        </p>
                    )}
                    {traffic.some((area) => area.available) && (
                        <div className="mb-3 grid gap-2">
                            <Suspense
                                fallback={
                                    <div className="h-72 animate-pulse rounded-xl bg-muted sm:h-96" />
                                }
                            >
                                <TrafficMap
                                    incidents={traffic.flatMap(
                                        (area) => area.items,
                                    )}
                                    areas={traffic.flatMap((area) =>
                                        area.bounds ? [area.bounds] : [],
                                    )}
                                    details={incidentDetails}
                                />
                            </Suspense>
                            <ul className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                {(
                                    [
                                        ['File / ongeval', incidentColors.File],
                                        ['Obstakel', incidentColors.Obstakel],
                                        [
                                            'Afsluiting / werkzaamheden',
                                            incidentColors.Afsluiting,
                                        ],
                                    ] as const
                                ).map(([label, color]) => (
                                    <li
                                        key={label}
                                        className="flex items-center gap-1.5"
                                    >
                                        <span
                                            className="size-3 rounded-full"
                                            style={{ backgroundColor: color }}
                                        />
                                        {label}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <div className="grid gap-3">
                        {traffic.map((area) => (
                            <div
                                key={area.province}
                                className="rounded-xl border p-4"
                            >
                                <h3 className="mb-2 font-semibold">
                                    {area.province}
                                </h3>
                                {!area.available ? (
                                    <p className="text-sm text-muted-foreground">
                                        Verkeersinformatie is op dit moment niet
                                        beschikbaar.
                                    </p>
                                ) : area.items.length === 0 ? (
                                    <p className="text-sm text-green-700 dark:text-green-400">
                                        Geen files of wegwerkzaamheden gemeld.
                                    </p>
                                ) : (
                                    <ul className="grid gap-3">
                                        {area.items.map((item, i) => {
                                            const { icon: Icon, className } =
                                                incidentIcons[item.type];

                                            return (
                                                <li
                                                    key={i}
                                                    className="flex gap-3 text-sm"
                                                >
                                                    <Icon
                                                        className={`mt-0.5 size-4 shrink-0 ${className}`}
                                                    />
                                                    <div className="min-w-0">
                                                        <p className="font-medium">
                                                            {item.type}
                                                            {item.description !==
                                                                item.type &&
                                                                `: ${item.description}`}
                                                        </p>
                                                        <p className="text-muted-foreground">
                                                            {incidentDetails(
                                                                item,
                                                            )}
                                                        </p>
                                                        <a
                                                            href={mapUrl(item)}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="inline-flex items-center gap-1 text-[#3753a2] underline-offset-2 hover:underline"
                                                        >
                                                            Bekijk op kaart
                                                            <ExternalLink className="size-3" />
                                                        </a>
                                                    </div>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}
                                {area.available &&
                                    area.total > area.items.length && (
                                        <p className="mt-3 text-xs text-muted-foreground">
                                            De {area.items.length} belangrijkste
                                            van {area.total} meldingen. Bron:
                                            NDW.
                                        </p>
                                    )}
                            </div>
                        ))}
                    </div>
                </section>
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
