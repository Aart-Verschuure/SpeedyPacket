export default function PackageStatusBadge({
    status,
    color,
}: {
    status: string;
    color: string;
}) {
    return (
        <span
            className="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-white"
            style={{ backgroundColor: color }}
        >
            {status}
        </span>
    );
}
