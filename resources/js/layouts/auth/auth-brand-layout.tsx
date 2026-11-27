import { Link } from '@inertiajs/react';
import { Clock, MapPin, PackageSearch } from 'lucide-react';
import BrandLogo from '@/components/brand-logo';
import ThemeToggle from '@/components/theme-toggle';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

const highlights = [
    {
        icon: PackageSearch,
        text: 'Volg al je pakketten op één plek',
    },
    {
        icon: Clock,
        text: 'Vandaag besteld, morgen in huis',
    },
    {
        icon: MapPin,
        text: 'Bezorging in heel Nederland',
    },
];

export default function AuthBrandLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-svh lg:grid-cols-2">
            {/* Linkerkant: merk */}
            <div className="relative hidden overflow-hidden bg-gradient-to-br from-blue-950 via-blue-900 to-[#3753a2] p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div className="pointer-events-none absolute -top-32 -right-32 size-96 rounded-full bg-sky-400/20 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-32 -left-24 size-96 rounded-full bg-[#3753a2]/40 blur-3xl" />

                <Link href={home()} className="relative w-fit">
                    <BrandLogo size="lg" />
                </Link>

                <div className="relative max-w-md">
                    <h2 className="text-4xl font-extrabold tracking-tight">
                        Snel en betrouwbaar pakketten versturen
                    </h2>
                    <p className="mt-4 text-lg text-blue-100">
                        Log in om je zendingen te beheren en je pakketten te
                        volgen van verzender tot voordeur.
                    </p>
                    <ul className="mt-8 space-y-4">
                        {highlights.map(({ icon: Icon, text }) => (
                            <li key={text} className="flex items-center gap-3">
                                <span className="flex size-10 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">
                                    <Icon className="size-5" />
                                </span>
                                <span className="text-blue-50">{text}</span>
                            </li>
                        ))}
                    </ul>
                </div>

                <p className="relative text-sm text-blue-200">
                    © {new Date().getFullYear()} SpeedyPacket
                </p>
            </div>

            {/* Rechterkant: formulier */}
            <div className="relative flex flex-col items-center justify-center bg-background p-6 md:p-10">
                <div className="absolute top-4 right-4">
                    <ThemeToggle />
                </div>

                <div className="w-full max-w-sm">
                    <div className="flex flex-col gap-8">
                        <div className="flex flex-col gap-6">
                            <Link href={home()} className="w-fit lg:hidden">
                                <BrandLogo />
                            </Link>

                            <div className="space-y-2">
                                <h1 className="text-2xl font-bold tracking-tight">
                                    {title}
                                </h1>
                                <p className="text-sm text-muted-foreground">
                                    {description}
                                </p>
                            </div>
                        </div>
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}
