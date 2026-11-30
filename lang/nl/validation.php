<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validatiemeldingen
    |--------------------------------------------------------------------------
    |
    | Foutmeldingen die getoond worden als een formulierveld niet klopt.
    | :attribute wordt vervangen door de naam van het veld (zie 'attributes'
    | onderaan dit bestand).
    |
    */

    'accepted' => ':Attribute moet geaccepteerd worden.',
    'accepted_if' => ':Attribute moet geaccepteerd worden als :other :value is.',
    'active_url' => ':Attribute is geen geldige URL.',
    'after' => ':Attribute moet een datum na :date zijn.',
    'after_or_equal' => ':Attribute moet een datum op of na :date zijn.',
    'alpha' => ':Attribute mag alleen letters bevatten.',
    'alpha_dash' => ':Attribute mag alleen letters, cijfers, streepjes en underscores bevatten.',
    'alpha_num' => ':Attribute mag alleen letters en cijfers bevatten.',
    'any_of' => ':Attribute is ongeldig.',
    'array' => ':Attribute moet een lijst zijn.',
    'array_keys' => ':Attribute mag alleen de volgende sleutels bevatten: :values.',
    'ascii' => ':Attribute mag alleen gewone letters, cijfers en tekens bevatten.',
    'base64' => ':Attribute moet een geldige Base64-tekst zijn.',
    'before' => ':Attribute moet een datum vóór :date zijn.',
    'before_or_equal' => ':Attribute moet een datum op of vóór :date zijn.',
    'between' => [
        'array' => ':Attribute moet tussen :min en :max items bevatten.',
        'file' => ':Attribute moet tussen :min en :max kilobytes groot zijn.',
        'numeric' => ':Attribute moet tussen :min en :max liggen.',
        'string' => ':Attribute moet tussen :min en :max tekens lang zijn.',
    ],
    'boolean' => ':Attribute moet ja of nee zijn.',
    'can' => ':Attribute bevat een waarde die niet is toegestaan.',
    'confirmed' => 'De bevestiging van :attribute komt niet overeen.',
    'contains' => 'Er ontbreekt een verplichte waarde in :attribute.',
    'current_password' => 'Het huidige wachtwoord is onjuist.',
    'date' => ':Attribute is geen geldige datum.',
    'date_equals' => ':Attribute moet gelijk zijn aan :date.',
    'date_format' => ':Attribute moet in het formaat :format zijn.',
    'decimal' => ':Attribute moet :decimal decimalen hebben.',
    'declined' => ':Attribute moet geweigerd worden.',
    'declined_if' => ':Attribute moet geweigerd worden als :other :value is.',
    'different' => ':Attribute en :other moeten verschillend zijn.',
    'digits' => ':Attribute moet uit :digits cijfers bestaan.',
    'digits_between' => ':Attribute moet tussen :min en :max cijfers bevatten.',
    'dimensions' => ':Attribute heeft ongeldige afmetingen.',
    'distinct' => ':Attribute komt dubbel voor.',
    'doesnt_contain' => ':Attribute mag niets van het volgende bevatten: :values.',
    'doesnt_end_with' => ':Attribute mag niet eindigen op: :values.',
    'doesnt_start_with' => ':Attribute mag niet beginnen met: :values.',
    'email' => ':Attribute is geen geldig e-mailadres.',
    'encoding' => ':Attribute moet gecodeerd zijn in :encoding.',
    'ends_with' => ':Attribute moet eindigen op: :values.',
    'enum' => 'De gekozen :attribute is ongeldig.',
    'exists' => 'De gekozen :attribute bestaat niet.',
    'extensions' => ':Attribute moet een van de volgende extensies hebben: :values.',
    'file' => ':Attribute moet een bestand zijn.',
    'filled' => ':Attribute mag niet leeg zijn.',
    'gt' => [
        'array' => ':Attribute moet meer dan :value items bevatten.',
        'file' => ':Attribute moet groter zijn dan :value kilobytes.',
        'numeric' => ':Attribute moet groter zijn dan :value.',
        'string' => ':Attribute moet meer dan :value tekens bevatten.',
    ],
    'gte' => [
        'array' => ':Attribute moet :value of meer items bevatten.',
        'file' => ':Attribute moet :value kilobytes of groter zijn.',
        'numeric' => ':Attribute moet :value of groter zijn.',
        'string' => ':Attribute moet :value of meer tekens bevatten.',
    ],
    'hex_color' => ':Attribute moet een geldige hexadecimale kleur zijn.',
    'image' => ':Attribute moet een afbeelding zijn.',
    'in' => 'De gekozen :attribute is ongeldig.',
    'in_array' => ':Attribute moet voorkomen in :other.',
    'in_array_keys' => ':Attribute moet minstens een van de volgende sleutels bevatten: :values.',
    'integer' => ':Attribute moet een heel getal zijn.',
    'ip' => ':Attribute moet een geldig IP-adres zijn.',
    'ipv4' => ':Attribute moet een geldig IPv4-adres zijn.',
    'ipv6' => ':Attribute moet een geldig IPv6-adres zijn.',
    'json' => ':Attribute moet geldige JSON zijn.',
    'list' => ':Attribute moet een lijst zijn.',
    'lowercase' => ':Attribute mag alleen kleine letters bevatten.',
    'lt' => [
        'array' => ':Attribute moet minder dan :value items bevatten.',
        'file' => ':Attribute moet kleiner zijn dan :value kilobytes.',
        'numeric' => ':Attribute moet kleiner zijn dan :value.',
        'string' => ':Attribute moet minder dan :value tekens bevatten.',
    ],
    'lte' => [
        'array' => ':Attribute mag niet meer dan :value items bevatten.',
        'file' => ':Attribute mag niet groter zijn dan :value kilobytes.',
        'numeric' => ':Attribute mag niet groter zijn dan :value.',
        'string' => ':Attribute mag niet meer dan :value tekens bevatten.',
    ],
    'mac_address' => ':Attribute moet een geldig MAC-adres zijn.',
    'max' => [
        'array' => ':Attribute mag niet meer dan :max items bevatten.',
        'file' => ':Attribute mag niet groter zijn dan :max kilobytes.',
        'numeric' => ':Attribute mag niet groter zijn dan :max.',
        'string' => ':Attribute mag niet meer dan :max tekens bevatten.',
    ],
    'max_digits' => ':Attribute mag niet meer dan :max cijfers bevatten.',
    'mimes' => ':Attribute moet een bestand zijn van het type: :values.',
    'mimetypes' => ':Attribute moet een bestand zijn van het type: :values.',
    'min' => [
        'array' => ':Attribute moet minstens :min items bevatten.',
        'file' => ':Attribute moet minstens :min kilobytes groot zijn.',
        'numeric' => ':Attribute moet minstens :min zijn.',
        'string' => ':Attribute moet minstens :min tekens bevatten.',
    ],
    'min_digits' => ':Attribute moet minstens :min cijfers bevatten.',
    'missing' => ':Attribute mag niet aanwezig zijn.',
    'missing_if' => ':Attribute mag niet aanwezig zijn als :other :value is.',
    'missing_unless' => ':Attribute mag niet aanwezig zijn, tenzij :other :value is.',
    'missing_with' => ':Attribute mag niet aanwezig zijn als :values is ingevuld.',
    'missing_with_all' => ':Attribute mag niet aanwezig zijn als :values zijn ingevuld.',
    'multiple_of' => ':Attribute moet een veelvoud van :value zijn.',
    'not_in' => 'De gekozen :attribute is ongeldig.',
    'not_regex' => 'Het formaat van :attribute is ongeldig.',
    'numeric' => ':Attribute moet een getal zijn.',
    'password' => [
        'letters' => ':Attribute moet minstens één letter bevatten.',
        'mixed' => ':Attribute moet minstens één hoofdletter en één kleine letter bevatten.',
        'numbers' => ':Attribute moet minstens één cijfer bevatten.',
        'symbols' => ':Attribute moet minstens één speciaal teken bevatten (zoals ! @ # $).',
        'uncompromised' => 'Dit :attribute is gevonden in een datalek en is niet veilig. Kies een ander :attribute.',
    ],
    'present' => ':Attribute moet aanwezig zijn.',
    'present_if' => ':Attribute moet aanwezig zijn als :other :value is.',
    'present_unless' => ':Attribute moet aanwezig zijn, tenzij :other :value is.',
    'present_with' => ':Attribute moet aanwezig zijn als :values is ingevuld.',
    'present_with_all' => ':Attribute moet aanwezig zijn als :values zijn ingevuld.',
    'prohibited' => ':Attribute is niet toegestaan.',
    'prohibited_if' => ':Attribute is niet toegestaan als :other :value is.',
    'prohibited_if_accepted' => ':Attribute is niet toegestaan als :other is geaccepteerd.',
    'prohibited_if_declined' => ':Attribute is niet toegestaan als :other is geweigerd.',
    'prohibited_unless' => ':Attribute is niet toegestaan, tenzij :other een van deze waarden is: :values.',
    'prohibits' => 'Als :attribute is ingevuld, mag :other niet ingevuld zijn.',
    'regex' => 'Het formaat van :attribute is ongeldig.',
    'required' => ':Attribute is verplicht.',
    'required_array_keys' => ':Attribute moet waarden bevatten voor: :values.',
    'required_if' => ':Attribute is verplicht als :other :value is.',
    'required_if_accepted' => ':Attribute is verplicht als :other is geaccepteerd.',
    'required_if_declined' => ':Attribute is verplicht als :other is geweigerd.',
    'required_unless' => ':Attribute is verplicht, tenzij :other een van deze waarden is: :values.',
    'required_with' => ':Attribute is verplicht als :values is ingevuld.',
    'required_with_all' => ':Attribute is verplicht als :values zijn ingevuld.',
    'required_without' => ':Attribute is verplicht als :values niet is ingevuld.',
    'required_without_all' => ':Attribute is verplicht als geen van :values is ingevuld.',
    'same' => ':Attribute en :other moeten hetzelfde zijn.',
    'size' => [
        'array' => ':Attribute moet :size items bevatten.',
        'file' => ':Attribute moet :size kilobytes groot zijn.',
        'numeric' => ':Attribute moet :size zijn.',
        'string' => ':Attribute moet :size tekens lang zijn.',
    ],
    'starts_with' => ':Attribute moet beginnen met: :values.',
    'string' => ':Attribute moet tekst zijn.',
    'timezone' => ':Attribute moet een geldige tijdzone zijn.',
    'unique' => ':Attribute is al in gebruik.',
    'uploaded' => 'Het uploaden van :attribute is mislukt.',
    'uppercase' => ':Attribute mag alleen hoofdletters bevatten.',
    'url' => ':Attribute moet een geldige URL zijn.',
    'ulid' => ':Attribute moet een geldige ULID zijn.',
    'uuid' => ':Attribute moet een geldige UUID zijn.',

    /*
    |--------------------------------------------------------------------------
    | Eigen meldingen per veld
    |--------------------------------------------------------------------------
    |
    | Hier kun je voor één specifiek veld en één regel een eigen melding
    | geven, in de vorm 'veld' => ['regel' => 'melding'].
    |
    */

    'custom' => [
        'email' => [
            'email' => 'Vul een geldig e-mailadres in.',
            'unique' => 'Er bestaat al een account met dit e-mailadres.',
        ],
        'password' => [
            'confirmed' => 'De wachtwoorden komen niet overeen.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Veldnamen
    |--------------------------------------------------------------------------
    |
    | De Nederlandse naam van elk veld, zodat er "Het e-mailadres is
    | verplicht" staat in plaats van "email is verplicht".
    |
    */

    'attributes' => [
        'name' => 'naam',
        'username' => 'gebruikersnaam',
        'phone_number' => 'telefoonnummer',
        'postalcode' => 'postcode',
        'house_number' => 'huisnummer',
        'street' => 'straat',
        'city' => 'plaats',
        'email' => 'e-mailadres',
        'password' => 'wachtwoord',
        'password_confirmation' => 'wachtwoordbevestiging',
        'current_password' => 'huidige wachtwoord',
        'code' => 'code',
        'recovery_code' => 'herstelcode',
        'token' => 'token',
        'remember' => 'onthoud mij',
    ],

];
