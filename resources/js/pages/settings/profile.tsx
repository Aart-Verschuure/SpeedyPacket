import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Profielinstellingen" />

            <h1 className="sr-only">Profielinstellingen</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profiel"
                    description="Wijzig je naam, e-mailadres en adres"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="username">Gebruikersnaam</Label>
                                <Input
                                    id="username"
                                    className="mt-1 block w-full bg-muted"
                                    value={auth.user.username ?? ''}
                                    readOnly
                                    disabled
                                />
                                <p className="text-xs text-muted-foreground">
                                    Je inlognaam kan niet veranderd worden.
                                </p>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Naam</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Voor- en achternaam"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">E-mailadres</Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="email"
                                    placeholder="E-mailadres"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-4 border-t pt-6">
                                <Heading
                                    variant="small"
                                    title="Adres"
                                    description="Je adres als afzender van pakketten (optioneel)"
                                />

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="street">Straat</Label>
                                        <Input
                                            id="street"
                                            name="street"
                                            defaultValue={
                                                auth.user.street ?? ''
                                            }
                                            autoComplete="street-address"
                                            placeholder="Kerkstraat"
                                        />
                                        <InputError message={errors.street} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="house_number">
                                            Huisnummer
                                        </Label>
                                        <Input
                                            id="house_number"
                                            name="house_number"
                                            defaultValue={
                                                auth.user.house_number ?? ''
                                            }
                                            autoComplete="off"
                                            placeholder="12a"
                                        />
                                        <InputError
                                            message={errors.house_number}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="postalcode">
                                            Postcode
                                        </Label>
                                        <Input
                                            id="postalcode"
                                            name="postalcode"
                                            defaultValue={
                                                auth.user.postalcode ?? ''
                                            }
                                            autoComplete="postal-code"
                                            placeholder="1234 AB"
                                        />
                                        <InputError
                                            message={errors.postalcode}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="city">Plaats</Label>
                                        <Input
                                            id="city"
                                            name="city"
                                            defaultValue={auth.user.city ?? ''}
                                            autoComplete="address-level2"
                                            placeholder="Amsterdam"
                                        />
                                        <InputError message={errors.city} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone_number">
                                            Telefoonnummer
                                        </Label>
                                        <Input
                                            id="phone_number"
                                            name="phone_number"
                                            defaultValue={
                                                auth.user.phone_number ?? ''
                                            }
                                            autoComplete="tel"
                                            placeholder="06 12345678"
                                        />
                                        <InputError
                                            message={errors.phone_number}
                                        />
                                    </div>
                                </div>
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Je e-mailadres is nog niet
                                            bevestigd.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                Klik hier om de bevestigingsmail
                                                opnieuw te sturen.
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                Er is een nieuwe
                                                bevestigingslink naar je
                                                e-mailadres gestuurd.
                                            </div>
                                        )}
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    Opslaan
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
