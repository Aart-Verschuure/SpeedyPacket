import { Form, Head, Link } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';
import { useState } from 'react';
import type { PackageSize } from '@/components/package-size-fields';
import PackageSizeFields from '@/components/package-size-fields';
import { Button } from '@/components/ui/button';
import type { PriceRate } from '@/lib/packages';
import { findRate, formatPrice } from '@/lib/packages';
import packages from '@/routes/packages';

type Props = {
    package: {
        id: number;
        tracking_code: string;
        receiver_name: string;
        address: string;
        description: string | null;
    };
    rates: PriceRate[];
};

/**
 * Een bestelling van een ontvanger aanmelden: de verzender vult gewicht
 * en afmetingen in en ziet meteen de prijs.
 */
export default function PackagesRegister({ package: pkg, rates }: Props) {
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

    return (
        <>
            <Head title="Pakket aanmelden" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Pakket aanmelden</h1>
                    <p className="text-sm text-muted-foreground">
                        Bestelling{' '}
                        <span className="font-mono">{pkg.tracking_code}</span>{' '}
                        voor {pkg.receiver_name}, {pkg.address}
                    </p>
                    {pkg.description && (
                        <p className="mt-1 text-sm">
                            Inhoud: {pkg.description}
                        </p>
                    )}
                </div>

                <Form
                    {...packages.registration.store.form(pkg.id)}
                    className="grid gap-6 rounded-xl border p-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <PackageSizeFields
                                size={size}
                                onChange={setSize}
                                errors={errors}
                            />

                            <div className="flex flex-wrap items-center justify-between gap-4 border-t pt-4">
                                <div>
                                    <p className="text-sm text-muted-foreground">
                                        Prijs
                                    </p>
                                    <p className="text-2xl font-bold">
                                        {rate ? formatPrice(rate.price) : '–'}
                                    </p>
                                </div>
                                <div className="flex gap-2">
                                    <Button asChild variant="ghost">
                                        <Link href={packages.show(pkg.id)}>
                                            Annuleren
                                        </Link>
                                    </Button>
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                    >
                                        <ClipboardCheck />
                                        Aanmelden
                                    </Button>
                                </div>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PackagesRegister.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Mijn zendingen', href: packages.index() },
        {
            title: props.package.tracking_code,
            href: packages.show(props.package.id),
        },
        {
            title: 'Aanmelden',
            href: packages.registration.create(props.package.id),
        },
    ],
});
