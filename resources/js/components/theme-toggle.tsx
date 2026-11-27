import type { LucideIcon } from 'lucide-react';
import { Check, Monitor, Moon, Sun } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';

const options: { value: Appearance; label: string; icon: LucideIcon }[] = [
    { value: 'light', label: 'Licht', icon: Sun },
    { value: 'dark', label: 'Donker', icon: Moon },
    { value: 'system', label: 'Systeem', icon: Monitor },
];

/**
 * Knop om te wisselen tussen lichte en donkere weergave. De keuze wordt
 * onthouden, net als bij Instellingen → Weergave.
 */
export default function ThemeToggle() {
    const { appearance, resolvedAppearance, updateAppearance } =
        useAppearance();
    const Icon = resolvedAppearance === 'dark' ? Moon : Sun;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="flex size-9 items-center justify-center rounded-full border transition hover:bg-muted"
                aria-label="Weergave wijzigen (licht of donker)"
                title="Licht / donker"
            >
                <Icon className="size-4" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-40">
                {options.map(({ value, label, icon: OptionIcon }) => (
                    <DropdownMenuItem
                        key={value}
                        onClick={() => updateAppearance(value)}
                        className="cursor-pointer"
                    >
                        <OptionIcon className="mr-2" />
                        {label}
                        {appearance === value && (
                            <Check className="ml-auto text-[#3753a2]" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
