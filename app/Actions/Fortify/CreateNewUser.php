<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\role;
use App\Models\User;
use App\Support\Postcode;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Registreert een nieuwe ontvanger of verzender. Bij registratie vult
     * de gebruiker zijn NAW-gegevens, telefoonnummer en e-mailadres in,
     * zodat het systeem weet waar pakketten naartoe moeten.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['username'] = Str::lower(trim($input['username'] ?? ''));

        if (isset($input['postalcode']) && preg_match(Postcode::REGEX, $input['postalcode']) === 1) {
            $input['postalcode'] = Postcode::format($input['postalcode']);
        }

        Validator::make($input, [
            'role' => ['required', Rule::in(role::SELF_REGISTER)],
            'username' => $this->usernameRules(),
            ...$this->profileRules(),
            ...$this->addressRules(required: true),
            'password' => $this->passwordRules(),
        ], [
            'role.required' => 'Kies of je pakketten wilt ontvangen of versturen.',
            'username.regex' => 'Een gebruikersnaam mag alleen kleine letters, cijfers, punten, streepjes en lage streepjes bevatten.',
            'postalcode.regex' => 'Vul een geldige postcode in, bijvoorbeeld 1234 AB.',
            'phone_number.regex' => 'Vul een geldig telefoonnummer in, bijvoorbeeld 0612345678.',
        ], [
            'username' => 'gebruikersnaam',
            'name' => 'naam',
            'street' => 'straat',
            'house_number' => 'huisnummer',
            'postalcode' => 'postcode',
            'city' => 'plaats',
            'phone_number' => 'telefoonnummer',
        ])->validate();

        $user = new User([
            'username' => $input['username'],
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'street' => $input['street'],
            'house_number' => $input['house_number'],
            'postalcode' => $input['postalcode'],
            'city' => $input['city'],
            'phone_number' => $input['phone_number'],
        ]);
        $user->role()->associate(role::named($input['role']));
        $user->save();

        return $user;
    }
}
