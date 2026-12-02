import { Form, Head, Link } from '@inertiajs/react';
import { Search, ShieldAlert, ShieldCheck } from 'lucide-react';
import Pagination from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/lib/packages';
import admin from '@/routes/admin';

type UserRow = {
    id: number;
    name: string;
    username: string | null;
    email: string;
    role: string;
    distribution_center: string | null;
    two_factor: boolean;
    active: boolean;
};

type Props = {
    users: Paginated<UserRow>;
    filters: { zoek: string; rol: string };
    roles: Record<string, string>;
};

/**
 * Alle gebruikers van de applicatie. Accounts worden hier beheerd, maar
 * niet verwijderd: dat doet een gebruiker alleen zelf.
 */
export default function UsersIndex({ users, filters, roles }: Props) {
    return (
        <>
            <Head title="Gebruikers" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Gebruikers</h1>
                    <p className="text-sm text-muted-foreground">
                        Alle accounts: ontvangers, verzenders en medewerkers.
                    </p>
                </div>

                <Form
                    action={admin.users.index()}
                    method="get"
                    className="grid gap-2 sm:grid-cols-[1fr_14rem_auto]"
                >
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            name="zoek"
                            defaultValue={filters.zoek}
                            placeholder="Naam, gebruikersnaam of e-mail"
                            className="pl-9"
                            aria-label="Zoeken"
                        />
                    </div>
                    <select
                        name="rol"
                        defaultValue={filters.rol}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                        aria-label="Rol"
                    >
                        <option value="">Alle rollen</option>
                        {Object.entries(roles).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="outline">
                        Zoeken
                    </Button>
                </Form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="p-3 font-medium">Naam</th>
                                <th className="hidden p-3 font-medium md:table-cell">
                                    E-mail
                                </th>
                                <th className="p-3 font-medium">Rol</th>
                                <th className="hidden p-3 font-medium lg:table-cell">
                                    Distributiecentrum
                                </th>
                                <th className="p-3 font-medium">2FA</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {users.data.map((user) => (
                                <tr key={user.id}>
                                    <td className="p-3">
                                        <p className="font-medium">
                                            {user.name}
                                            {!user.active && (
                                                <span className="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-200">
                                                    Gedeactiveerd
                                                </span>
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {user.username}
                                        </p>
                                    </td>
                                    <td className="hidden p-3 md:table-cell">
                                        {user.email}
                                    </td>
                                    <td className="p-3">{user.role}</td>
                                    <td className="hidden p-3 lg:table-cell">
                                        {user.distribution_center ?? '–'}
                                    </td>
                                    <td className="p-3">
                                        {user.two_factor ? (
                                            <ShieldCheck
                                                className="size-4 text-green-600"
                                                aria-label="Ingesteld"
                                            />
                                        ) : (
                                            <ShieldAlert
                                                className="size-4 text-amber-600"
                                                aria-label="Nog niet ingesteld"
                                            />
                                        )}
                                    </td>
                                    <td className="p-3 text-right">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={admin.users.edit(user.id)}
                                            >
                                                Beheren
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pagination links={users.links} />
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Gebruikers', href: admin.users.index() }],
};
