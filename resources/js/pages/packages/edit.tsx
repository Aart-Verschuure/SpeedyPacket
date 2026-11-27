import { Form, Head, Link } from '@inertiajs/react';
import DeliveryFields from '@/components/delivery-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { DeliveryData } from '@/lib/packages';
import packages from '@/routes/packages';

type Props = {
    package: DeliveryData & { id: number; tracking_code: string };
};

export default function PackagesEdit({ package: pkg }: Props) {
    return (
        <>
            <Head title={`Zending ${pkg.tracking_code} wijzigen`} />

            <div className="mx-auto w-full max-w-3xl p-4">
                <h1 className="text-2xl font-bold">Zending wijzigen</h1>
                <p className="text-sm text-muted-foreground">
                    Pas de ontvanger of de bezorging aan van zending{' '}
                    <span className="font-mono">{pkg.tracking_code}</span>. Het
                    gewicht en de afmetingen kunnen niet meer worden gewijzigd.
                </p>

                <Form
                    {...packages.update.form(pkg.id)}
                    className="mt-6 grid gap-6 rounded-xl border p-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <DeliveryFields errors={errors} defaults={pkg} />

                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="submit"
                                    className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Wijzigingen opslaan
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href={packages.show(pkg.id)}>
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

PackagesEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Mijn zendingen', href: packages.index() },
        {
            title: props.package.tracking_code,
            href: packages.show(props.package.id),
        },
        { title: 'Wijzigen', href: packages.edit(props.package.id) },
    ],
});
