import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    ChevronDown,
    Clock,
    Leaf,
    Mail,
    MapPin,
    Menu,
    Package,
    PackageSearch,
    Phone,
    RotateCcw,
    Send,
    ShieldCheck,
    Truck,
    Warehouse,
    X,
} from 'lucide-react';
import { useState } from 'react';
import Chatbot from '@/components/chatbot';
import { contact } from '@/lib/contact';
import packages from '@/routes/packages';
import pickupPoints from '@/routes/pickup-points';
import retours from '@/routes/retours';
import { dashboard, login, register, volgen } from '@/routes';

const navItems = [
    { label: 'Pakket volgen', href: volgen().url },
    { label: 'Versturen', href: '#versturen' },
    { label: 'Tarieven', href: '#tarieven' },
    { label: 'Zakelijk', href: '#zakelijk' },
    { label: 'Klantenservice', href: '#service' },
];

const quickActions = [
    {
        icon: PackageSearch,
        title: 'Pakket volgen',
        text: 'Zie direct waar je pakket is en wanneer het bezorgd wordt.',
        href: volgen().url,
    },
    {
        icon: Send,
        title: 'Pakket versturen',
        text: 'Meld je pakket online aan en print het verzendlabel.',
        href: packages.create().url,
    },
    {
        icon: RotateCcw,
        title: 'Retour aanmelden',
        text: 'Stuur een pakket eenvoudig terug naar de afzender.',
        href: retours.index().url,
    },
    {
        icon: MapPin,
        title: 'Ophaalpunt vinden',
        text: 'Niet thuis? Haal je pakket op bij een punt in de buurt.',
        href: pickupPoints.index().url,
    },
];

const steps = [
    {
        icon: Package,
        title: 'Aangemeld',
        text: 'De verzender meldt het pakket aan en pakt het in.',
    },
    {
        icon: Warehouse,
        title: 'Distributiecentrum',
        text: 'Het pakket wordt gesorteerd in ons distributiecentrum.',
    },
    {
        icon: Building2,
        title: 'Verzamelpunt',
        text: 'Daarna gaat het naar het lokale verzamelpunt in jouw provincie.',
    },
    {
        icon: Truck,
        title: 'Bezorgd',
        text: 'Onze koerier bezorgt het bij jou, de buren of een ophaalpunt.',
    },
];

const rates = [
    {
        name: 'Brievenbuspakje',
        size: 'Tot 2 kg · max. 38 × 26 × 3 cm',
        prefill: { gewicht: 2, lengte: 38, breedte: 26, hoogte: 3 },
        price: '4,25',
    },
    {
        name: 'Klein pakket',
        size: 'Tot 5 kg · max. 60 × 40 × 30 cm',
        prefill: { gewicht: 5, lengte: 60, breedte: 40, hoogte: 30 },
        price: '6,95',
        popular: true,
    },
    {
        name: 'Middel pakket',
        size: 'Tot 10 kg · max. 100 × 50 × 50 cm',
        prefill: { gewicht: 10, lengte: 100, breedte: 50, hoogte: 50 },
        price: '9,50',
    },
    {
        name: 'Groot pakket',
        size: 'Tot 23 kg · max. 175 × 78 × 58 cm',
        prefill: { gewicht: 23, lengte: 175, breedte: 78, hoogte: 58 },
        price: '14,95',
    },
];

const faqs = [
    {
        q: 'Waar vind ik mijn trackingcode?',
        a: 'Je trackingcode staat in de verzendbevestiging die je van de webwinkel of afzender hebt ontvangen, en op het verzendlabel van het pakket.',
    },
    {
        q: 'Ik was niet thuis, wat nu?',
        a: 'Onze koerier probeert het pakket bij de buren af te geven. Lukt dat niet, dan brengen we het naar een ophaalpunt in de buurt. Je ziet dit terug in de track & trace.',
    },
    {
        q: 'Mijn pakket is beschadigd aangekomen.',
        a: 'Vervelend! Maak foto’s van de verpakking en de inhoud en neem contact op met de afzender. Zij kunnen bij ons een melding maken.',
    },
    {
        q: 'Hoe stuur ik een pakket retour?',
        a: 'Meld de retour aan bij de webwinkel. Je ontvangt dan een retourlabel waarmee je het pakket bij een ophaalpunt kunt afgeven.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;
    const [mobileOpen, setMobileOpen] = useState(false);
    const [openFaq, setOpenFaq] = useState<number | null>(0);

    const accountLinks = auth.user ? (
        <Link
            href={dashboard()}
            className="rounded-full bg-orange-500 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-600"
        >
            Mijn SpeedyPacket
        </Link>
    ) : (
        <>
            <Link
                href={login()}
                className="rounded-full px-4 py-2 text-sm font-semibold text-blue-950 transition hover:bg-blue-50"
            >
                Inloggen
            </Link>
            <Link
                href={register()}
                className="rounded-full bg-orange-500 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-600"
            >
                Account aanmaken
            </Link>
        </>
    );

    return (
        <>
            <Head title="Pakketten versturen en volgen" />

            <div className="min-h-screen bg-white text-slate-800 antialiased">
                {/* Bovenbalk */}
                <div className="hidden bg-blue-950 text-xs text-blue-100 md:block">
                    <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-2">
                        <div className="flex gap-5">
                            <a href="#" className="font-semibold text-white">
                                Particulier
                            </a>
                            <a href="#zakelijk" className="hover:text-white">
                                Zakelijk
                            </a>
                        </div>
                        <div className="flex items-center gap-2">
                            <Clock className="size-3.5" />
                            Klantenservice bereikbaar {contact.hours}
                        </div>
                    </div>
                </div>

                {/* Navigatie */}
                <header className="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
                    <div className="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-4">
                        <a href="#" className="flex items-center gap-2">
                            <img
                                src="/images/logo_speedypacket.png"
                                alt="SpeedyPacket logo"
                                className="h-10 w-auto"
                            />
                            <span className="text-xl font-extrabold tracking-tight">
                                <span className="text-[#3753a2]">Speedy</span>
                                <span className="text-[#1f2f40]">Packet</span>
                            </span>
                        </a>

                        <nav className="hidden items-center gap-1 lg:flex">
                            {navItems.map((item) => (
                                <a
                                    key={item.label}
                                    href={item.href}
                                    className="rounded-md px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-blue-950"
                                >
                                    {item.label}
                                </a>
                            ))}
                        </nav>

                        <div className="hidden items-center gap-2 lg:flex">
                            {accountLinks}
                        </div>

                        <button
                            type="button"
                            onClick={() => setMobileOpen(!mobileOpen)}
                            className="rounded-md p-2 text-blue-950 lg:hidden"
                            aria-label="Menu openen"
                        >
                            {mobileOpen ? <X /> : <Menu />}
                        </button>
                    </div>

                    {mobileOpen && (
                        <div className="border-t border-slate-200 px-6 py-4 lg:hidden">
                            <nav className="flex flex-col">
                                {navItems.map((item) => (
                                    <a
                                        key={item.label}
                                        href={item.href}
                                        onClick={() => setMobileOpen(false)}
                                        className="py-2 font-medium text-slate-700"
                                    >
                                        {item.label}
                                    </a>
                                ))}
                            </nav>
                            <div className="mt-4 flex gap-2">
                                {accountLinks}
                            </div>
                        </div>
                    )}
                </header>

                <main>
                    {/* Blauwe banner */}
                    <section
                        id="volgen"
                        className="relative overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-800"
                    >
                        <div className="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-orange-500/20 blur-3xl" />
                        <div className="pointer-events-none absolute -bottom-32 -left-16 size-96 rounded-full bg-sky-400/10 blur-3xl" />

                        <div className="relative h-40" />
                    </section>

                    {/* Snelle acties */}
                    <section className="relative z-10 mx-auto -mt-28 max-w-7xl px-6">
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {quickActions.map(
                                ({ icon: Icon, title, text, href }) => (
                                    <a
                                        key={title}
                                        href={href}
                                        className="group rounded-2xl border border-slate-200 bg-white p-6 shadow-lg shadow-slate-200/50 transition hover:-translate-y-1 hover:border-orange-300"
                                    >
                                        <span className="flex size-12 items-center justify-center rounded-xl bg-orange-50 text-orange-500 transition group-hover:bg-orange-500 group-hover:text-white">
                                            <Icon className="size-6" />
                                        </span>
                                        <h3 className="mt-4 font-bold text-blue-950">
                                            {title}
                                        </h3>
                                        <p className="mt-1 text-sm text-slate-600">
                                            {text}
                                        </p>
                                        <span className="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-orange-600">
                                            Meer info
                                            <ArrowRight className="size-4 transition group-hover:translate-x-1" />
                                        </span>
                                    </a>
                                ),
                            )}
                        </div>
                    </section>

                    {/* Hoe werkt het */}
                    <section
                        id="versturen"
                        className="mx-auto max-w-7xl px-6 py-20"
                    >
                        <div className="max-w-2xl">
                            <p className="text-sm font-semibold text-orange-600 uppercase">
                                Zo werkt het
                            </p>
                            <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-blue-950">
                                Van verzender tot voordeur
                            </h2>
                            <p className="mt-3 text-slate-600">
                                Elk pakket doorloopt dezelfde route. In de track
                                & trace zie je precies bij welke stap jouw
                                pakket is.
                            </p>
                        </div>
                        <div className="mt-12 grid gap-8 md:grid-cols-4">
                            {steps.map(({ icon: Icon, title, text }, i) => (
                                <div key={title} className="relative">
                                    {i < steps.length - 1 && (
                                        <div className="absolute top-7 left-16 hidden h-0.5 w-[calc(100%-4rem)] bg-slate-200 md:block" />
                                    )}
                                    <span className="relative flex size-14 items-center justify-center rounded-full bg-blue-950 text-white">
                                        <Icon className="size-6" />
                                        <span className="absolute -top-1 -right-1 flex size-6 items-center justify-center rounded-full bg-orange-500 text-xs font-bold">
                                            {i + 1}
                                        </span>
                                    </span>
                                    <h3 className="mt-4 font-bold text-blue-950">
                                        {title}
                                    </h3>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {text}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* Tarieven */}
                    <section id="tarieven" className="bg-slate-50 py-20">
                        <div className="mx-auto max-w-7xl px-6">
                            <div className="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                                <div>
                                    <p className="text-sm font-semibold text-orange-600 uppercase">
                                        Tarieven
                                    </p>
                                    <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-blue-950">
                                        Pakket versturen binnen Nederland
                                    </h2>
                                </div>
                                <p className="text-sm text-slate-500">
                                    Prijzen per pakket, inclusief btw en track &
                                    trace.
                                </p>
                            </div>
                            <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                {rates.map((r) => (
                                    <div
                                        key={r.name}
                                        className={
                                            'relative rounded-2xl bg-white p-6 ' +
                                            (r.popular
                                                ? 'border-2 border-orange-500 shadow-lg'
                                                : 'border border-slate-200')
                                        }
                                    >
                                        {r.popular && (
                                            <span className="absolute -top-3 left-6 rounded-full bg-orange-500 px-3 py-0.5 text-xs font-semibold text-white">
                                                Meest gekozen
                                            </span>
                                        )}
                                        <Package className="size-8 text-blue-900" />
                                        <h3 className="mt-4 font-bold text-blue-950">
                                            {r.name}
                                        </h3>
                                        <p className="mt-1 text-sm text-slate-500">
                                            {r.size}
                                        </p>
                                        <p className="mt-6 text-3xl font-extrabold text-blue-950">
                                            <span className="text-base font-medium text-slate-500">
                                                €{' '}
                                            </span>
                                            {r.price}
                                        </p>
                                        <Link
                                            href={packages.create({
                                                query: r.prefill,
                                            })}
                                            className="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-900"
                                        >
                                            Verstuur dit pakket
                                        </Link>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Zakelijk */}
                    <section
                        id="zakelijk"
                        className="mx-auto max-w-7xl px-6 py-20"
                    >
                        <div className="grid overflow-hidden rounded-3xl bg-blue-950 lg:grid-cols-2">
                            <div className="p-10 lg:p-14">
                                <p className="text-sm font-semibold text-orange-400 uppercase">
                                    Voor webwinkels
                                </p>
                                <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-white">
                                    Verstuur je bestellingen met SpeedyPacket
                                </h2>
                                <p className="mt-4 text-blue-100">
                                    Koppel je webshop via onze API, meld
                                    pakketten automatisch aan en houd je klanten
                                    op de hoogte met track & trace.
                                </p>
                                <ul className="mt-6 space-y-3 text-blue-100">
                                    {[
                                        'Eenvoudige API-koppeling met je webshop',
                                        'Overzicht van al je zendingen en retouren',
                                        'Maandelijkse facturatie',
                                    ].map((item) => (
                                        <li
                                            key={item}
                                            className="flex items-center gap-3"
                                        >
                                            <ShieldCheck className="size-5 shrink-0 text-orange-400" />
                                            {item}
                                        </li>
                                    ))}
                                </ul>
                                <Link
                                    href={auth.user ? dashboard() : register()}
                                    className="mt-8 inline-flex items-center gap-2 rounded-full bg-orange-500 px-6 py-3 font-semibold text-white transition hover:bg-orange-600"
                                >
                                    Zakelijk account aanmaken
                                    <ArrowRight className="size-4" />
                                </Link>
                            </div>
                            <div className="grid grid-cols-2 gap-4 bg-blue-900/50 p-10 lg:p-14">
                                {[
                                    {
                                        icon: Truck,
                                        value: '12',
                                        label: 'provincies bezorgd',
                                    },
                                    {
                                        icon: Clock,
                                        value: '24u',
                                        label: 'levertijd in Nederland',
                                    },
                                    {
                                        icon: Warehouse,
                                        value: '24/7',
                                        label: 'sorteren in onze centra',
                                    },
                                    {
                                        icon: Leaf,
                                        value: 'CO₂',
                                        label: 'slimme ritplanning',
                                    },
                                ].map(({ icon: Icon, value, label }) => (
                                    <div
                                        key={label}
                                        className="flex flex-col justify-between rounded-2xl bg-white/5 p-5 ring-1 ring-white/10"
                                    >
                                        <Icon className="size-6 text-orange-400" />
                                        <div className="mt-6">
                                            <p className="text-3xl font-extrabold text-white">
                                                {value}
                                            </p>
                                            <p className="text-sm text-blue-200">
                                                {label}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Klantenservice / FAQ */}
                    <section id="service" className="bg-slate-50 py-20">
                        <div className="mx-auto grid max-w-7xl gap-12 px-6 lg:grid-cols-3">
                            <div>
                                <p className="text-sm font-semibold text-orange-600 uppercase">
                                    Klantenservice
                                </p>
                                <h2 className="mt-2 text-3xl font-extrabold tracking-tight text-blue-950">
                                    Veelgestelde vragen
                                </h2>
                                <p className="mt-3 text-slate-600">
                                    Staat je vraag er niet tussen? Neem dan
                                    contact op met onze klantenservice.
                                </p>
                                <div className="mt-6 flex flex-wrap gap-3">
                                    <a
                                        href={`mailto:${contact.email}`}
                                        className="inline-flex items-center gap-2 rounded-full border border-blue-950 px-5 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white"
                                    >
                                        <Mail className="size-4" />
                                        Mail ons
                                    </a>
                                    <a
                                        href={contact.phoneHref}
                                        className="inline-flex items-center gap-2 rounded-full border border-blue-950 px-5 py-2.5 text-sm font-semibold text-blue-950 transition hover:bg-blue-950 hover:text-white"
                                    >
                                        <Phone className="size-4" />
                                        {contact.phone}
                                    </a>
                                </div>
                            </div>
                            <div className="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white lg:col-span-2">
                                {faqs.map((faq, i) => (
                                    <div key={faq.q}>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setOpenFaq(
                                                    openFaq === i ? null : i,
                                                )
                                            }
                                            className="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold text-blue-950"
                                            aria-expanded={openFaq === i}
                                        >
                                            {faq.q}
                                            <ChevronDown
                                                className={
                                                    'size-5 shrink-0 text-orange-500 transition ' +
                                                    (openFaq === i
                                                        ? 'rotate-180'
                                                        : '')
                                                }
                                            />
                                        </button>
                                        {openFaq === i && (
                                            <p className="px-6 pb-5 text-slate-600">
                                                {faq.a}
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>
                </main>

                {/* Footer */}
                <footer className="bg-blue-950 text-blue-200">
                    <div className="mx-auto grid max-w-7xl gap-10 px-6 py-14 md:grid-cols-4">
                        <div>
                            <div className="inline-flex items-center gap-2 rounded-lg bg-white px-3 py-1.5">
                                <img
                                    src="/images/logo_speedypacket.png"
                                    alt="SpeedyPacket logo"
                                    className="h-7 w-auto"
                                />
                                <span className="text-lg font-extrabold tracking-tight">
                                    <span className="text-[#3753a2]">
                                        Speedy
                                    </span>
                                    <span className="text-[#1f2f40]">
                                        Packet
                                    </span>
                                </span>
                            </div>
                            <p className="mt-4 text-sm">
                                Snel en betrouwbaar pakketten bezorgen in heel
                                Nederland.
                            </p>
                        </div>
                        {[
                            {
                                title: 'Ontvangen',
                                links: [
                                    'Pakket volgen',
                                    'Ophaalpunt vinden',
                                    'Bezorgvoorkeuren',
                                ],
                            },
                            {
                                title: 'Versturen',
                                links: [
                                    'Tarieven',
                                    'Pakket aanmelden',
                                    'Retour aanmelden',
                                ],
                            },
                            {
                                title: 'Over ons',
                                links: [
                                    'Zakelijk',
                                    'Klantenservice',
                                    'Privacy & cookies',
                                ],
                            },
                        ].map((col) => (
                            <div key={col.title}>
                                <h4 className="font-semibold text-white">
                                    {col.title}
                                </h4>
                                <ul className="mt-4 space-y-2 text-sm">
                                    {col.links.map((l) => (
                                        <li key={l}>
                                            <a
                                                href={
                                                    l === 'Pakket volgen'
                                                        ? volgen().url
                                                        : '#'
                                                }
                                                className="hover:text-white"
                                            >
                                                {l}
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                    <div className="border-t border-white/10">
                        <p className="mx-auto max-w-7xl px-6 py-6 text-xs text-blue-300">
                            © {new Date().getFullYear()} SpeedyPacket. Alle
                            rechten voorbehouden.
                        </p>
                    </div>
                </footer>

                <Chatbot />
            </div>
        </>
    );
}
