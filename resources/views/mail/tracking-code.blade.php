<x-mail::message>
# Bedankt voor je bestelling!

Hallo {{ $order->receiver_name }},

Je pakket van **{{ $package->sender->name }}** wordt bezorgd door SpeedyPacket.
Met deze track & trace-code volg je waar je pakket is:

<x-mail::panel>
**{{ $package->tracking_code }}**
</x-mail::panel>

Gewenste bezorgdatum: **{{ $order->desired_delivery_date->format('d-m-Y') }}**

Om je pakket te bekijken log je in en vul je naast de code ook de postcode en het huisnummer van het bezorgadres in.

<x-mail::button :url="$url">
Pakket volgen
</x-mail::button>

Met vriendelijke groet,<br>
SpeedyPacket
</x-mail::message>
