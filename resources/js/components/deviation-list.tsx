import { TriangleAlert } from 'lucide-react';
import type { Deviation } from '@/lib/packages';

/**
 * Lijst met vastgelegde afwijkingen. Medewerkers zien ook wie het meldde
 * en de toelichting; klanten alleen wat er aan de hand is.
 */
export default function DeviationList({
    deviations,
}: {
    deviations: Deviation[];
}) {
    if (deviations.length === 0) {
        return null;
    }

    return (
        <ul className="grid gap-2">
            {deviations.map((d) => (
                <li
                    key={d.id}
                    className="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm dark:border-amber-500/40 dark:bg-amber-500/10"
                >
                    <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />
                    <div>
                        <p className="font-medium">{d.type}</p>
                        {d.notes && <p>{d.notes}</p>}
                        <p className="text-xs text-muted-foreground">
                            {d.date}
                            {d.by ? ` · ${d.by}` : ''}
                        </p>
                    </div>
                </li>
            ))}
        </ul>
    );
}
