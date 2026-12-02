import { Link } from '@inertiajs/react';
import { CircleHelp, Mail, PackageSearch, Phone } from 'lucide-react';
import type { ComponentType } from 'react';
import { contact } from '@/lib/contact';
import { volgen } from '@/routes';

type QuickLink = {
    icon: ComponentType<{ className?: string }>;
    title: string;
    text: string;
    href: string;
    // Mail en telefoon openen een andere app, dus een gewone <a>.
    external?: boolean;
};

const links: QuickLink[] = [
    {
        icon: Mail,
        title: 'Mail ons',
        text: contact.email,
        href: `mailto:${contact.email}`,
        external: true,
    },
    {
        icon: Phone,
        title: 'Bel ons',
        text: contact.phone,
        href: contact.phoneHref,
        external: true,
    },
    {
        icon: PackageSearch,
        title: 'Pakket volgen',
        text: 'Met je trackingcode en postcode',
        href: volgen().url,
    },
    {
        icon: CircleHelp,
        title: 'Veelgestelde vragen',
        text: 'Bezorging, retour, tarieven',
        href: '/#service',
        external: true,
    },
];

/**
 * Snelle links naar de klantenservice, onderaan de pagina's van klanten.
 */
export default function ContactStrip() {
    return (
        <section className="mt-8 rounded-2xl border bg-card p-5 sm:p-6">
            <div className="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                <h2 className="text-lg font-bold">Hulp nodig?</h2>
                <p className="text-sm text-muted-foreground">
                    Klantenservice bereikbaar {contact.hours}
                </p>
            </div>

            <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {links.map(({ icon: Icon, title, text, href, external }) => {
                    const className =
                        'flex h-full items-center gap-3 rounded-xl border p-4 transition hover:border-[#3753a2]/40 hover:bg-muted/50';
                    const content = (
                        <>
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#3753a2]/10 text-[#3753a2]">
                                <Icon className="size-5" />
                            </span>
                            <span className="min-w-0">
                                <span className="block font-semibold">
                                    {title}
                                </span>
                                <span className="block truncate text-sm text-muted-foreground">
                                    {text}
                                </span>
                            </span>
                        </>
                    );

                    return (
                        <li key={title}>
                            {external ? (
                                <a href={href} className={className}>
                                    {content}
                                </a>
                            ) : (
                                <Link href={href} className={className}>
                                    {content}
                                </Link>
                            )}
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
