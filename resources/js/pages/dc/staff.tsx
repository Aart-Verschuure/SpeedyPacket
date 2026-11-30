import { Head, Link } from '@inertiajs/react';
import { ChevronDown, PackageOpen, Truck, Warehouse } from 'lucide-react';
import dc from '@/routes/dc';

type Person = { id: number; name: string; username: string };

type Center = {
    id: number;
    name: string;
    city: string;
    province: string;
    warehouse: Person[];
    couriers: Person[];
    coordinators: Person[];
};

type Props = {
    centers: Center[];
};

function Count({ value }: { value: number }) {
    return (
        <span
            className={
                value === 0
                    ? 'inline-flex min-w-8 justify-center rounded-full bg-red-100 px-2 py-0.5 font-semibold text-red-700 dark:bg-red-500/15 dark:text-red-300'
                    : 'inline-flex min-w-8 justify-center rounded-full bg-[#3753a2]/10 px-2 py-0.5 font-semibold text-[#3753a2] dark:text-blue-300'
            }
        >
            {value}
        </span>
    );
}

function PeopleList({ title, people }: { title: string; people: Person[] }) {
    return (
        <div>
            <p className="mb-1 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {title}
            </p>
            {people.length === 0 ? (
                <p className="text-sm text-red-700 dark:text-red-300">
                    Niemand
                </p>
            ) : (
                <ul className="text-sm">
                    {people.map((p) => (
                        <li key={p.id}>
                            {p.name}{' '}
                            <span className="text-muted-foreground">
                                ({p.username})
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/**
 * Overzicht voor de coördinator: hoeveel medewerkers en koeriers elk
 * distributiecentrum heeft. Alleen bekijken; de beheerder past dit aan.
 */
export default function DcStaff({ centers }: Props) {
    const totalWarehouse = centers.reduce((n, c) => n + c.warehouse.length, 0);
    const totalCouriers = centers.reduce((n, c) => n + c.couriers.length, 0);

    return (
        <>
            <Head title="Medewerkers per distributiecentrum" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">
                        Medewerkers per distributiecentrum
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Hoeveel magazijnmedewerkers en koeriers er bij elk
                        centrum werken. Klik op een centrum om te zien wie. Moet
                        er iets veranderen? Vraag het de beheerder.
                    </p>
                </div>

                <div className="grid gap-3 sm:grid-cols-3">
                    {[
                        {
                            label: 'Distributiecentra',
                            value: centers.length,
                            icon: Warehouse,
                        },
                        {
                            label: 'Magazijnmedewerkers',
                            value: totalWarehouse,
                            icon: PackageOpen,
                        },
                        {
                            label: 'Koeriers',
                            value: totalCouriers,
                            icon: Truck,
                        },
                    ].map(({ label, value, icon: Icon }) => (
                        <div
                            key={label}
                            className="flex items-center gap-4 rounded-xl border p-4"
                        >
                            <span className="flex size-10 items-center justify-center rounded-xl bg-[#3753a2]/10 text-[#3753a2] dark:text-blue-300">
                                <Icon className="size-5" />
                            </span>
                            <div>
                                <p className="text-2xl font-bold">{value}</p>
                                <p className="text-sm text-muted-foreground">
                                    {label}
                                </p>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="overflow-hidden rounded-xl border">
                    <div className="hidden grid-cols-[1fr_9rem_9rem_2rem] gap-2 border-b bg-muted/50 p-3 text-sm font-medium text-muted-foreground sm:grid">
                        <span>Distributiecentrum</span>
                        <span className="text-center">Magazijn</span>
                        <span className="text-center">Koeriers</span>
                        <span />
                    </div>
                    <div className="divide-y">
                        {centers.map((center) => (
                            <details key={center.id} className="group">
                                <summary className="grid cursor-pointer list-none grid-cols-[1fr_auto_auto_2rem] items-center gap-2 p-3 hover:bg-muted/50 sm:grid-cols-[1fr_9rem_9rem_2rem] [&::-webkit-details-marker]:hidden">
                                    <span>
                                        <span className="font-medium">
                                            {center.name}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {center.province}
                                        </span>
                                    </span>
                                    <span
                                        className="text-center"
                                        title="Magazijnmedewerkers"
                                    >
                                        <Count
                                            value={center.warehouse.length}
                                        />
                                    </span>
                                    <span
                                        className="text-center"
                                        title="Koeriers"
                                    >
                                        <Count value={center.couriers.length} />
                                    </span>
                                    <ChevronDown className="size-4 text-muted-foreground transition-transform group-open:rotate-180" />
                                </summary>
                                <div className="grid gap-4 bg-muted/30 p-4 sm:grid-cols-3">
                                    <PeopleList
                                        title="Magazijnmedewerkers"
                                        people={center.warehouse}
                                    />
                                    <PeopleList
                                        title="Koeriers"
                                        people={center.couriers}
                                    />
                                    <PeopleList
                                        title="Coördinatoren"
                                        people={center.coordinators}
                                    />
                                    <Link
                                        href={dc.centers.show(center.id)}
                                        className="flex items-center gap-1 text-sm font-medium text-[#3753a2] hover:underline sm:col-span-3"
                                    >
                                        <Warehouse className="size-4" />
                                        Naar de pakketten van {center.name}
                                    </Link>
                                </div>
                            </details>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

DcStaff.layout = {
    breadcrumbs: [
        { title: 'Distributiecentrum', href: dc.index() },
        { title: 'Medewerkers', href: dc.staff.index() },
    ],
};
