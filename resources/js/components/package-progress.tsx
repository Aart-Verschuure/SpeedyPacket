import { Building2, Check, Package, Truck, Warehouse } from 'lucide-react';

// De 15 fases zijn samengevat in 5 duidelijke stappen voor de klant.
// "from" is de eerste fase (0 t/m 14) die bij die stap hoort.
const stages = [
    { label: 'Aangemeld', from: 0, icon: Package },
    { label: 'Distributiecentrum', from: 4, icon: Warehouse },
    { label: 'Verzamelpunt', from: 9, icon: Building2 },
    { label: 'Onderweg', from: 13, icon: Truck },
    { label: 'Bezorgd', from: 14, icon: Check },
];

export default function PackageProgress({ step }: { step: number }) {
    const current = stages.reduce(
        (found, stage, i) => (step >= stage.from ? i : found),
        0,
    );

    return (
        <ol className="grid grid-cols-5 gap-2">
            {stages.map(({ label, icon: Icon }, i) => {
                const done = i < current;
                const active = i === current;

                return (
                    <li
                        key={label}
                        className="relative flex flex-col items-center text-center"
                    >
                        {i > 0 && (
                            <span
                                className={
                                    'absolute top-5 right-1/2 h-0.5 w-full -translate-y-1/2 ' +
                                    (i <= current ? 'bg-[#3753a2]' : 'bg-muted')
                                }
                            />
                        )}
                        <span
                            className={
                                'relative flex size-10 items-center justify-center rounded-full border-2 ' +
                                (done
                                    ? 'border-[#3753a2] bg-[#3753a2] text-white'
                                    : active
                                      ? 'border-[#3753a2] bg-background text-[#3753a2]'
                                      : 'border-muted bg-background text-muted-foreground')
                            }
                        >
                            <Icon className="size-5" />
                        </span>
                        <span
                            className={
                                'mt-2 text-xs ' +
                                (done || active
                                    ? 'font-semibold'
                                    : 'text-muted-foreground')
                            }
                        >
                            {label}
                        </span>
                    </li>
                );
            })}
        </ol>
    );
}
