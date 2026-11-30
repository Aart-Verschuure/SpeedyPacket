import { Form, Head, Link } from '@inertiajs/react';
import Detail from '@/components/detail';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
        created_at: string | null;
    };
    roles: Record<string, string>;
    distributionCenters: { id: number; name: string }[];
};

export default function UsersEdit({ user, roles, distributionCenters }: Props) {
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
            </div>
        </>
    );
}

UsersEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Gebruikers', href: admin.users.index() },
        { title: props.user.name, href: admin.users.edit(props.user.id) },
    ],
});
