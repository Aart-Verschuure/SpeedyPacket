{{-- De chatbot rechtsonder op de homepagina. Het gesprek zelf staat in chatbot.js. --}}
@php
    $chatbot = [
        'urls' => [
            'volgen' => route('volgen'),
            'packagesCreate' => route('packages.create'),
            'login' => route('login'),
            'register' => route('register'),
            'passwordRequest' => route('password.request'),
            'security' => route('security.edit'),
            'profile' => route('profile.edit'),
            'appearance' => route('appearance.edit'),
            'dashboard' => route('dashboard'),
        ],
        'contact' => config('contact'),
    ];
@endphp
<div class="fixed right-4 bottom-4 z-50 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6" data-chatbot="{{ json_encode($chatbot) }}">
    <div class="hidden h-[32rem] max-h-[calc(100svh-7rem)] w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl sm:w-96" data-chat-panel>
        {{-- Kop --}}
        <div class="flex items-center justify-between bg-gradient-to-r from-blue-950 to-[#3753a2] px-4 py-3 text-white">
            <div class="flex items-center gap-3">
                <span class="flex size-9 items-center justify-center rounded-full bg-white"><img src="/images/logo_speedypacket.png" alt="" class="h-5 w-auto"></span>
                <div>
                    <p class="text-sm font-semibold">SpeedyPacket assistent</p>
                    <p class="text-xs text-blue-200">Stel je vraag</p>
                </div>
            </div>
            <button type="button" data-chat-toggle class="rounded-md p-1 transition hover:bg-white/10" aria-label="Chat sluiten"><x-icon name="x" class="size-5" /></button>
        </div>

        {{-- Berichten --}}
        <div class="flex-1 space-y-3 overflow-y-auto bg-slate-50 p-4" data-chat-messages>
            <div class="flex flex-wrap gap-2 pt-1" data-chat-suggestions></div>
        </div>

        {{-- Invoer --}}
        <form class="flex items-center gap-2 border-t border-slate-200 bg-white p-3" data-chat-form>
            <label for="chat-input" class="sr-only">Je vraag</label>
            <input id="chat-input" placeholder="Typ je vraag…" autocomplete="off" class="flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#3753a2] focus:outline-none">
            <button type="submit" class="flex size-9 items-center justify-center rounded-full bg-[#3753a2] text-white transition hover:bg-[#2c4485]" aria-label="Versturen"><x-icon name="send" class="size-4" /></button>
        </form>
    </div>

    <button type="button" data-chat-toggle class="flex size-14 items-center justify-center rounded-full bg-[#3753a2] text-white shadow-lg transition hover:scale-105 hover:bg-[#2c4485]" aria-label="Chat openen of sluiten">
        <x-icon name="message-circle" class="size-6" data-chat-open-icon />
        <x-icon name="x" class="hidden size-6" data-chat-close-icon />
    </button>
</div>
