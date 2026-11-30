/**
 * Een gegeven met een klein label erboven, voor detailpagina's.
 */
export default function Detail({
    label,
    value,
}: {
    label: string;
    value: React.ReactNode;
}) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground uppercase">{label}</dt>
            <dd className="font-medium break-words">{value ?? '–'}</dd>
        </div>
    );
}
