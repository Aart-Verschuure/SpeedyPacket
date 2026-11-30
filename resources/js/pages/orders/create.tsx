import { Form, Head } from '@inertiajs/react';
import { ShoppingBag } from 'lucide-react';
import DeliveryFields from '@/components/delivery-fields';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { DeliveryData } from '@/lib/packages';
import orders from '@/routes/orders';

type Props = {
    senders: { id: number; name: string; city: string | null }[];
    defaults: Partial<DeliveryData>;
};

/**
 * Bestellen bij een webwinkel (verzender). Het adres staat al ingevuld met
 * de gegevens van de registratie, maar kan voor deze bestelling anders.
 */
export default function OrdersCreate({ senders, defaults }: Props) {
    return (
        <>
            <Head title="Bestellen" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Bestellen</h1>
                    <p className="text-sm text-muted-foreground">
                        Na het bestellen krijg je een e-mail met de track &
                        trace-code.
                    </p>
                </div>

                <Form {...orders.store.form()} className="grid gap-6">
                    {({ errors, processing }) => (
                        <>
                            <section className="grid gap-4">
                                <h2 className="font-semibold">Bestelling</h2>
                                <div className="grid gap-2">
                                    <Label htmlFor="sender_id">Webwinkel</Label>
                                    <select
                                        id="sender_id"
                                        name="sender_id"
                                        required
                                        defaultValue=""
                                        className="h-10 rounded-md border bg-background px-3 text-sm"
                                    >
                                        <option value="" disabled>
                                            Kies een webwinkel
                                        </option>
                                        {senders.map((s) => (
                                            <option key={s.id} value={s.id}>
                                                {s.name}
                                                {s.city ? ` (${s.city})` : ''}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.sender_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="description">
                                        Wat bestel je?
                                    </Label>
                                    <Input
                                        id="description"
                                        name="description"
                                        required
                                        maxLength={255}
                                        placeholder="Bijv. wollen trui, maat M"
                                    />
                                    <InputError message={errors.description} />
                                </div>
                            </section>

                            <DeliveryFields
                                errors={errors}
                                defaults={defaults}
                                receiverTitle="Bezorgadres"
                            />

                            <Button
                                type="submit"
                                size="lg"
                                disabled={processing}
                                className="bg-[#3753a2] text-white hover:bg-[#2c4485] sm:w-fit"
                            >
                                <ShoppingBag />
                                Bestellen en betalen
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

OrdersCreate.layout = {
    breadcrumbs: [
        { title: 'Mijn bestellingen', href: orders.index() },
        { title: 'Bestellen', href: orders.create() },
    ],
};
