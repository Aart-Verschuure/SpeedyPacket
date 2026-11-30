import { Head } from '@inertiajs/react';
import { Ruler, Weight } from 'lucide-react';
import type { PriceRate } from '@/lib/packages';
import { formatPrice } from '@/lib/packages';
import rates from '@/routes/rates';

type Props = {
    rates: (PriceRate & { id: number })[];
};

/**
 * De prijstabel: wat kost een pakket per gewicht en afmeting.
 */
export default function Rates({ rates: list }: Props) {
    return (
        <>
            <Head title="Tarieven" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Tarieven</h1>
                    <p className="text-sm text-muted-foreground">
                        De prijs hangt af van het gewicht en de langste zijde
                        van het pakket. Je betaalt het goedkoopste tarief waar
                        het pakket in past.
                    </p>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="p-4 font-medium">
                                    <span className="flex items-center gap-2">
                                        <Weight className="size-4" />
                                        Maximaal gewicht
                                    </span>
                                </th>
                                <th className="p-4 font-medium">
                                    <span className="flex items-center gap-2">
                                        <Ruler className="size-4" />
                                        Langste zijde maximaal
                                    </span>
                                </th>
                                <th className="p-4 text-right font-medium">
                                    Prijs
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {list.map((rate) => (
                                <tr key={rate.id}>
                                    <td className="p-4">
                                        {Number(rate.max_weight_kg)} kg
                                    </td>
                                    <td className="p-4">
                                        {rate.max_size_cm} cm
                                    </td>
                                    <td className="p-4 text-right text-lg font-bold">
                                        {formatPrice(rate.price)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <p className="text-sm text-muted-foreground">
                    Retourneren kost hetzelfde als de heenzending. De ontvanger
                    betaalt de retourkosten.
                </p>
            </div>
        </>
    );
}

Rates.layout = {
    breadcrumbs: [{ title: 'Tarieven', href: rates.index() }],
};
