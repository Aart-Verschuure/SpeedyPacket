import { Head } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import {
    Ban,
    CarFront,
    Construction,
    ExternalLink,
    TrafficCone,
    TriangleAlert,
} from 'lucide-react';
import type { Incident } from '@/lib/traffic';
import { incidentColors } from '@/lib/traffic';
import courier from '@/routes/courier';

// Leaflet pas laden als de pagina in de browser staat, en alleen hier.
const TrafficMap = lazy(() => import('@/components/traffic-map'));

type Props = {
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
 * Verkeersinformatie voor de koerier: een kaart en per provincie de
 * belangrijkste meldingen. Apart van de rit, zodat die lijst kort blijft.
 */
export default function CourierTraffic({ traffic }: Props) {
    return (
        <>
            <Head title="Verkeersinformatie" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 p-2 sm:p-4">
                <section>
                    <h1 className="flex items-center gap-2 text-2xl font-bold">
                        <TrafficCone className="size-6 text-orange-500" />
                        Verkeersinformatie
                    </h1>
                    <p className="mb-4 text-sm text-muted-foreground">
                        Files, ongevallen en wegwerkzaamheden in je rayon en in
                        de provincies waar je pakketten heen moeten. Bron: NDW.
                    </p>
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

CourierTraffic.layout = {
    breadcrumbs: [
        { title: 'Mijn rit', href: courier.index() },
        { title: 'Verkeersinformatie', href: courier.traffic() },
    ],
};
