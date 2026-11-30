import { Form, Head } from '@inertiajs/react';
import { PackageOpen, Store } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type Props = {
    passwordRules: string;
};

const roles = [
    {
        value: 'ontvanger',
        title: 'Ik ontvang pakketten',
        text: 'Bestellen, volgen en retourneren',
        icon: PackageOpen,
    },
    {
        value: 'verzender',
        title: 'Ik verstuur pakketten',
        text: 'Voor webwinkels en bedrijven',
        icon: Store,
    },
];

function Field({
    id,
    label,
    error,
    ...props
}: React.ComponentProps<typeof Input> & {
    id: string;
    label: string;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>{label}</Label>
            <Input id={id} name={id} required {...props} />
            <InputError message={error} />
        </div>
    );
}

export default function Register({ passwordRules }: Props) {
    return (
        <>
            <Head title="Account aanmaken" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                Waarvoor gebruik je SpeedyPacket?
                            </legend>
                            <div className="grid gap-2 sm:grid-cols-2">
                                {roles.map(
                                    ({ value, title, text, icon: Icon }) => (
                                        <label
                                            key={value}
                                            className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm has-checked:border-[#3753a2] has-checked:bg-[#3753a2]/5"
                                        >
                                            <input
                                                type="radio"
                                                name="role"
                                                value={value}
                                                defaultChecked={
                                                    value === 'ontvanger'
                                                }
                                                className="mt-1 accent-[#3753a2]"
                                            />
                                            <span>
                                                <span className="flex items-center gap-1.5 font-semibold">
                                                    <Icon className="size-4" />
                                                    {title}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {text}
                                                </span>
                                            </span>
                                        </label>
                                    ),
                                )}
                            </div>
                            <InputError message={errors.role} />
                        </fieldset>

                        <div className="grid gap-4">
                            <Field
                                id="username"
                                label="Gebruikersnaam (hiermee log je in)"
                                autoFocus
                                autoComplete="username"
                                autoCapitalize="none"
                                placeholder="bijv. jandevries"
                                error={errors.username}
                            />
                            <p className="-mt-2 text-xs text-muted-foreground">
                                Let op: je gebruikersnaam kun je later niet meer
                                veranderen.
                            </p>

                            <Field
                                id="name"
                                label="Naam (of bedrijfsnaam)"
                                autoComplete="name"
                                placeholder="Voor- en achternaam"
                                error={errors.name}
                            />

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field
                                    id="email"
                                    label="E-mailadres"
                                    type="email"
                                    autoComplete="email"
                                    placeholder="naam@voorbeeld.nl"
                                    error={errors.email}
                                />
                                <Field
                                    id="phone_number"
                                    label="Telefoonnummer"
                                    type="tel"
                                    autoComplete="tel"
                                    placeholder="0612345678"
                                    error={errors.phone_number}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-[1fr_7rem]">
                                <Field
                                    id="street"
                                    label="Straat"
                                    autoComplete="address-line1"
                                    placeholder="Kerkstraat"
                                    error={errors.street}
                                />
                                <Field
                                    id="house_number"
                                    label="Huisnummer"
                                    placeholder="12a"
                                    error={errors.house_number}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-[9rem_1fr]">
                                <Field
                                    id="postalcode"
                                    label="Postcode"
                                    autoComplete="postal-code"
                                    placeholder="1234 AB"
                                    error={errors.postalcode}
                                />
                                <Field
                                    id="city"
                                    label="Plaats"
                                    autoComplete="address-level2"
                                    placeholder="Gouda"
                                    error={errors.city}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">Wachtwoord</Label>
                                <PasswordInput
                                    id="password"
                                    required
                                    autoComplete="new-password"
                                    name="password"
                                    placeholder="Wachtwoord"
                                    passwordrules={passwordRules}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Herhaal wachtwoord
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    required
                                    autoComplete="new-password"
                                    name="password_confirmation"
                                    placeholder="Herhaal wachtwoord"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-2 w-full bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                data-test="register-user-button"
                            >
                                {processing && <Spinner />}
                                Account aanmaken
                            </Button>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            Heb je al een account?{' '}
                            <TextLink href={login()}>Inloggen</TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

Register.layout = {
    title: 'Account aanmaken',
    description:
        'Vul je gegevens in. Na het registreren stel je tweestapsverificatie in.',
};
