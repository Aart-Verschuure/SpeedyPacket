/**
 * Het SpeedyPacket-logo met de naam in de logokleuren. Staat in een wit
 * vlak, zodat het op elke achtergrond (ook donker) goed leesbaar is.
 */
export default function BrandLogo({ size = 'md' }: { size?: 'md' | 'lg' }) {
    return (
        <span className="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-1.5">
            <img
                src="/images/logo_speedypacket.png"
                alt="SpeedyPacket logo"
                className={size === 'lg' ? 'h-9 w-auto' : 'h-8 w-auto'}
            />
            <span
                className={
                    'font-extrabold tracking-tight ' +
                    (size === 'lg' ? 'text-xl' : 'text-lg')
                }
            >
                <span className="text-[#3753a2]">Speedy</span>
                <span className="text-[#1f2f40]">Packet</span>
            </span>
        </span>
    );
}
