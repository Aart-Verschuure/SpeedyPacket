<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verzendlabel {{ $package->tracking_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 24px; background: #f1f5f9; color: #0f172a; }
        .toolbar { max-width: 15cm; margin: 0 auto 16px; display: flex; gap: 8px; justify-content: space-between; }
        .toolbar button, .toolbar a { font: inherit; padding: 10px 16px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff; color: inherit; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #3753a2; border-color: #3753a2; color: #fff; font-weight: bold; }
        /* Een standaard verzendlabel is 10 × 15 cm. */
        .label { width: 10cm; min-height: 15cm; margin: 0 auto; background: #fff; border: 2px solid #0f172a; padding: 0.5cm; display: flex; flex-direction: column; gap: 0.35cm; }
        .brand { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #0f172a; padding-bottom: 0.25cm; }
        .brand strong { font-size: 18pt; letter-spacing: -0.5px; }
        .brand span { font-size: 9pt; text-align: right; }
        .section h2 { font-size: 8pt; text-transform: uppercase; margin: 0 0 2px; color: #475569; }
        .section p { margin: 0; font-size: 11pt; line-height: 1.35; }
        .to p { font-size: 13pt; font-weight: bold; }
        .province { font-size: 20pt; font-weight: bold; text-align: center; border: 2px solid #0f172a; padding: 0.15cm; text-transform: uppercase; }
        .qr { display: flex; gap: 0.4cm; align-items: center; }
        .qr svg { width: 4.2cm; height: 4.2cm; flex-shrink: 0; }
        .code { font-family: "Courier New", monospace; font-size: 13pt; font-weight: bold; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 12px; font-size: 9pt; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .label { border: none; margin: 0; }
            @page { size: 10cm 15cm; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('packages.show', $package) }}">← Terug</a>
        <button type="button" onclick="window.print()">Label printen</button>
    </div>

    <div class="label">
        <div class="brand">
            <strong>SpeedyPacket</strong>
            <span>{{ $package->created_at?->format('d-m-Y') }}<br>{{ $package->package_number }}</span>
        </div>

        <div class="section to">
            <h2>Aan</h2>
            <p>{{ $package->order->receiver_name }}</p>
            <p>{{ $package->order->delivery_street }} {{ $package->order->delivery_house_number }}</p>
            <p>{{ $package->order->delivery_postal_code }} {{ $package->order->delivery_city }}</p>
        </div>

        <div class="province">{{ $package->province->name }}</div>

        <div class="qr">
            {!! $qr !!}
            <div>
                <div class="section">
                    <h2>Trackingcode</h2>
                    <p class="code">{{ $package->tracking_code }}</p>
                </div>
            </div>
        </div>

        <div class="meta">
            <div><strong>Gewicht:</strong> {{ $package->weight_kg }} kg</div>
            <div><strong>Formaat:</strong> {{ $package->length_cm }}×{{ $package->width_cm }}×{{ $package->height_cm }} cm</div>
            <div><strong>Bezorgdatum:</strong> {{ $package->order->desired_delivery_date->format('d-m-Y') }}</div>
            <div><strong>Tijdvak:</strong> {{ ['morning' => 'ochtend', 'afternoon' => 'middag', 'evening' => 'avond'][$package->order->time_slot] ?? $package->order->time_slot }}</div>
        </div>

        <div class="section">
            <h2>Van</h2>
            <p>{{ $package->sender->name }}</p>
            @if ($package->sender->addressLine())
                <p>{{ $package->sender->addressLine() }}</p>
            @endif
        </div>
    </div>
</body>
</html>
