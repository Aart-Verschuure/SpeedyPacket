import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    ClipboardCheck,
    Euro,
    MapPin,
    PackageSearch,
    RotateCcw,
    ShoppingBag,
} from 'lucide-react';
import { volgen } from '@/routes';
import orders from '@/routes/orders';
import packages from '@/routes/packages';
import pickupPoints from '@/routes/pickup-points';
import rates from '@/routes/rates';
import retours from '@/routes/retours';

const receiverActions = [
    {
        icon: ShoppingBag,
        title: 'Bestellen',
        text: 'Bestel bij een webwinkel en ontvang een track & trace-code.',
        href: orders.create(),
    },
    {
        icon: PackageSearch,
        title: 'Pakket volgen',
        text: 'Zie direct waar je pakket is en wanneer het bezorgd wordt.',
        href: volgen(),
    },
    {
        icon: RotateCcw,
        title: 'Retourneren',
        text: 'Stuur een pakket binnen 30 dagen terug naar de webwinkel.',
        href: retours.index(),
    },
    {
        icon: MapPin,
        title: 'Ophaalpunt vinden',
        text: 'Niet thuis? Haal je pakket op bij een punt in de buurt.',
        href: pickupPoints.index(),
    },
];

const senderActions = [
    {
        icon: ClipboardCheck,
        title: 'Pakket aanmelden',
        text: 'Meld een pakket aan en print het verzendlabel met QR-code.',
        href: packages.create(),
    },
    {
        icon: ShoppingBag,
        title: 'Bestellingen',
        text: 'Bekijk je zendingen en meld nieuwe bestellingen aan.',
        href: packages.index(),
    },
    {
        icon: PackageSearch,
        title: 'Pakket volgen',
        text: 'Zie waar een pakket is, van aangemeld tot afgeleverd.',
        href: volgen(),
    },
    {
        icon: Euro,
        title: 'Tarieven',
        text: 'Wat kost een pakket per gewicht en afmeting?',
        href: rates.index(),
    },
];

/**
 * De vier snelle acties, in dezelfde stijl als op de publieke homepagina.
 */
export default function QuickActions({
    role = 'ontvanger',
}: {
    role?: 'ontvanger' | 'verzender';
}) {
    const actions = role === 'verzender' ? senderActions : receiverActions;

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
