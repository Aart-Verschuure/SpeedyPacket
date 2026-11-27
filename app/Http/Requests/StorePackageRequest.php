<?php

namespace App\Http\Requests;

use App\Models\price_rate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * Validatie bij het versturen van een nieuw pakket: de bezorggegevens
 * plus het gewicht en de afmetingen van het pakket.
 */
class StorePackageRequest extends PackageDeliveryRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:23'],
            'length_cm' => ['required', 'integer', 'min:1', 'max:175'],
            'width_cm' => ['required', 'integer', 'min:1', 'max:175'],
            'height_cm' => ['required', 'integer', 'min:1', 'max:175'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['weight_kg', 'length_cm', 'width_cm', 'height_cm'])) {
                    return;
                }

                if ($this->priceRate() === null) {
                    $validator->errors()->add('weight_kg', 'Dit pakket is te groot of te zwaar om te versturen.');
                }
            },
        ];
    }

    /**
     * Het tarief dat bij het gewicht en de afmetingen past.
     */
    public function priceRate(): ?price_rate
    {
        return price_rate::forPackage(
            (float) $this->input('weight_kg'),
            $this->integer('length_cm'),
            $this->integer('width_cm'),
            $this->integer('height_cm'),
        );
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'weight_kg' => 'gewicht',
            'length_cm' => 'lengte',
            'width_cm' => 'breedte',
            'height_cm' => 'hoogte',
        ];
    }
}
