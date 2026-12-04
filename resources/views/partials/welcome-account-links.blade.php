@auth
    <a href="{{ route('dashboard') }}" class="rounded-full bg-orange-500 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-600">Mijn SpeedyPacket</a>
@else
    <a href="{{ route('login') }}" class="rounded-full px-4 py-2 text-sm font-semibold text-blue-950 transition hover:bg-blue-50">Inloggen</a>
    <a href="{{ route('register') }}" class="rounded-full bg-orange-500 px-5 py-2 text-sm font-semibold text-white transition hover:bg-orange-600">Account aanmaken</a>
@endauth
