import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    MapPin,
    PackageSearch,
    RotateCcw,
    Send,
} from 'lucide-react';
import { volgen } from '@/routes';
import packages from '@/routes/packages';
import pickupPoints from '@/routes/pickup-points';
import retours from '@/routes/retours';

const actions = [
    {
        icon: PackageSearch,
        title: 'Pakket volgen',
        text: 'Zie direct waar je pakket is en wanneer het bezorgd wordt.',
        href: volgen(),
    },
    {
        icon: Send,
        title: 'Pakket versturen',
        text: 'Meld je pakket online aan en print het verzendlabel.',
        href: packages.create(),
    },
    {
        icon: RotateCcw,
        title: 'Retour aanmelden',
        text: 'Stuur een pakket eenvoudig terug naar de afzender.',
        href: retours.index(),
    },
    {
        icon: MapPin,
        title: 'Ophaalpunt vinden',
        text: 'Niet thuis? Haal je pakket op bij een punt in de buurt.',
        href: pickupPoints.index(),
    },
];

/**
 * De vier snelle acties, in dezelfde stijl als op de publieke homepagina.
 */
export default function QuickActions() {
    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {actions.map(({ icon: Icon, title, text, href }) => (
                <Link
                    key={title}
                    href={href}
                    className="group rounded-2xl border bg-card p-6 text-card-foreground shadow-lg shadow-slate-900/5 transition hover:-translate-y-1 hover:border-orange-300"
                >
                    <span className="flex size-12 items-center justify-center rounded-xl bg-orange-50 text-orange-500 transition group-hover:bg-orange-500 group-hover:text-white dark:bg-orange-500/10">
                        <Icon className="size-6" />
                    </span>
                    <h3 className="mt-4 font-bold">{title}</h3>
                    <p className="mt-1 text-sm text-muted-foreground">{text}</p>
                    <span className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-orange-600">
                        Ga verder
                        <ArrowRight className="size-4 transition group-hover:translate-x-1" />
                    </span>
                </Link>
            ))}
        </div>
    );
}
