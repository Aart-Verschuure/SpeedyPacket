<?php

namespace App\Http\Requests\Concerns;

use App\Models\price_rate;
use Illuminate\Validation\Validator;

/**
 * Validatie van gewicht en afmetingen, en het tarief dat daarbij hoort.
 */
trait ValidatesMeasurements
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function measurementRules(): array
    {
        return [
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:23'],
            'length_cm' => ['required', 'integer', 'min:1', 'max:175'],
            'width_cm' => ['required', 'integer', 'min:1', 'max:175'],
            'height_cm' => ['required', 'integer', 'min:1', 'max:175'],
        ];
    }

    /**
     * Geeft een fout als het pakket in geen enkel tarief past.
     */
    protected function checkPriceRate(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['weight_kg', 'length_cm', 'width_cm', 'height_cm'])) {
            return;
        }

        if ($this->priceRate() === null) {
            $validator->errors()->add('weight_kg', 'Dit pakket is te groot of te zwaar om te versturen.');
        }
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
     * @return array{weight_kg: mixed, length_cm: int, width_cm: int, height_cm: int}
     */
    public function measurements(): array
    {
        return [
            'weight_kg' => $this->input('weight_kg'),
            'length_cm' => $this->integer('length_cm'),
            'width_cm' => $this->integer('width_cm'),
            'height_cm' => $this->integer('height_cm'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function measurementAttributes(): array
    {
        return [
            'weight_kg' => 'gewicht',
            'length_cm' => 'lengte',
            'width_cm' => 'breedte',
            'height_cm' => 'hoogte',
        ];
    }
}
