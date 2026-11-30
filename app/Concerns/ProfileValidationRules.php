<?php

namespace App\Concerns;

use App\Models\User;
use App\Support\Postcode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * De gebruikersnaam is de inlognaam. Die kies je bij het registreren
     * en kan daarna niet meer veranderd worden.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function usernameRules(): array
    {
        return ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', Rule::unique(User::class)];
    }

    /**
     * Adres en telefoonnummer (NAW-gegevens).
     *
     * @return array<string, array<int, string>>
     */
    protected function addressRules(bool $required): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            'street' => [$presence, 'string', 'max:255'],
            'house_number' => [$presence, 'string', 'max:10'],
            'postalcode' => [$presence, 'string', 'regex:'.Postcode::REGEX],
            'city' => [$presence, 'string', 'max:255'],
            'phone_number' => [$presence, 'string', 'regex:/^\+?[0-9 ()-]{10,20}$/'],
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
