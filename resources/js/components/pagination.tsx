import { Link } from '@inertiajs/react';
import type { PaginationLink } from '@/lib/packages';

/**
 * Paginanummers onder een lijst. Laravel levert de links en labels aan.
 */
export default function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav className="flex flex-wrap gap-1" aria-label="Paginering">
            {links.map((link, i) =>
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
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ) : (
                    <span
                        key={i}
                        className="rounded-md border px-3 py-1.5 text-sm text-muted-foreground"
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ),
            )}
        </nav>
    );
}
