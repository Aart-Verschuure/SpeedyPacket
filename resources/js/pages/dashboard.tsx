import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Package, Truck } from 'lucide-react';
import PackageStatusBadge from '@/components/package-status-badge';
import QuickActions from '@/components/quick-actions';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import packages from '@/routes/packages';

type RecentPackage = {
    id: number;
    tracking_code: string;
    status: string;
    status_color: string;
    receiver_name: string;
    city: string;
    desired_delivery_date: string;
};

type Props = {
    stats: { total: number; on_the_way: number; delivered: number };
    recent: RecentPackage[];
    userName: string;
};

export default function Dashboard({ stats, recent }: Props) {
    const statCards = [
        { label: 'Totaal verstuurd', value: stats.total, icon: Package },
        { label: 'Onderweg', value: stats.on_the_way, icon: Truck },
        { label: 'Bezorgd', value: stats.delivered, icon: CheckCircle2 },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex flex-col gap-8">
                {/* De vier snelle acties, net als op de homepagina */}
                <QuickActions />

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
                        <h2 className="text-lg font-bold">Recente zendingen</h2>
                        <Link
                            href={packages.index()}
                            className="inline-flex items-center gap-1 text-sm font-semibold text-orange-600 hover:underline"
                        >
                            Alle zendingen
                            <ArrowRight className="size-4" />
                        </Link>
                    </div>

                    {recent.length === 0 ? (
                        <div className="p-10 text-center">
                            <Package className="mx-auto size-10 text-muted-foreground" />
                            <p className="mt-3 font-medium">
                                Je hebt nog geen pakketten verstuurd
                            </p>
                            <p className="text-sm text-muted-foreground">
                                Verstuur je eerste pakket in een paar stappen.
                            </p>
                            <Button
                                asChild
                                className="mt-4 bg-[#3753a2] text-white hover:bg-[#2c4485]"
                            >
                                <Link href={packages.create()}>
                                    Pakket versturen
                                </Link>
                            </Button>
                        </div>
                    ) : (
                        <ul className="divide-y">
                            {recent.map((p) => (
                                <li key={p.id}>
                                    <Link
                                        href={packages.show(p.id)}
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
