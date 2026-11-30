import { Head, Link } from '@inertiajs/react';
import { ChevronRight, Package, ShoppingBag } from 'lucide-react';
import PackageStatusBadge from '@/components/package-status-badge';
import Pagination from '@/components/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/lib/packages';
import orders from '@/routes/orders';

type Order = {
    id: number;
    tracking_code: string;
    description: string | null;
    sender: string;
    status: string;
    status_color: string;
    desired_delivery_date: string;
    is_delivered: boolean;
};

export default function OrdersIndex({
    orders: list,
}: {
    orders: Paginated<Order>;
}) {
    return (
        <>
            <Head title="Mijn bestellingen" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold">
                            Mijn bestellingen
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Volg je pakketten van besteld tot bezorgd.
                        </p>
                    </div>
                    <Button
                        asChild
                        className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                    >
                        <Link href={orders.create()}>
                            <ShoppingBag />
                            Bestellen
                        </Link>
                    </Button>
                </div>

                {list.data.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <Package className="mx-auto size-10 text-muted-foreground" />
                        <p className="mt-3 font-medium">
                            Je hebt nog niets besteld
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y rounded-xl border">
                        {list.data.map((o) => (
                            <li key={o.id}>
                                <Link
                                    href={orders.show(o.id)}
                                    className="flex flex-wrap items-center gap-3 p-4 transition hover:bg-muted/50"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="font-medium">
                                            {o.description ?? 'Pakket'}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {o.sender} ·{' '}
                                            <span className="font-mono">
                                                {o.tracking_code}
                                            </span>{' '}
                                            ·{' '}
                                            {o.is_delivered
                                                ? 'bezorgd'
                                                : `bezorging ${o.desired_delivery_date}`}
                                        </p>
                                    </div>
                                    <PackageStatusBadge
                                        status={o.status}
                                        color={o.status_color}
                                    />
                                    <ChevronRight className="size-4 text-muted-foreground" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination links={list.links} />
            </div>
        </>
    );
}

OrdersIndex.layout = {
    breadcrumbs: [{ title: 'Mijn bestellingen', href: orders.index() }],
};
