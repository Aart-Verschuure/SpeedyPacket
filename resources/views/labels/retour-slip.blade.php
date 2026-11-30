<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Retourbon {{ $package->tracking_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: #0f172a; }
        h1 { font-size: 20pt; margin: 0 0 4px; color: #3753a2; }
        .muted { color: #475569; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        td { vertical-align: top; padding: 6px 0; }
        .box { border: 1px solid #94a3b8; border-radius: 6px; padding: 10px 12px; margin-top: 14px; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 15pt; font-weight: bold; }
        ol { padding-left: 18px; margin: 6px 0 0; }
        li { margin-bottom: 4px; }
        .cut { border-top: 1px dashed #94a3b8; margin-top: 28px; padding-top: 6px; text-align: center; }
    </style>
</head>
<body>
    <h1>SpeedyPacket – Retourbon</h1>
    <p class="muted">Pakketnummer {{ $package->package_number }} · trackingcode {{ $package->tracking_code }}</p>

    <table>
        <tr>
            <td style="width: 60%;">
                <strong>Retourcode</strong><br>
                <span class="code">{{ $returnCode }}</span>
                <br><br>
                <strong>Terug naar (verzender)</strong><br>
                {{ $package->sender->name }}<br>
                @if ($package->sender->street)
                    {{ $package->sender->street }} {{ $package->sender->house_number }}<br>
                    {{ $package->sender->postalcode }} {{ $package->sender->city }}
                @endif
                <br><br>
                <strong>Afzender retour (ontvanger)</strong><br>
                {{ $package->order->receiver_name }}<br>
                {{ $package->order->delivery_street }} {{ $package->order->delivery_house_number }}<br>
                {{ $package->order->delivery_postal_code }} {{ $package->order->delivery_city }}
            </td>
            <td style="width: 40%; text-align: right;">
                <img src="{{ $qr }}" width="160" height="160" alt="QR-code">
            </td>
        </tr>
    </table>

    <div class="box">
        <strong>Zo stuur je je pakket terug</strong>
        <ol>
            <li>Meld de retour aan via "Retour" in je account, binnen {{ $days }} dagen na bezorging.</li>
            <li>Betaal de retourkosten{{ $package->retour ? ' (€ '.number_format((float) $package->retour->cost, 2, ',', '.').')' : '' }}.</li>
            <li>Stop deze retourbon in het pakket en plak het onderste deel op de doos.</li>
            <li>Breng het pakket naar het distributiecentrum{{ $center ? ": {$center->name}, {$center->street} {$center->house_number}, {$center->postal_code} {$center->city}" : '' }}.</li>
        </ol>
        <p class="muted">Het distributiecentrum stuurt het pakket daarna terug naar de verzender.</p>
    </div>

    <div class="cut">✂ - - - - - - - - - - - - knip hier en plak op de doos - - - - - - - - - - - - ✂</div>

    <table>
        <tr>
            <td>
                <strong>RETOUR</strong> – {{ $package->sender->name }}<br>
                <span class="code">{{ $returnCode }}</span>
            </td>
            <td style="text-align: right;">
                <img src="{{ $qr }}" width="110" height="110" alt="QR-code">
            </td>
        </tr>
    </table>
</body>
</html>
