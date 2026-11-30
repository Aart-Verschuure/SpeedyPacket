import { Form, Head, Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { useState } from 'react';
import DeliveryFields from '@/components/delivery-fields';
import type { PackageSize } from '@/components/package-size-fields';
import PackageSizeFields from '@/components/package-size-fields';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { PriceRate } from '@/lib/packages';
import { findRate, formatPrice } from '@/lib/packages';
import packages from '@/routes/packages';
import { edit as profileEdit } from '@/routes/profile';

type Props = {
    rates: PriceRate[];
    sender: { name: string; address: string | null };
};

export default function PackagesCreate({ rates, sender }: Props) {
    const [size, setSize] = useState<PackageSize>({
        weight_kg: '',
        length_cm: '',
        width_cm: '',
        height_cm: '',
    });

    const rate = findRate(
        rates,
        Number(size.weight_kg),
        Number(size.length_cm),
        Number(size.width_cm),
        Number(size.height_cm),
    );
    const sizeFilledIn = Object.values(size).every((v) => v !== '');

    return (
        <>
            <Head title="Pakket aanmelden" />

            <div className="mx-auto w-full max-w-5xl p-4">
                <h1 className="text-2xl font-bold">Pakket aanmelden</h1>
                <p className="text-sm text-muted-foreground">
                    Vul de gegevens van de ontvanger en het pakket in.
                </p>

                <Form
                    {...packages.store.form()}
                    className="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 rounded-xl border p-6">
                                <DeliveryFields errors={errors} />

                                <div className="grid gap-2">
                                    <Label htmlFor="receiver_email">
                                        E-mailadres ontvanger
                                    </Label>
                                    <Input
                                        id="receiver_email"
                                        name="receiver_email"
                                        type="email"
                                        placeholder="naam@voorbeeld.nl"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Hierheen sturen we de e-mail met de
                                        track & trace-code.
                                    </p>
                                    <InputError
                                        message={errors.receiver_email}
                                    />
                                </div>

                                <PackageSizeFields
                                    size={size}
                                    onChange={setSize}
                                    errors={errors}
                                />
                            </div>

                            {/* Samenvatting */}
                            <aside className="h-fit space-y-4 rounded-xl border p-6 lg:sticky lg:top-4">
                                <h2 className="font-semibold">Samenvatting</h2>

                                <div className="text-sm">
                                    <p className="text-muted-foreground">
                                        Afzender
                                    </p>
                                    <p className="font-medium">{sender.name}</p>
                                    {sender.address ? (
                                        <p>{sender.address}</p>
                                    ) : (
                                        <p className="text-muted-foreground">
                                            Nog geen adres.{' '}
                                            <Link
                                                href={profileEdit()}
                                                className="text-[#3753a2] underline"
                                            >
                                                Vul je adres in
                                            </Link>
                                        </p>
                                    )}
                                </div>

                                <div className="border-t pt-4">
                                    <p className="text-sm text-muted-foreground">
                                        Prijs
                                    </p>
                                    <p className="text-3xl font-bold">
                                        {rate ? formatPrice(rate.price) : '–'}
                                    </p>
                                    {sizeFilledIn && !rate && (
                                        <p className="mt-1 text-sm text-red-600">
                                            Dit pakket is te groot of te zwaar.
                                            Maximaal 23 kg en 175 cm.
                                        </p>
                                    )}
                                    {!sizeFilledIn && (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            Vul het gewicht en de afmetingen in.
                                        </p>
                                    )}
                                </div>

                                <p className="flex gap-2 rounded-lg bg-muted p-3 text-xs text-muted-foreground">
                                    <Info className="size-4 shrink-0" />
                                    Betalen is nog niet gekoppeld. De bestelling
                                    wordt direct als betaald aangemerkt.
                                </p>

                                <Button
                                    type="submit"
                                    className="w-full bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Pakket aanmelden
                                </Button>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="w-full"
                                >
                                    <Link href={packages.index()}>
                                        Annuleren
                                    </Link>
                                </Button>
                            </aside>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PackagesCreate.layout = {
    breadcrumbs: [
        { title: 'Mijn zendingen', href: packages.index() },
        { title: 'Pakket aanmelden', href: packages.create() },
    ],
};
