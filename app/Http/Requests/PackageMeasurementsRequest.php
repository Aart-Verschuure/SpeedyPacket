<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesMeasurements;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validatie als de verzender een bestelling van een ontvanger aanmeldt.
 */
class PackageMeasurementsRequest extends FormRequest
{
    use ValidatesMeasurements;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->measurementRules();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkPriceRate($validator)];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->measurementAttributes();
    }
}
