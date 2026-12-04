<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Retourbon {{ $returnCode }}</title>
    <style>
        @page { margin: 1.2cm 1.4cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        .brand { font-size: 17pt; font-weight: bold; color: #3753a2; }
        .brand span { color: #f97316; }
        .title { font-size: 17pt; font-weight: bold; text-align: right; }
        .subtitle { font-size: 12pt; text-align: right; color: #334155; }
        .info td { padding: 1px 0; }
        .info .key { font-weight: bold; width: 3.3cm; padding-right: 6px; }
        .box { border: 1px solid #0f172a; margin-top: 14px; }
        .box-head { background: #0f172a; color: #fff; font-weight: bold; padding: 3px 6px; }
        .box-body { padding: 5px 8px; }
        .box-body ol { margin: 0; padding-left: 16px; }
        .box-body li { margin-bottom: 2px; }
        .items th { background: #0f172a; color: #fff; padding: 3px 6px; font-weight: bold; }
        .items td { padding: 5px 6px; border-bottom: 1px solid #cbd5e1; }
        .fill { border-bottom: 1px dotted #64748b; height: 14px; }
        .cut { border-top: 1px dashed #64748b; margin-top: 18px; padding-top: 3px; text-align: center; color: #64748b; font-size: 8pt; }
        .label td { padding: 2px 0; }
        .vertical { font-size: 15pt; font-weight: bold; letter-spacing: 2px; }
        .to { border: 2px solid #0f172a; padding: 8px 10px; font-size: 12pt; line-height: 1.35; }
        .to strong { font-size: 14pt; }
        .stamp { border: 1px solid #0f172a; padding: 3px 8px; text-align: center; font-weight: bold; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 13pt; font-weight: bold; letter-spacing: 1px; }
        .muted { color: #475569; }
    </style>
</head>
<body>
    @php
        $order = $package->order;
        $sender = $package->sender;
        $paid = $package->retour?->is_paid;
        $validUntil = $package->delivered_at?->copy()->addDays($days);
    @endphp

    {{-- Kop: merk links, retourcode en pakketnummer rechts --}}
    <table>
        <tr>
            <td style="width: 45%; padding-top: 14px;">
                <div class="brand">Speedy<span>Packet</span></div>
            </td>
            <td style="width: 55%;">
                <div class="title">RETOURBON</div>
                <div class="subtitle">{{ $returnCode }}</div>
                <div class="subtitle" style="font-size: 10pt;">Pakket {{ $package->package_number }}</div>
            </td>
        </tr>
    </table>

    {{-- Gegevens van de klant en van de bestelling --}}
    <table class="info" style="margin-top: 14px;">
        <tr>
            <td style="width: 50%;">
                <table>
                    <tr><td class="key">Naam</td><td>{{ $order->receiver_name }}</td></tr>
                    <tr><td class="key">Adres</td><td>{{ $order->delivery_street }} {{ $order->delivery_house_number }}</td></tr>
                    <tr><td class="key">Postcode, plaats</td><td>{{ $order->delivery_postal_code }} {{ $order->delivery_city }}</td></tr>
                    <tr><td class="key">Land</td><td>Nederland</td></tr>
                    @if ($order->receiver_phone)
                        <tr><td class="key">Telefoon</td><td>{{ $order->receiver_phone }}</td></tr>
                    @endif
                </table>
            </td>
            <td style="width: 50%;">
                <table>
                    <tr><td class="key">Trackingcode</td><td>{{ $package->tracking_code }}</td></tr>
                    <tr><td class="key">Bestelnummer</td><td>{{ $order->id }}</td></tr>
                    <tr><td class="key">Webwinkel</td><td>{{ $sender->name }}</td></tr>
                    <tr><td class="key">Bezorgd op</td><td>{{ $package->delivered_at?->translatedFormat('l j F Y') ?? '–' }}</td></tr>
                    <tr><td class="key">Aangemeld op</td><td>{{ $package->retour?->requested_at->translatedFormat('j F Y') ?? '–' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="box">
        <div class="box-head">Retourinstructies</div>
        <div class="box-body">
            <ol>
                <li>Meld de retour aan via "Retour" in je account, binnen {{ $days }} dagen na bezorging.</li>
                <li>Betaal de retourkosten{{ $package->retour ? ' (€ '.number_format((float) $package->retour->cost, 2, ',', '.').')' : '' }}.</li>
                <li>Vul hieronder de reden van retour in (een nummer uit de lijst rechts).</li>
                <li>Stop deze retourbon in de doos en plak het retourlabel onderaan duidelijk op de buitenkant.</li>
                <li>Breng het pakket naar {{ $center ? "{$center->name}, {$center->street} {$center->house_number}, {$center->postal_code} {$center->city}" : 'het distributiecentrum' }}. Wij sturen het terug naar de webwinkel.</li>
            </ol>
            <p class="muted" style="margin: 4px 0 0;">Vragen? Kijk bij "Retour" in je account of mail service@speedypacket.nl.</p>
        </div>
    </div>

    {{-- Wat er teruggaat, met de reden (met de hand in te vullen) --}}
    <table style="margin-top: 14px;">
        <tr>
            <td style="width: 64%; padding-right: 10px;">
                <table class="items">
                    <tr>
                        <th>Omschrijving</th>
                        <th style="width: 2.2cm;">Aantal</th>
                        <th style="width: 2.6cm;">Reden (nr.)</th>
                    </tr>
                    <tr>
                        <td>{{ $order->description ?: 'Pakket '.$package->package_number }}</td>
                        <td>1</td>
                        <td><div class="fill"></div></td>
                    </tr>
                </table>
            </td>
            <td style="width: 36%;">
                <div class="box" style="margin-top: 0;">
                    <div class="box-head">Reden van retour</div>
                    <div class="box-body">
                        1. Product is beschadigd<br>
                        2. Product is defect<br>
                        3. Product is incompleet<br>
                        4. Voldoet niet aan de verwachting<br>
                        5. Verkeerde maat of kleur<br>
                        6. Verkeerd product ontvangen<br>
                        7. Te laat bezorgd<br>
                        8. Andere reden:
                        <div class="fill"></div>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <div class="cut">✂ - - - - - - - - - - - - - - knip hier en plak het retourlabel op de doos - - - - - - - - - - - - - - ✂</div>

    {{-- Retourlabel --}}
    <table class="label" style="margin-top: 6px;">
        <tr>
            <td style="width: 48%;">
                <div class="vertical">RETOURLABEL</div>
                <div class="code" style="margin-top: 4px;">{{ $returnCode }}</div>
                {{-- Datum van de retouraanmelding; nog niet aangemeld (bon uit het pakket), dan zelf invullen. --}}
                <p style="margin: 6px 0 0;">
                    <strong>Retour aangemeld op:</strong>
                    {{ $package->retour?->requested_at->translatedFormat('j F Y') ?? '____________________' }}
                </p>
                <p style="margin: 10px 0 0;">
                    <strong>Afzender:</strong><br>
                    {{ $order->receiver_name }}<br>
                    {{ $order->delivery_street }} {{ $order->delivery_house_number }}<br>
                    {{ $order->delivery_postal_code }} {{ $order->delivery_city }}
                </p>
                <p class="muted" style="margin: 10px 0 0;">
                    @if ($validUntil)
                        Geldig tot {{ $validUntil->translatedFormat('j F Y') }} ·
                    @endif
                    bestelling {{ $order->id }} · 1 collo
                </p>
            </td>
            <td style="width: 52%;">
                <table>
                    <tr>
                        <td style="font-weight: bold;">SPEEDYPACKET RETOUR</td>
                        <td style="text-align: right;"><span class="stamp">{{ $paid ? 'Betaald' : 'Nog niet betaald' }}</span></td>
                    </tr>
                </table>
                <div class="to" style="margin-top: 6px;">
                    <strong>{{ $sender->name }}</strong><br>
                    @if ($sender->street)
                        {{ $sender->street }} {{ $sender->house_number }}<br>
                        <strong>{{ $sender->postalcode }} {{ strtoupper((string) $sender->city) }}</strong>
                    @endif
                    @if ($center)
                        <br><span class="muted" style="font-size: 9pt;">via {{ $center->name }}</span>
                    @endif
                </div>
                <table style="margin-top: 8px;">
                    <tr>
                        <td><img src="{{ $qr }}" width="105" height="105" alt="QR-code"></td>
                        <td style="vertical-align: middle; text-align: right;" class="muted">
                            Scan bij inlevering<br>in het distributiecentrum
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
