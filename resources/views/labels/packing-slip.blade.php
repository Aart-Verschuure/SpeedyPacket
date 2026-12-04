<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Pakbon {{ $package->package_number }}</title>
    <style>
        @page { margin: 1.2cm 1.4cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        .brand { font-size: 17pt; font-weight: bold; color: #3753a2; }
        .brand span { color: #f97316; }
        .title { font-size: 17pt; font-weight: bold; text-align: right; }
        .subtitle { font-size: 12pt; text-align: right; color: #334155; }
        .address { border: 1px solid #0f172a; padding: 8px 10px; line-height: 1.4; }
        .address h2 { font-size: 8pt; text-transform: uppercase; color: #475569; margin: 0 0 3px; }
        .info td { padding: 1px 0; }
        .info .key { font-weight: bold; width: 4cm; padding-right: 6px; }
        .items { margin-top: 16px; }
        .items th { background: #0f172a; color: #fff; padding: 4px 6px; font-weight: bold; }
        .items td { padding: 6px; border-bottom: 1px solid #cbd5e1; }
        .box { border: 1px solid #0f172a; margin-top: 16px; }
        .box-head { background: #0f172a; color: #fff; font-weight: bold; padding: 3px 6px; }
        .box-body { padding: 5px 8px; }
        .box-body ul { margin: 0; padding-left: 16px; }
        .box-body li { margin-bottom: 2px; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 12pt; font-weight: bold; letter-spacing: 1px; }
        .muted { color: #475569; }
        .check td { padding: 4px 0; }
        .tick { display: inline-block; width: 10px; height: 10px; border: 1px solid #0f172a; margin-right: 6px; }
    </style>
</head>
<body>
    @php
        $order = $package->order;
        $sender = $package->sender;
        $dimensions = $package->length_cm ? "{$package->length_cm} × {$package->width_cm} × {$package->height_cm} cm" : '–';
    @endphp

    {{-- Kop --}}
    <table>
        <tr>
            <td style="width: 45%; padding-top: 14px;">
                <div class="brand">Speedy<span>Packet</span></div>
            </td>
            <td style="width: 55%;">
                <div class="title">PAKBON</div>
                <div class="subtitle">Pakket {{ $package->package_number }}</div>
            </td>
        </tr>
    </table>

    {{-- Van wie, naar wie --}}
    <table style="margin-top: 16px;">
        <tr>
            <td style="width: 49%;">
                <div class="address">
                    <h2>Afzender (webwinkel)</h2>
                    <strong>{{ $sender->name }}</strong><br>
                    @if ($sender->street)
                        {{ $sender->street }} {{ $sender->house_number }}<br>
                        {{ $sender->postalcode }} {{ $sender->city }}<br>
                    @endif
                    {{ $sender->email }}
                </div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%;">
                <div class="address">
                    <h2>Bezorgadres</h2>
                    <strong>{{ $order->receiver_name }}</strong><br>
                    {{ $order->delivery_street }} {{ $order->delivery_house_number }}<br>
                    {{ $order->delivery_postal_code }} {{ $order->delivery_city }}<br>
                    Nederland
                </div>
            </td>
        </tr>
    </table>

    {{-- Bestelgegevens, met de trackingcode als QR-code --}}
    <table style="margin-top: 14px;">
        <tr>
            <td style="width: 72%;">
                <table class="info">
                    <tr><td class="key">Bestelnummer</td><td>{{ $order->id }}</td></tr>
                    <tr><td class="key">Besteldatum</td><td>{{ $order->order_date->translatedFormat('l j F Y') }}</td></tr>
                    <tr><td class="key">Trackingcode</td><td><span class="code">{{ $package->tracking_code }}</span></td></tr>
                    <tr><td class="key">Verwachte bezorging</td><td>{{ $package->expected_delivery_date?->translatedFormat('l j F Y') ?? '–' }}, {{ $timeSlot }}</td></tr>
                    <tr><td class="key">Betaald</td><td>{{ $order->is_paid ? 'Ja' : 'Nee' }}</td></tr>
                </table>
            </td>
            <td style="width: 28%; text-align: right;">
                <img src="{{ $qr }}" width="110" height="110" alt="QR-code met de trackingcode">
                <div class="muted" style="font-size: 7.5pt;">Scan om je pakket te volgen</div>
            </td>
        </tr>
    </table>

    {{-- Inhoud van het pakket --}}
    <table class="items">
        <tr>
            <th>Omschrijving</th>
            <th style="width: 1.6cm;">Aantal</th>
            <th style="width: 2.4cm;">Gewicht</th>
            <th style="width: 4.2cm;">Afmetingen (l × b × h)</th>
        </tr>
        <tr>
            <td>{{ $order->description ?: 'Pakket '.$package->package_number }}</td>
            <td>1</td>
            <td>{{ $package->weight_kg ? number_format((float) $package->weight_kg, 2, ',', '.').' kg' : '–' }}</td>
            <td>{{ $dimensions }}</td>
        </tr>
    </table>

    {{-- Controle bij het inpakken (voor de webwinkel) --}}
    <table class="check" style="margin-top: 14px;">
        <tr>
            <td><span class="tick"></span>Ingepakt door: ______________________</td>
            <td><span class="tick"></span>Gecontroleerd: ______________________</td>
        </tr>
    </table>

    <div class="box">
        <div class="box-head">Informatie voor de ontvanger</div>
        <div class="box-body">
            <ul>
                <li>Controleer bij ontvangst of de inhoud compleet en onbeschadigd is. Is er iets mis? Neem dan contact op met de webwinkel.</li>
                <li>Volg je pakket met de trackingcode op speedypacket.nl, samen met je postcode en huisnummer.</li>
                <li>Retourneren kan binnen {{ $days }} dagen na bezorging via "Retour" in je account. Daar download je ook de retourbon.</li>
            </ul>
            <p class="muted" style="margin: 4px 0 0;">Vragen? Mail service@speedypacket.nl.</p>
        </div>
    </div>
</body>
</html>
