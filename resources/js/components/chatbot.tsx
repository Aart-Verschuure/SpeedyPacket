import { Link } from '@inertiajs/react';
import { MessageCircle, Send, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { contact } from '@/lib/contact';
import { dashboard, login, register, volgen } from '@/routes';
import packages from '@/routes/packages';
import { edit as appearanceEdit } from '@/routes/appearance';
import { request as requestPassword } from '@/routes/password';
import { edit as profileEdit } from '@/routes/profile';
import { edit as securityEdit } from '@/routes/security';

type Answer = {
    text: string;
    link?: { label: string; href: string };
};

type Message = {
    id: number;
    from: 'bot' | 'user';
    text: string;
    link?: Answer['link'];
};

type Topic = {
    keywords: string[];
    answer: Answer;
};

// De kennisbank van de chatbot: woorden waarop gereageerd wordt en het antwoord.
const topics: Topic[] = [
    // --- Pakketten ---
    {
        keywords: [
            'volg',
            'track',
            'trace',
            'waar is',
            'status',
            'pakket kwijt',
        ],
        answer: {
            text: 'Je kunt je pakket volgen met je trackingcode én de postcode van het bezorgadres. Log in en vul beide in op de volgpagina. Je ziet dan de status, de verwachte bezorgdatum en de statusgeschiedenis.',
            link: { label: 'Naar pakket volgen', href: volgen().url },
        },
    },
    {
        keywords: ['trackingcode', 'code vinden', 'welke code', 'nummer'],
        answer: {
            text: 'Je trackingcode staat in de verzendbevestiging van de webwinkel of afzender, en op het verzendlabel van het pakket.',
        },
    },
    {
        keywords: ['wanneer', 'bezorg', 'levertijd', 'hoe lang', 'morgen'],
        answer: {
            text: 'Pakketten die vandaag zijn aangemeld, bezorgen we meestal de volgende werkdag. De verwachte bezorgdatum zie je in de track & trace.',
            link: { label: 'Naar pakket volgen', href: volgen().url },
        },
    },
    {
        keywords: [
            'niet thuis',
            'buren',
            'buurman',
            'buurvrouw',
            'ophaalpunt',
            'afhaalpunt',
            'gemist',
        ],
        answer: {
            text: 'Ben je niet thuis? Dan proberen we het pakket bij de buren af te geven. Lukt dat niet, dan brengen we het naar een ophaalpunt in de buurt. Je ziet dit terug in de track & trace.',
        },
    },
    {
        keywords: [
            'retour',
            'terugsturen',
            'terug sturen',
            'retourneren',
            'ruilen',
        ],
        answer: {
            text: 'Wil je een pakket terugsturen? Meld de retour aan bij de webwinkel. Je krijgt dan een retourlabel waarmee je het pakket bij een ophaalpunt kunt afgeven.',
        },
    },
    {
        keywords: ['kapot', 'beschadigd', 'schade', 'stuk', 'gebroken'],
        answer: {
            text: 'Vervelend dat je pakket beschadigd is! Maak foto’s van de verpakking en de inhoud en neem contact op met de afzender. Zij kunnen bij ons een melding maken.',
        },
    },
    {
        keywords: ['prijs', 'kost', 'tarief', 'tarieven', 'goedkoop', 'euro'],
        answer: {
            text: 'Een brievenbuspakje kost vanaf € 4,25 en een klein pakket vanaf € 6,95. Bekijk alle tarieven op de homepagina.',
            link: { label: 'Bekijk tarieven', href: '/#tarieven' },
        },
    },
    {
        keywords: ['versturen', 'verzenden', 'opsturen', 'aanmelden', 'label'],
        answer: {
            text: 'Log in en kies “Pakket versturen”. Vul de ontvanger, de bezorgdatum en het gewicht en de afmetingen in; de prijs wordt direct berekend. Daarna krijg je een trackingcode.',
            link: { label: 'Pakket versturen', href: packages.create().url },
        },
    },
    {
        keywords: [
            'hoe werkt',
            'werkwijze',
            'stappen',
            'route',
            'distributiecentrum',
            'verzamelpunt',
        ],
        answer: {
            text: 'Elk pakket gaat via vier stappen: aangemeld bij de verzender, gesorteerd in ons distributiecentrum, naar het lokale verzamelpunt in jouw provincie en dan bezorgd door onze koerier.',
            link: { label: 'Bekijk hoe het werkt', href: '/#versturen' },
        },
    },
    {
        keywords: [
            'zakelijk',
            'webshop',
            'webwinkel',
            'api',
            'bedrijf',
            'koppeling',
        ],
        answer: {
            text: 'Voor webwinkels hebben we een zakelijk account met een API-koppeling. Zo meld je pakketten automatisch aan en heb je overzicht van al je zendingen en retouren.',
            link: { label: 'Meer over zakelijk', href: '/#zakelijk' },
        },
    },

    // --- Account ---
    {
        keywords: ['inloggen', 'login', 'log in', 'inlog'],
        answer: {
            text: 'Je logt in met je e-mailadres en wachtwoord. Kies rechtsboven “Inloggen”.',
            link: { label: 'Naar inloggen', href: login().url },
        },
    },
    {
        keywords: [
            'account aanmak',
            'account maak',
            'registr',
            'nieuw account',
            'aanmelden account',
        ],
        answer: {
            text: 'Om een account aan te maken kies je rechtsboven “Account aanmaken”. Een account maak je aan met je naam, e-mailadres en een wachtwoord. Daarna krijg je een mail om je e-mailadres te bevestigen.',
            link: { label: 'Account aanmaken', href: register().url },
        },
    },
    {
        keywords: [
            'vergeten',
            'wachtwoord kwijt',
            'reset',
            'kan niet inloggen',
        ],
        answer: {
            text: 'Wachtwoord vergeten? Vul je e-mailadres in, dan sturen we je een link waarmee je een nieuw wachtwoord kunt instellen.',
            link: {
                label: 'Wachtwoord herstellen',
                href: requestPassword().url,
            },
        },
    },
    {
        keywords: [
            'wachtwoord wijzig',
            'wachtwoord verander',
            'wachtwoord aanpas',
            'nieuw wachtwoord',
        ],
        answer: {
            text: 'Je wachtwoord wijzig je als je bent ingelogd via Instellingen → Beveiliging. Vul je huidige en je nieuwe wachtwoord in.',
            link: { label: 'Naar beveiliging', href: securityEdit().url },
        },
    },
    {
        keywords: ['naam', 'e-mailadres', 'emailadres', 'profiel', 'gegevens'],
        answer: {
            text: 'Je naam en e-mailadres pas je aan als je bent ingelogd via Instellingen → Profiel.',
            link: { label: 'Naar profiel', href: profileEdit().url },
        },
    },
    {
        keywords: ['verwijder', 'opzeggen', 'account weg', 'uitschrijven'],
        answer: {
            text: 'Je kunt je account verwijderen via Instellingen → Profiel, onderaan de pagina. Let op: dit kan niet ongedaan worden gemaakt.',
            link: { label: 'Naar profiel', href: profileEdit().url },
        },
    },
    {
        keywords: [
            'tweestap',
            'twee-staps',
            'twee staps',
            '2fa',
            'authenticator',
            'beveilig',
        ],
        answer: {
            text: 'Met tweestapsverificatie beveilig je je account extra: naast je wachtwoord vul je een code in uit een authenticator-app. Je zet het aan via Instellingen → Beveiliging.',
            link: { label: 'Naar beveiliging', href: securityEdit().url },
        },
    },
    {
        keywords: [
            'passkey',
            'vingerafdruk',
            'face id',
            'windows hello',
            'zonder wachtwoord',
        ],
        answer: {
            text: 'Met een passkey log je in zonder wachtwoord, bijvoorbeeld met je vingerafdruk of Windows Hello. Je voegt een passkey toe via Instellingen → Beveiliging.',
            link: { label: 'Naar beveiliging', href: securityEdit().url },
        },
    },
    {
        keywords: ['donker', 'dark', 'licht', 'thema', 'weergave', 'modus'],
        answer: {
            text: 'Je kunt kiezen tussen een lichte en donkere weergave, of de instelling van je computer volgen. Dat doe je via Instellingen → Weergave.',
            link: { label: 'Naar weergave', href: appearanceEdit().url },
        },
    },
    {
        keywords: [
            'dashboard',
            'mijn speedypacket',
            'overzicht',
            'instellingen',
        ],
        answer: {
            text: 'Na het inloggen kom je op je dashboard (Mijn SpeedyPacket). Via het menu links ga je naar pakket volgen, en via je naam linksonder naar je instellingen.',
            link: { label: 'Naar dashboard', href: dashboard().url },
        },
    },

    // --- Overig ---
    {
        keywords: ['veelgestelde', 'faq'],
        answer: {
            text: 'Op de homepagina staat een lijst met veelgestelde vragen over trackingcodes, niet thuis zijn, beschadigde pakketten en retouren.',
            link: { label: 'Naar veelgestelde vragen', href: '/#service' },
        },
    },
    {
        keywords: [
            'wat kun je',
            'wat kan je',
            'wat kan ik',
            'help',
            'mogelijkheden',
            'onderwerpen',
        ],
        answer: {
            text: 'Ik kan je helpen met: pakket volgen, bezorging en niet thuis, retouren, beschadigde pakketten, tarieven, pakket versturen, zakelijk verzenden, inloggen en account aanmaken, wachtwoord vergeten of wijzigen, je profiel aanpassen, tweestapsverificatie, passkeys, de weergave (licht/donker) en contact met de klantenservice.',
        },
    },
    {
        keywords: [
            'contact',
            'bellen',
            'telefoon',
            'mail',
            'klantenservice',
            'medewerker',
            'mens',
            'openingstijden',
        ],
        answer: {
            text: `Onze klantenservice is bereikbaar ${contact.hours}. Je kunt ons mailen via ${contact.email} of bellen naar ${contact.phone}.`,
            link: { label: 'Naar klantenservice', href: '/#service' },
        },
    },
];

const greetings = [
    'hoi',
    'hallo',
    'hey',
    'hi',
    'goedemorgen',
    'goedemiddag',
    'goedenavond',
];
const thanks = ['bedankt', 'dankje', 'dank je', 'thanks', 'top'];

const suggestions = [
    'Waar is mijn pakket?',
    'Wat kost een pakket?',
    'Hoe stuur ik iets retour?',
    'Wachtwoord vergeten',
    'Wat kun je allemaal?',
];

function normalize(text: string): string {
    return text
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');
}

// Past als alle woorden in de vraag staan, volgorde maakt niet uit.
// "wachtwoord wijzig" past dus ook bij "hoe wijzig ik mijn wachtwoord?".
function matches(question: string, keyword: string): boolean {
    return normalize(keyword)
        .split(' ')
        .every((word) => question.includes(word));
}

// Zoekt het onderwerp dat het beste bij de vraag past. Langere
// (specifiekere) zoekwoorden tellen zwaarder mee dan korte.
function findAnswer(question: string): Answer {
    const q = normalize(question);

    let best: Topic | null = null;
    let bestScore = 0;

    for (const topic of topics) {
        const score = topic.keywords
            .filter((k) => matches(q, k))
            .reduce((total, k) => total + k.length, 0);

        if (score > bestScore) {
            best = topic;
            bestScore = score;
        }
    }

    if (best) {
        return best.answer;
    }

    if (thanks.some((t) => q.includes(t))) {
        return {
            text: 'Graag gedaan! Kan ik je nog ergens anders mee helpen?',
        };
    }

    if (greetings.some((g) => q.split(/\W+/).includes(g))) {
        return { text: 'Hallo! Waar kan ik je mee helpen?' };
    }

    return {
        text: `Sorry, dat begrijp ik niet helemaal. Je kunt me bijvoorbeeld vragen stellen over pakket volgen, bezorging, retouren of tarieven. Of neem contact op met onze klantenservice via ${contact.email}.`,
    };
}

export default function Chatbot() {
    const [open, setOpen] = useState(false);
    const [input, setInput] = useState('');
    const [messages, setMessages] = useState<Message[]>([
        {
            id: 0,
            from: 'bot',
            text: 'Hoi! Ik ben de SpeedyPacket-assistent. Stel je vraag of kies hieronder een onderwerp.',
        },
    ]);
    const bottomRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
    }, [messages, open]);

    function ask(question: string) {
        const text = question.trim();

        if (text === '') {
            return;
        }

        const answer = findAnswer(text);

        setMessages((current) => [
            ...current,
            { id: current.length, from: 'user', text },
            {
                id: current.length + 1,
                from: 'bot',
                text: answer.text,
                link: answer.link,
            },
        ]);
        setInput('');
    }

    function handleSubmit(e: FormEvent) {
        e.preventDefault();
        ask(input);
    }

    return (
        <div className="fixed right-4 bottom-4 z-50 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6">
            {open && (
                <div className="flex h-[32rem] max-h-[calc(100svh-7rem)] w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl sm:w-96">
                    {/* Kop */}
                    <div className="flex items-center justify-between bg-gradient-to-r from-blue-950 to-[#3753a2] px-4 py-3 text-white">
                        <div className="flex items-center gap-3">
                            <span className="flex size-9 items-center justify-center rounded-full bg-white">
                                <img
                                    src="/images/logo_speedypacket.png"
                                    alt=""
                                    className="h-5 w-auto"
                                />
                            </span>
                            <div>
                                <p className="text-sm font-semibold">
                                    SpeedyPacket assistent
                                </p>
                                <p className="text-xs text-blue-200">
                                    Stel je vraag
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={() => setOpen(false)}
                            className="rounded-md p-1 transition hover:bg-white/10"
                            aria-label="Chat sluiten"
                        >
                            <X className="size-5" />
                        </button>
                    </div>

                    {/* Berichten */}
                    <div className="flex-1 space-y-3 overflow-y-auto bg-slate-50 p-4">
                        {messages.map((m) => (
                            <div
                                key={m.id}
                                className={
                                    'flex ' +
                                    (m.from === 'user'
                                        ? 'justify-end'
                                        : 'justify-start')
                                }
                            >
                                <div
                                    className={
                                        'max-w-[85%] rounded-2xl px-4 py-2 text-sm ' +
                                        (m.from === 'user'
                                            ? 'rounded-br-sm bg-[#3753a2] text-white'
                                            : 'rounded-bl-sm border border-slate-200 bg-white text-slate-700')
                                    }
                                >
                                    <p>{m.text}</p>
                                    {m.link &&
                                        (m.link.href.includes('#') ? (
                                            <a
                                                href={m.link.href}
                                                className="mt-2 inline-block font-semibold text-[#3753a2] underline"
                                            >
                                                {m.link.label}
                                            </a>
                                        ) : (
                                            <Link
                                                href={m.link.href}
                                                className="mt-2 inline-block font-semibold text-[#3753a2] underline"
                                            >
                                                {m.link.label}
                                            </Link>
                                        ))}
                                </div>
                            </div>
                        ))}

                        {messages.length === 1 && (
                            <div className="flex flex-wrap gap-2 pt-1">
                                {suggestions.map((s) => (
                                    <button
                                        key={s}
                                        type="button"
                                        onClick={() => ask(s)}
                                        className="rounded-full border border-[#3753a2]/30 bg-white px-3 py-1.5 text-xs font-medium text-[#3753a2] transition hover:bg-[#3753a2] hover:text-white"
                                    >
                                        {s}
                                    </button>
                                ))}
                            </div>
                        )}
                        <div ref={bottomRef} />
                    </div>

                    {/* Invoer */}
                    <form
                        onSubmit={handleSubmit}
                        className="flex items-center gap-2 border-t border-slate-200 bg-white p-3"
                    >
                        <label htmlFor="chat-input" className="sr-only">
                            Je vraag
                        </label>
                        <input
                            id="chat-input"
                            value={input}
                            onChange={(e) => setInput(e.target.value)}
                            placeholder="Typ je vraag…"
                            autoComplete="off"
                            className="flex-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#3753a2] focus:outline-none"
                        />
                        <button
                            type="submit"
                            className="flex size-9 items-center justify-center rounded-full bg-[#3753a2] text-white transition hover:bg-[#2c4485] disabled:opacity-50"
                            disabled={input.trim() === ''}
                            aria-label="Versturen"
                        >
                            <Send className="size-4" />
                        </button>
                    </form>
                </div>
            )}

            <button
                type="button"
                onClick={() => setOpen(!open)}
                className="flex size-14 items-center justify-center rounded-full bg-[#3753a2] text-white shadow-lg transition hover:scale-105 hover:bg-[#2c4485]"
                aria-label={open ? 'Chat sluiten' : 'Chat openen'}
            >
                {open ? (
                    <X className="size-6" />
                ) : (
                    <MessageCircle className="size-6" />
                )}
            </button>
        </div>
    );
}
