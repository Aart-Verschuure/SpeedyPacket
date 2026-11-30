import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Package, Truck } from 'lucide-react';
import PackageStatusBadge from '@/components/package-status-badge';
import QuickActions from '@/components/quick-actions';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import orders from '@/routes/orders';
import packages from '@/routes/packages';

type RecentPackage = {
    id: number;
    url: string;
    tracking_code: string;
    status: string;
    status_color: string;
    receiver_name: string;
    city: string;
    desired_delivery_date: string;
};

type Props = {
    role: 'ontvanger' | 'verzender';
    stats: {
        total: number;
        on_the_way: number;
        delivered: number;
        to_register: number;
    };
    recent: RecentPackage[];
    userName: string;
};

export default function Dashboard({ role, stats, recent }: Props) {
    const isSender = role === 'verzender';
    const overview = isSender ? packages.index() : orders.index();
    const create = isSender ? packages.create() : orders.create();

    const statCards = [
        {
            label: isSender ? 'Totaal aangemeld' : 'Totaal besteld',
            value: stats.total,
            icon: Package,
        },
        { label: 'Onderweg', value: stats.on_the_way, icon: Truck },
        { label: 'Bezorgd', value: stats.delivered, icon: CheckCircle2 },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-8">
                {/* De vier snelle acties, net als op de homepagina */}
                <QuickActions role={role} />

                {isSender && stats.to_register > 0 && (
                    <Link
                        href={packages.index()}
                        className="rounded-2xl border-2 border-orange-300 bg-orange-50 p-5 font-medium dark:bg-orange-500/10"
                    >
                        Je hebt {stats.to_register} nieuwe bestelling(en) om aan
                        te melden →
                    </Link>
                )}

                <div className="grid gap-4 sm:grid-cols-3">
                    {statCards.map(({ label, value, icon: Icon }) => (
                        <div
                            key={label}
                            className="flex items-center gap-4 rounded-2xl border bg-card p-5"
                        >
                            <span className="flex size-12 items-center justify-center rounded-xl bg-[#3753a2]/10 text-[#3753a2]">
                                <Icon className="size-6" />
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

                <div className="rounded-2xl border bg-card">
                    <div className="flex items-center justify-between border-b p-5">
                        <h2 className="text-lg font-bold">
                            {isSender
                                ? 'Recente zendingen'
                                : 'Recente bestellingen'}
                        </h2>
                        <Link
                            href={overview}
                            className="inline-flex items-center gap-1 text-sm font-semibold text-orange-600 hover:underline"
                        >
                            Alles bekijken
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>

                    {recent.length === 0 ? (
                        <div className="p-10 text-center">
                            <Package className="mx-auto size-10 text-muted-foreground" />
                            <p className="mt-3 font-medium">
                                {isSender
                                    ? 'Je hebt nog geen pakketten aangemeld'
                                    : 'Je hebt nog niets besteld'}
                            </p>
                            <Button
                                asChild
                                className="mt-4 bg-[#3753a2] text-white hover:bg-[#2c4485]"
                            >
                                <Link href={create}>
                                    {isSender
                                        ? 'Pakket aanmelden'
                                        : 'Bestellen'}
                                </Link>
                            </Button>
                        </div>
                    ) : (
                        <ul className="divide-y">
                            {recent.map((p) => (
                                <li key={p.id}>
                                    <Link
                                        href={p.url}
                                        className="flex flex-wrap items-center justify-between gap-3 p-5 transition hover:bg-muted/50"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {p.receiver_name}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                <span className="font-mono">
                                                    {p.tracking_code}
                                                </span>{' '}
                                                · {p.city} · bezorging{' '}
                                                {p.desired_delivery_date}
                                            </p>
                                        </div>
                                        <PackageStatusBadge
                                            status={p.status}
                                            color={p.status_color}
                                        />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}

Dashboard.layout = (props: Props) => ({
    bare: true,
    title: `Welkom, ${props.userName}`,
    description: 'Wat wil je vandaag doen?',
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
});
