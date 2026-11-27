import type { StatusLog } from '@/lib/packages';

export default function StatusTimeline({ logs }: { logs: StatusLog[] }) {
    if (logs.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Er zijn nog geen statusupdates.
            </p>
        );
    }

    return (
        <ol className="space-y-4 border-l pl-6">
            {logs.map((log, i) => (
                <li key={log.id} className="relative">
                    <span
                        className={
                            'absolute top-1.5 -left-[1.95rem] size-3 rounded-full ring-4 ring-background ' +
                            (i === 0
                                ? 'bg-[#3753a2]'
                                : 'bg-muted-foreground/40')
                        }
                    />
                    <p className={i === 0 ? 'font-semibold' : 'font-medium'}>
                        {log.phase}
                    </p>
                    <p className="text-sm text-muted-foreground">{log.date}</p>
                </li>
            ))}
        </ol>
    );
}
