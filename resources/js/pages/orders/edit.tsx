import { Form, Head, Link } from '@inertiajs/react';
import DeliveryFields from '@/components/delivery-fields';
import { Button } from '@/components/ui/button';
import type { DeliveryData } from '@/lib/packages';
import orders from '@/routes/orders';

type Props = {
    package: DeliveryData & { id: number; tracking_code: string };
    canChangeAddress: boolean;
};

export default function OrdersEdit({ package: pkg, canChangeAddress }: Props) {
    return (
        <>
            <Head title="Bezorging wijzigen" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Bezorging wijzigen</h1>
                    <p className="font-mono text-sm text-muted-foreground">
                        {pkg.tracking_code}
                    </p>
                </div>

                <Form {...orders.update.form(pkg.id)} className="grid gap-6">
                    {({ errors, processing }) => (
                        <>
                            <DeliveryFields
                                errors={errors}
                                defaults={pkg}
                                lockAddress={!canChangeAddress}
                                receiverTitle="Bezorgadres"
                            />
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                >
                                    Opslaan
                                </Button>
                                <Button asChild variant="ghost">
                                    <Link href={orders.show(pkg.id)}>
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

OrdersEdit.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Mijn bestellingen', href: orders.index() },
        {
            title: props.package.tracking_code,
            href: orders.show(props.package.id),
        },
        { title: 'Wijzigen', href: orders.edit(props.package.id) },
    ],
});
