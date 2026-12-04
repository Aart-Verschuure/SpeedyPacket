/*
 * De chatbot op de homepagina. Werkt helemaal in de browser: hij zoekt
 * woorden uit de vraag op in een kleine kennisbank en geeft het antwoord.
 * De links (URL's) en contactgegevens komen uit de Blade-view (data-chatbot).
 */
let urls = {};
let contact = {};

// De kennisbank van de chatbot: woorden waarop gereageerd wordt en het antwoord.
function topics() {
    return [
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
                link: { label: 'Naar pakket volgen', href: urls.volgen },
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
                link: { label: 'Naar pakket volgen', href: urls.volgen },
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
            keywords: [
                'prijs',
                'kost',
                'tarief',
                'tarieven',
                'goedkoop',
                'euro',
            ],
            answer: {
                text: 'Een brievenbuspakje kost vanaf € 4,25 en een klein pakket vanaf € 6,95. Bekijk alle tarieven op de homepagina.',
                link: { label: 'Bekijk tarieven', href: '/#tarieven' },
            },
        },
        {
            keywords: [
                'versturen',
                'verzenden',
                'opsturen',
                'aanmelden',
                'label',
            ],
            answer: {
                text: 'Log in en kies “Pakket versturen”. Vul de ontvanger, de bezorgdatum en het gewicht en de afmetingen in; de prijs wordt direct berekend. Daarna krijg je een trackingcode.',
                link: { label: 'Pakket versturen', href: urls.packagesCreate },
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
                link: { label: 'Naar inloggen', href: urls.login },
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
                link: { label: 'Account aanmaken', href: urls.register },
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
                    href: urls.passwordRequest,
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
                link: { label: 'Naar beveiliging', href: urls.security },
            },
        },
        {
            keywords: [
                'naam',
                'e-mailadres',
                'emailadres',
                'profiel',
                'gegevens',
            ],
            answer: {
                text: 'Je naam en e-mailadres pas je aan als je bent ingelogd via Instellingen → Profiel.',
                link: { label: 'Naar profiel', href: urls.profile },
            },
        },
        {
            keywords: ['verwijder', 'opzeggen', 'account weg', 'uitschrijven'],
            answer: {
                text: 'Je kunt je account verwijderen via Instellingen → Profiel, onderaan de pagina. Let op: dit kan niet ongedaan worden gemaakt.',
                link: { label: 'Naar profiel', href: urls.profile },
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
                link: { label: 'Naar beveiliging', href: urls.security },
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
                link: { label: 'Naar beveiliging', href: urls.security },
            },
        },
        {
            keywords: ['donker', 'dark', 'licht', 'thema', 'weergave', 'modus'],
            answer: {
                text: 'Je kunt kiezen tussen een lichte en donkere weergave, of de instelling van je computer volgen. Dat doe je via Instellingen → Weergave.',
                link: { label: 'Naar weergave', href: urls.appearance },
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
                link: { label: 'Naar dashboard', href: urls.dashboard },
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
}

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

function normalize(text) {
    return text
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');
}

// Past als alle woorden in de vraag staan, volgorde maakt niet uit.
// "wachtwoord wijzig" past dus ook bij "hoe wijzig ik mijn wachtwoord?".
function matches(question, keyword) {
    return normalize(keyword)
        .split(' ')
        .every((word) => question.includes(word));
}

// Zoekt het onderwerp dat het beste bij de vraag past. Langere
// (specifiekere) zoekwoorden tellen zwaarder mee dan korte.
function findAnswer(question) {
    const q = normalize(question);

    let best = null;
    let bestScore = 0;

    for (const topic of topics()) {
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

const suggestionList = suggestions;

/** Zet een bericht (van de bot of van de gebruiker) in het chatvenster. */
function addMessage(list, from, text, link) {
    const row = document.createElement('div');
    row.className =
        'flex ' + (from === 'user' ? 'justify-end' : 'justify-start');

    const bubble = document.createElement('div');
    bubble.className =
        'max-w-[85%] rounded-2xl px-4 py-2 text-sm ' +
        (from === 'user'
            ? 'rounded-br-sm bg-[#3753a2] text-white'
            : 'rounded-bl-sm border border-slate-200 bg-white text-slate-700');

    const p = document.createElement('p');
    p.textContent = text;
    bubble.append(p);

    if (link) {
        const a = document.createElement('a');
        a.href = link.href;
        a.textContent = link.label;
        a.className =
            'mt-2 inline-block font-semibold text-[#3753a2] underline';
        bubble.append(a);
    }

    row.append(bubble);
    list.append(row);
    list.scrollTop = list.scrollHeight;
}

export function initChatbot() {
    const root = document.querySelector('[data-chatbot]');
    ({ urls, contact } = JSON.parse(root.dataset.chatbot));

    const panel = root.querySelector('[data-chat-panel]');
    const list = root.querySelector('[data-chat-messages]');
    const form = root.querySelector('[data-chat-form]');
    const input = form.querySelector('input');
    const suggestionsBox = root.querySelector('[data-chat-suggestions]');

    const ask = (question) => {
        const text = question.trim();

        if (text === '') {
            return;
        }

        const answer = findAnswer(text);
        suggestionsBox.remove();
        addMessage(list, 'user', text);
        addMessage(list, 'bot', answer.text, answer.link);
        input.value = '';
    };

    addMessage(
        list,
        'bot',
        'Hoi! Ik ben de SpeedyPacket-assistent. Stel je vraag of kies hieronder een onderwerp.',
    );
    suggestionList.forEach((s) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = s;
        button.className =
            'rounded-full border border-[#3753a2]/30 bg-white px-3 py-1.5 text-xs font-medium text-[#3753a2] transition hover:bg-[#3753a2] hover:text-white';
        button.addEventListener('click', () => ask(s));
        suggestionsBox.append(button);
    });
    list.append(suggestionsBox);

    root.querySelectorAll('[data-chat-toggle]').forEach((button) =>
        button.addEventListener('click', () => {
            panel.classList.toggle('hidden');
            panel.classList.toggle('flex');
            root.querySelector('[data-chat-open-icon]').classList.toggle(
                'hidden',
            );
            root.querySelector('[data-chat-close-icon]').classList.toggle(
                'hidden',
            );

            if (!panel.classList.contains('hidden')) {
                input.focus();
            }
        }),
    );

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        ask(input.value);
    });
}
