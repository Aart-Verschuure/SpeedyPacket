<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesMeasurements;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Validatie als de verzender zelf een pakket aanmeldt: de bezorggegevens
 * plus het gewicht en de afmetingen van het pakket.
 */
class StorePackageRequest extends PackageDeliveryRequest
{
    use ValidatesMeasurements;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Hierheen sturen we de e-mail met de track & trace-code.
            'receiver_email' => ['nullable', 'email', 'max:255'],
            ...$this->measurementRules(),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            fn (Validator $validator) => $this->checkPriceRate($validator),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'receiver_email' => 'e-mailadres ontvanger',
            ...$this->measurementAttributes(),
        ];
    }

    /**
     * Alleen de bezorggegevens (zonder e-mailadres en afmetingen).
     *
     * @return array<string, mixed>
     */
    public function deliveryData(): array
    {
        $data = parent::deliveryData();
        unset($data['receiver_email'], $data['weight_kg'], $data['length_cm'], $data['width_cm'], $data['height_cm']);

        return $data;
    }
}
