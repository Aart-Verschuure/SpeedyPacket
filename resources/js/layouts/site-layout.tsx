import { Link, usePage } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ChevronDown, ChevronRight, Clock, Menu, X } from 'lucide-react';
import { useState } from 'react';
import BrandLogo from '@/components/brand-logo';
import ContactStrip from '@/components/contact-strip';
import ThemeToggle from '@/components/theme-toggle';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { contact } from '@/lib/contact';
import { dashboard, home, volgen } from '@/routes';
import admin from '@/routes/admin';
import courier from '@/routes/courier';
import dc from '@/routes/dc';
import orders from '@/routes/orders';
import packages from '@/routes/packages';
import pickupPoints from '@/routes/pickup-points';
import rates from '@/routes/rates';
import retours from '@/routes/retours';
import type { Auth, BreadcrumbItem } from '@/types';

type NavLink = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

/**
 * Elke rol heeft een eigen menu met alleen de pagina's die hij nodig heeft.
 */
function navItemsFor(role: Auth['role']): NavLink[] {
    switch (role) {
        case 'verzender':
            return [
                { title: 'Dashboard', href: dashboard() },
                { title: 'Mijn zendingen', href: packages.index() },
                { title: 'Aanmelden', href: packages.create() },
                { title: 'Tarieven', href: rates.index() },
                { title: 'Volgen', href: volgen() },
            ];
        case 'coordinator':
            return [
                { title: 'Distributiecentrum', href: dc.index() },
                { title: 'Medewerkers', href: dc.staff.index() },
                { title: 'Scannen', href: dc.scan() },
                { title: 'Taken', href: dc.tasks.index() },
                { title: 'Volgen', href: volgen() },
            ];
        case 'magazijnmedewerker':
            return [
                { title: 'Distributiecentrum', href: dc.index() },
                { title: 'Scannen', href: dc.scan() },
                { title: 'Taken', href: dc.tasks.index() },
                { title: 'Volgen', href: volgen() },
            ];
        case 'koerier':
            return [
                { title: 'Mijn rit', href: courier.index() },
                { title: 'Scannen', href: courier.scan() },
                { title: 'Verkeersinformatie', href: courier.traffic() },
            ];
        case 'beheerder':
            return [
                { title: 'Gebruikers', href: admin.users.index() },
                { title: 'Distributiecentrum', href: dc.index() },
                { title: 'Medewerkers', href: dc.staff.index() },
                { title: 'Taken', href: dc.tasks.index() },
                { title: 'Koerier', href: courier.index() },
                { title: 'Zendingen', href: packages.index() },
                { title: 'Volgen', href: volgen() },
            ];
        default:
            return [
                { title: 'Dashboard', href: dashboard() },
                { title: 'Bestellen', href: orders.create() },
                { title: 'Mijn bestellingen', href: orders.index() },
                { title: 'Volgen', href: volgen() },
                { title: 'Retour', href: retours.index() },
                { title: 'Ophaalpunten', href: pickupPoints.index() },
            ];
    }
}

/**
 * Layout voor ingelogde klanten, zelfde stijl als de homepagina.
 *
 * - breadcrumbs: kruimelpad in de banner
 * - title / description: optionele grote kop in de banner
 * - bare: zet de inhoud niet in een wit vlak (voor het dashboard)
 */
export default function SiteLayout({
    breadcrumbs = [],
    title,
    description,
    bare = false,
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    title?: string;
    description?: string;
    bare?: boolean;
    children: React.ReactNode;
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const [mobileOpen, setMobileOpen] = useState(false);
    const navItems = navItemsFor(auth.role);

    // Overzicht niet actief tonen op de "nieuw"-pagina's, en
    // "Distributiecentrum" niet op scannen/taken.
    const isActive = (item: NavLink) => {
        if (item.title === 'Mijn zendingen' || item.title === 'Zendingen') {
            return (
                isCurrentOrParentUrl(item.href) &&
                !isCurrentUrl(packages.create())
            );
        }

        if (item.title === 'Mijn bestellingen') {
            return (
                isCurrentOrParentUrl(item.href) &&
                !isCurrentUrl(orders.create())
            );
        }

        if (item.title === 'Distributiecentrum' || item.title === 'Mijn rit') {
            return (
                isCurrentUrl(item.href) ||
                (isCurrentOrParentUrl(item.href) &&
                    !navItems.some(
                        (other) =>
                            other !== item && isCurrentOrParentUrl(other.href),
                    ))
            );
        }

        return isCurrentOrParentUrl(item.href);
    };

    return (
        <div className="flex min-h-screen flex-col bg-background">
            {/* Bovenbalk */}
            <div className="hidden bg-blue-950 text-xs text-blue-100 md:block">
                <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-2">
                    <Link href={home()} className="hover:text-white">
                        ← Naar de homepagina
                    </Link>
                    <div className="flex items-center gap-2">
                        <Clock className="size-3.5" />
                        Klantenservice bereikbaar {contact.hours}
                    </div>
                </div>
            </div>

            {/* Menubalk */}
            <header className="sticky top-0 z-40 border-b bg-background/95 backdrop-blur">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-3">
                    {/* Het logo gaat naar de publieke homepagina */}
                    <Link
                        href={home()}
                        className="shrink-0"
                        aria-label="Naar de homepagina"
                    >
                        <BrandLogo />
                    </Link>

                    <nav className="hidden items-center gap-1 lg:flex">
                        {navItems.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                className={
                                    'rounded-md px-3 py-2 text-sm font-medium transition ' +
                                    (isActive(item)
                                        ? 'bg-[#3753a2]/10 text-[#3753a2]'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground')
                                }
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2">
                        <ThemeToggle />

                        <DropdownMenu>
                            <DropdownMenuTrigger className="flex items-center gap-2 rounded-full border py-1 pr-3 pl-1 text-sm font-medium transition hover:bg-muted">
                                <span className="flex size-7 items-center justify-center rounded-full bg-[#3753a2] text-xs font-bold text-white">
                                    {auth.user.name.charAt(0).toUpperCase()}
                                </span>
                                <span className="hidden max-w-40 flex-col text-left leading-tight sm:flex">
                                    <span className="truncate">
                                        {auth.user.name}
                                    </span>
                                    {auth.roleLabel && (
                                        <span className="truncate text-xs font-normal text-muted-foreground">
                                            {auth.roleLabel}
                                        </span>
                                    )}
                                </span>
                                <ChevronDown className="size-4 text-muted-foreground" />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent className="w-56" align="end">
                                <UserMenuContent user={auth.user} />
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <button
                            type="button"
                            onClick={() => setMobileOpen(!mobileOpen)}
                            className="rounded-md p-2 lg:hidden"
                            aria-label="Menu openen"
                        >
                            {mobileOpen ? <X /> : <Menu />}
                        </button>
                    </div>
                </div>

                {mobileOpen && (
                    <nav className="flex flex-col border-t px-6 py-3 lg:hidden">
                        {navItems.map((item) => (
                            <Link
                                key={item.title}
                                href={item.href}
                                onClick={() => setMobileOpen(false)}
                                className={
                                    'rounded-md px-3 py-2 font-medium ' +
                                    (isActive(item)
                                        ? 'text-[#3753a2]'
                                        : 'text-muted-foreground')
                                }
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>
                )}
            </header>

            {/* Blauwe banner, zoals op de homepagina */}
            <div className="relative overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-blue-800">
                <div className="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-orange-500/20 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-32 -left-16 size-96 rounded-full bg-sky-400/10 blur-3xl" />

                <div className="relative mx-auto max-w-7xl px-6 pt-6 pb-36">
                    {breadcrumbs.length > 0 && (
                        <nav
                            aria-label="Kruimelpad"
                            className="flex flex-wrap items-center gap-1 text-sm text-blue-200"
                        >
                            {breadcrumbs.map((crumb, i) => (
                                <span
                                    key={i}
                                    className="flex items-center gap-1"
                                >
                                    {i > 0 && (
                                        <ChevronRight className="size-4" />
                                    )}
                                    {i === breadcrumbs.length - 1 ? (
                                        <span className="font-semibold text-white">
                                            {crumb.title}
                                        </span>
                                    ) : (
                                        <Link
                                            href={crumb.href}
                                            className="hover:text-white"
                                        >
                                            {crumb.title}
                                        </Link>
                                    )}
                                </span>
                            ))}
                        </nav>
                    )}
                    {title && (
                        <div className="mt-4">
                            <h1 className="text-3xl font-extrabold tracking-tight text-white md:text-4xl">
                                {title}
                            </h1>
                            {description && (
                                <p className="mt-2 text-blue-100">
                                    {description}
                                </p>
                            )}
                        </div>
                    )}
                </div>
            </div>

            {/* Inhoud, schuift over de banner heen */}
            <main className="relative z-10 mx-auto -mt-28 w-full max-w-7xl flex-1 px-4 pb-16 sm:px-6">
                {bare ? (
                    children
                ) : (
                    <div className="rounded-2xl border bg-card p-2 text-card-foreground shadow-lg shadow-slate-900/5 sm:p-4">
                        {children}
                    </div>
                )}

                {/* Klanten krijgen onderaan snelle links naar de klantenservice */}
                {(auth.role === 'ontvanger' || auth.role === 'verzender') && (
                    <ContactStrip />
                )}
            </main>

            <footer className="bg-blue-950 text-blue-200">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-6 py-6 text-sm">
                    <Link href={home()} aria-label="Naar de homepagina">
                        <BrandLogo />
                    </Link>
                    <p className="text-xs text-blue-300">
                        © {new Date().getFullYear()} SpeedyPacket. Alle rechten
                        voorbehouden.
                    </p>
                </div>
            </footer>
        </div>
    );
}
