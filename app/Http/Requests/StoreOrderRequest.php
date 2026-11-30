<?php

namespace App\Http\Requests;

use App\Models\role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validatie van een bestelling door de ontvanger: bij welke verzender
 * (webwinkel) hij bestelt, wat, en waar en wanneer het bezorgd moet worden.
 */
class StoreOrderRequest extends PackageDeliveryRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'sender_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where(fn ($q) => $q->whereIn(
                    'role_id',
                    role::query()->where('name', role::SENDER)->select('id'),
                )),
            ],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'sender_id' => 'webwinkel',
            'description' => 'omschrijving',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deliveryData(): array
    {
        $data = parent::deliveryData();
        unset($data['sender_id'], $data['description']);

        return $data;
    }
}
