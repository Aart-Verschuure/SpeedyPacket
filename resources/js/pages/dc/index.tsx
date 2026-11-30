import { Form, Head, Link, router } from '@inertiajs/react';
import {
    ClipboardList,
    Package,
    ScanLine,
    Search,
    Warehouse,
} from 'lucide-react';
import PackageStatusBadge from '@/components/package-status-badge';
import Pagination from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/lib/packages';
import dc from '@/routes/dc';

type DcPackage = {
    id: number;
    tracking_code: string;
    receiver_name: string;
    city: string;
    province: string;
    status: string;
    status_color: string;
    location: string | null;
    desired_delivery_date: string;
};

type Center = {
    id: number;
    name: string;
    address: string;
    province: string;
};

type Props = {
    center: Center;
    centers: { id: number; name: string }[];
    packages: Paginated<DcPackage>;
    filters: { zoek: string; provincie: number | null; filter: string };
    provinces: { id: number; name: string }[];
    openTasks: number;
};

const scopes = [
    { value: 'in-dc', label: 'In het DC' },
    { value: 'onderweg', label: 'Onderweg naar DC' },
    { value: 'koerier', label: 'Bij koerier' },
    { value: 'alle', label: 'Alle' },
];

export default function DcIndex({
    center,
    centers,
    packages: list,
    filters,
    provinces,
    openTasks,
}: Props) {
    return (
        <>
            <Head title={center.name} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-bold">
                            <Warehouse className="size-6 text-[#3753a2]" />
                            {center.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {center.address} · rayon {center.province}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Scan een pakket bij binnenkomst: status en
                            opslaglocatie worden automatisch bepaald.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {centers.length > 0 && (
                            <select
                                value={center.id}
                                onChange={(e) =>
                                    router.visit(
                                        dc.centers.show(Number(e.target.value)),
                                    )
                                }
                                className="h-9 rounded-md border bg-background px-3 text-sm font-medium"
                                aria-label="Wissel van distributiecentrum"
                            >
                                {centers.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        )}
                        <Button asChild variant="outline">
                            <Link href={dc.tasks.index()}>
                                <ClipboardList />
                                Taken
                                {openTasks > 0 && (
                                    <span className="rounded-full bg-orange-500 px-2 text-xs text-white">
                                        {openTasks}
                                    </span>
                                )}
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="lg"
                            className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                        >
                            <Link href={dc.scan()}>
                                <ScanLine />
                                Pakket scannen
                            </Link>
                        </Button>
                    </div>
                </div>

                <Form
                    action={dc.centers.show(center.id)}
                    method="get"
                    className="grid gap-2 sm:grid-cols-[1fr_12rem_12rem_auto]"
                >
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="zoek"
                            defaultValue={filters.zoek}
                            placeholder="Trackingcode, pakketnummer of naam"
                            className="pl-9"
                            aria-label="Zoeken"
                        />
                    </div>
                    <select
                        name="provincie"
                        defaultValue={filters.provincie ?? ''}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        aria-label="Provincie"
                    >
                        <option value="">Alle provincies</option>
                        {provinces.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.name}
                            </option>
                        ))}
                    </select>
                    <select
                        name="filter"
                        defaultValue={filters.filter}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        aria-label="Welke pakketten"
                    >
                        {scopes.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        Filteren
                    </Button>
                </Form>

                {list.data.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <Package className="mx-auto size-10 text-muted-foreground" />
                        <p className="mt-3 font-medium">Geen pakketten</p>
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/50 text-left text-muted-foreground">
                                <tr>
                                    <th className="p-3 font-medium">
                                        Trackingcode
                                    </th>
                                    <th className="p-3 font-medium">
                                        Opslaglocatie
                                    </th>
                                    <th className="hidden p-3 font-medium md:table-cell">
                                        Ontvanger
                                    </th>
                                    <th className="hidden p-3 font-medium lg:table-cell">
                                        Bezorgdatum
                                    </th>
                                    <th className="p-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {list.data.map((p) => (
                                    <tr
                                        key={p.id}
                                        className="hover:bg-muted/50"
                                    >
                                        <td className="p-3">
                                            <Link
                                                href={dc.packages.show(p.id)}
                                                className="font-mono font-medium text-[#3753a2] hover:underline"
                                            >
                                                {p.tracking_code}
                                            </Link>
                                        </td>
                                        <td className="p-3">
                                            {p.location ?? (
                                                <span className="text-muted-foreground">
                                                    {p.province}
                                                </span>
                                            )}
                                        </td>
                                        <td className="hidden p-3 md:table-cell">
                                            {p.receiver_name}, {p.city}
                                        </td>
                                        <td className="hidden p-3 lg:table-cell">
                                            {p.desired_delivery_date}
                                        </td>
                                        <td className="p-3">
                                            <PackageStatusBadge
                                                status={p.status}
                                                color={p.status_color}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination links={list.links} />
            </div>
        </>
    );
}

DcIndex.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Distributiecentrum', href: dc.index() },
        { title: props.center.name, href: dc.centers.show(props.center.id) },
    ],
});
