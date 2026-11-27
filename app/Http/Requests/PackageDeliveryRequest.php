<?php

namespace App\Http\Requests;

use App\Models\order;
use App\Models\postcode_range;
use App\Support\Postcode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validatie van de ontvanger en de bezorging. Wordt gebruikt bij het
 * versturen en bij het wijzigen van een zending.
 */
class PackageDeliveryRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'receiver_name' => ['required', 'string', 'max:255'],
            'delivery_street' => ['required', 'string', 'max:255'],
            'delivery_house_number' => ['required', 'string', 'max:10'],
            'delivery_postal_code' => ['required', 'string', 'regex:'.Postcode::REGEX],
            'delivery_city' => ['required', 'string', 'max:255'],
            'desired_delivery_date' => ['required', 'date', 'after:today', 'before:+3 months'],
            'time_slot' => ['required', Rule::in(order::TIME_SLOTS)],
        ];
    }

    /**
     * Controleert of we in het gebied van de postcode bezorgen.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('delivery_postal_code')) {
                    return;
                }

                if (postcode_range::provinceFor($this->string('delivery_postal_code')->toString()) === null) {
                    $validator->errors()->add('delivery_postal_code', 'Op deze postcode bezorgen wij helaas niet.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'receiver_name' => 'naam ontvanger',
            'delivery_street' => 'straat',
            'delivery_house_number' => 'huisnummer',
            'delivery_postal_code' => 'postcode',
            'delivery_city' => 'plaats',
            'desired_delivery_date' => 'bezorgdatum',
            'time_slot' => 'tijdvak',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_postal_code.regex' => 'Vul een geldige postcode in, bijvoorbeeld 1234 AB.',
            'desired_delivery_date.after' => 'De bezorgdatum moet minimaal morgen zijn.',
            'desired_delivery_date.before' => 'De bezorgdatum mag maximaal 3 maanden vooruit liggen.',
        ];
    }

    /**
     * De gevalideerde bezorggegevens, met een netjes opgemaakte postcode.
     *
     * @return array<string, mixed>
     */
    public function deliveryData(): array
    {
        $data = $this->safe()->only(array_keys($this->rules()));
        $data['delivery_postal_code'] = Postcode::format($data['delivery_postal_code']);

        return $data;
    }
}
