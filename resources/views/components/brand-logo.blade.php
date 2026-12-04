@props(['size' => 'md'])
{{-- Het SpeedyPacket-logo in een wit vlak, zodat het op elke achtergrond leesbaar is. --}}
<span class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-1.5">
    <img src="/images/logo_speedypacket.png" alt="SpeedyPacket logo" class="{{ $size === 'lg' ? 'h-9' : 'h-8' }} w-auto">
    <span class="font-extrabold tracking-tight {{ $size === 'lg' ? 'text-xl' : 'text-lg' }}">
        <span class="text-[#3753a2]">Speedy</span><span class="text-[#1f2f40]">Packet</span>
    </span>
</span>
