import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Detail from '@/components/detail';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import admin from '@/routes/admin';

type Props = {
    user: {
        id: number;
        name: string;
        username: string | null;
        email: string;
        phone_number: string | null;
        address: string | null;
        role: string;
        distribution_center_id: number | null;
        two_factor: boolean;
        deactivated_at: string | null;
        is_self: boolean;
        created_at: string | null;
    };
    roles: Record<string, string>;
    distributionCenters: { id: number; name: string }[];
};

export default function UsersEdit({ user, roles, distributionCenters }: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return (
        <>
            <Head title={`Gebruiker ${user.name}`} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">{user.name}</h1>
                    <p className="text-sm text-muted-foreground">
                        Account sinds {user.created_at}
                    </p>
                </div>

                {user.deactivated_at && (
                    <p className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-200/10 dark:bg-red-700/10 dark:text-red-200">
                        Dit account is gedeactiveerd sinds {user.deactivated_at}
                        . De gebruiker kan niet inloggen.
                    </p>
                )}

                <dl className="grid gap-4 rounded-xl border p-6 sm:grid-cols-2">
                    <Detail
                        label="Gebruikersnaam (kan niet veranderd worden)"
                        value={user.username}
                    />
                    <Detail label="E-mail" value={user.email} />
                    <Detail label="Telefoon" value={user.phone_number} />
                    <Detail label="Adres" value={user.address} />
                    <Detail
                        label="Tweestapsverificatie"
                        value={
                            user.two_factor
                                ? 'Ingesteld'
                                : 'Nog niet ingesteld (moet bij volgende login)'
                        }
                    />
                </dl>

                <Form
                    {...admin.users.update.form(user.id)}
                    className="grid gap-4 rounded-xl border p-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="role">Rol</Label>
                                <select
                                    id="role"
                                    name="role"
                                    defaultValue={user.role}
                                    className="h-10 rounded-md border bg-background px-3 text-sm"
                                >
                                    {Object.entries(roles).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </select>
                                <InputError message={errors.role} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="distribution_center_id">
                                    Distributiecentrum (voor medewerkers en
                                    koeriers)
                                </Label>
                                <select
                                    id="distribution_center_id"
                                    name="distribution_center_id"
                                    defaultValue={
                                        user.distribution_center_id ?? ''
                                    }
                                    className="h-10 rounded-md border bg-background px-3 text-sm"
                                >
                                    <option value="">Geen</option>
                                    {distributionCenters.map((dc) => (
                                        <option key={dc.id} value={dc.id}>
                                            {dc.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError
                                    message={errors.distribution_center_id}
                                />
                            </div>

                            <div className="flex gap-2">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                >
                                    Opslaan
                                </Button>
                                <Button asChild variant="ghost">
                                    <Link href={admin.users.index()}>
                                        Annuleren
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                <section className="grid gap-4 rounded-xl border p-6">
                    <h2 className="font-semibold">Toegang</h2>

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="text-sm">
                            <p className="font-medium">Account</p>
                            <p className="text-muted-foreground">
                                {user.deactivated_at
                                    ? 'Gedeactiveerd: inloggen kan niet. Gegevens blijven bewaard.'
                                    : 'Actief. Na deactiveren kan de gebruiker niet meer inloggen.'}
                            </p>
                        </div>
                        {user.deactivated_at ? (
                            <ConfirmAction
                                action={admin.users.activate.form(user.id)}
                                label="Activeren"
                                title={`${user.name} weer activeren?`}
                                description="De gebruiker kan daarna weer inloggen."
                            />
                        ) : (
                            !user.is_self && (
                                <ConfirmAction
                                    action={admin.users.deactivate.form(
                                        user.id,
                                    )}
                                    label="Deactiveren"
                                    destructive
                                    title={`${user.name} deactiveren?`}
                                    description="De gebruiker wordt uitgelogd en kan niet meer inloggen tot je het account weer activeert. Er wordt niets verwijderd."
                                />
                            )
                        )}
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-4">
                        <div className="text-sm">
                            <p className="font-medium">Tweestapsverificatie</p>
                            <p className="text-muted-foreground">
                                Bijvoorbeeld als de gebruiker zijn telefoon
                                kwijt is. Hij stelt 2FA opnieuw in bij de
                                volgende login.
                            </p>
                        </div>
                        <ConfirmAction
                            action={admin.users.resetTwoFactor.form(user.id)}
                            label="2FA resetten"
                            destructive
                            disabled={!user.two_factor}
                            title={`2FA van ${user.name} resetten?`}
                            description="De huidige authenticator-app en herstelcodes werken daarna niet meer. Bij de volgende keer inloggen moet de gebruiker 2FA opnieuw instellen."
                        />
                    </div>

                    <InputError message={errors.status} />
                </section>
            </div>
        </>
    );
}

/**
 * Een knop met een bevestigingsvenster, voor acties die je niet per ongeluk
 * wilt doen.
 */
function ConfirmAction({
    action,
    label,
    title,
    description,
    destructive = false,
    disabled = false,
}: {
    action: { action: string; method: 'post' };
    label: string;
    title: string;
    description: string;
    destructive?: boolean;
    disabled?: boolean;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    variant={destructive ? 'destructive' : 'outline'}
                    disabled={disabled}
                >
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
                <Form
                    {...action}
                    options={{ preserveScroll: true }}
                    onFinish={() => setOpen(false)}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    Annuleren
                                </Button>
                            </DialogClose>
                            <Button
                                type="submit"
                                variant={
                                    destructive ? 'destructive' : 'default'
                                }
                                disabled={processing}
                            >
                                {label}
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

UsersEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Gebruikers', href: admin.users.index() },
        { title: props.user.name, href: admin.users.edit(props.user.id) },
    ],
});
