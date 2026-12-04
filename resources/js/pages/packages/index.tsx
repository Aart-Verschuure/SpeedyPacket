import { Form, Head, Link } from '@inertiajs/react';
import { Package, Search, Send } from 'lucide-react';
import PackageStatusBadge from '@/components/package-status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { PackageSummary } from '@/lib/packages';
import packages from '@/routes/packages';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    packages: {
        data: PackageSummary[];
        links: PaginationLink[];
        total: number;
    };
    search: string;
    filters: { datum: string; status: number | null };
    statuses: { id: number; name: string }[];
    toRegister: number;
};

export default function PackagesIndex({
    packages: list,
    search,
    filters,
    statuses,
    toRegister,
}: Props) {
    const isFiltered =
        search !== '' || filters.datum !== '' || filters.status !== null;

    return (
        <>
            <Head title="Mijn zendingen" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold">Mijn zendingen</h1>
                        <p className="text-sm text-muted-foreground">
                            Alle pakketten die je hebt aangemeld of die bij je
                            besteld zijn.
                        </p>
                    </div>
                    <Button
                        asChild
                        className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                    >
                        <Link href={packages.create()}>
                            <Send />
                            Pakket aanmelden
                        </Link>
                    </Button>
                </div>

                {toRegister > 0 && (
                    <p className="rounded-lg border-2 border-orange-300 bg-orange-50 p-4 text-sm font-medium dark:bg-orange-500/10">
                        Er{' '}
                        {toRegister === 1
                            ? 'is 1 nieuwe bestelling'
                            : `zijn ${toRegister} nieuwe bestellingen`}{' '}
                        die je nog moet aanmelden. Ze staan hieronder met het
                        label “Aanmelden”.
                    </p>
                )}

                <Form
                    action={packages.index()}
                    method="get"
                    className="grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_14rem_auto_auto]"
                >
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="zoek"
                            defaultValue={search}
                            placeholder="Zoek op trackingcode, naam of plaats"
                            className="pl-9"
                            aria-label="Zoeken"
                        />
                    </div>
                    <Input
                        type="date"
                        name="datum"
                        defaultValue={filters.datum}
                        aria-label="Bezorgdatum"
                        title="Bezorgdatum"
                    />
                    <select
                        name="status"
                        defaultValue={filters.status ?? ''}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        aria-label="Status"
                    >
                        <option value="">Alle statussen</option>
                        {statuses.map((s) => (
                            <option key={s.id} value={s.id}>
                                {s.name}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        Filteren
                    </Button>
                    {isFiltered && (
                        <Button asChild variant="ghost">
                            <Link href={packages.index()}>Wissen</Link>
                        </Button>
                    )}
                </Form>

                {list.data.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <Package className="mx-auto size-10 text-muted-foreground" />
                        <p className="mt-3 font-medium">
                            {isFiltered
                                ? 'Geen zendingen gevonden met deze filters'
                                : 'Je hebt nog geen pakketten aangemeld'}
                        </p>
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
                                        Ontvanger
                                    </th>
                                    <th className="hidden p-3 font-medium md:table-cell">
                                        Adres
                                    </th>
                                    <th className="hidden p-3 font-medium sm:table-cell">
                                        Bezorgdatum
                                    </th>
                                    <th className="p-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {list.data.map((p) => (
                                    <tr
                                        key={p.id}
                                        className="transition hover:bg-muted/50"
                                    >
                                        <td className="p-3">
                                            <Link
                                                href={packages.show(p.id)}
                                                className="font-mono font-medium text-[#3753a2] hover:underline"
                                            >
                                                {p.tracking_code}
                                            </Link>
                                        </td>
                                        <td className="p-3">
                                            {p.receiver_name}
                                        </td>
                                        <td className="hidden p-3 text-muted-foreground md:table-cell">
                                            {p.address}, {p.postal_code}{' '}
                                            {p.city}
                                        </td>
                                        <td className="hidden p-3 sm:table-cell">
                                            {p.desired_delivery_date}
                                        </td>
                                        <td className="p-3">
                                            {p.needs_registration ? (
                                                <span className="rounded-full bg-orange-500 px-2.5 py-0.5 text-xs font-semibold text-white">
                                                    Aanmelden
                                                </span>
                                            ) : (
                                                <PackageStatusBadge
                                                    status={p.status}
                                                    color={p.status_color}
                                                />
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {list.links.length > 3 && (
                    <nav className="flex flex-wrap gap-1">
                        {list.links.map((link, i) =>
                            link.url ? (
                                <Link
                                    key={i}
                                    href={link.url}
                                    preserveScroll
                                    className={
                                        'rounded-md border px-3 py-1.5 text-sm ' +
                                        (link.active
                                            ? 'border-[#3753a2] bg-[#3753a2] text-white'
                                            : 'hover:bg-muted')
                                    }
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <span
                                    key={i}
                                    className="rounded-md border px-3 py-1.5 text-sm text-muted-foreground"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

PackagesIndex.layout = {
    breadcrumbs: [{ title: 'Mijn zendingen', href: packages.index() }],
};
