import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type PackageSize = {
    weight_kg: string;
    length_cm: string;
    width_cm: string;
    height_cm: string;
};

const dimensionFields = [
    { name: 'length_cm', label: 'Lengte (cm)' },
    { name: 'width_cm', label: 'Breedte (cm)' },
    { name: 'height_cm', label: 'Hoogte (cm)' },
] as const;

/**
 * Gewicht en afmetingen van een pakket. De waarden worden bijgehouden door
 * de pagina, zodat die de prijs direct kan laten zien.
 */
export default function PackageSizeFields({
    size,
    onChange,
    errors,
}: {
    size: PackageSize;
    onChange: (size: PackageSize) => void;
    errors: Partial<Record<string, string>>;
}) {
    return (
        <section className="grid gap-4">
            <h2 className="font-semibold">Pakket</h2>

            <div className="grid gap-2 sm:max-w-xs">
                <Label htmlFor="weight_kg">Gewicht (kg)</Label>
                <Input
                    id="weight_kg"
                    name="weight_kg"
                    type="number"
                    step="0.1"
                    min="0.1"
                    max="23"
                    placeholder="2,5"
                    value={size.weight_kg}
                    onChange={(e) =>
                        onChange({ ...size, weight_kg: e.target.value })
                    }
                    required
                />
                <InputError message={errors.weight_kg} />
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                {dimensionFields.map((field) => (
                    <div key={field.name} className="grid gap-2">
                        <Label htmlFor={field.name}>{field.label}</Label>
                        <Input
                            id={field.name}
                            name={field.name}
                            type="number"
                            min="1"
                            max="175"
                            value={size[field.name]}
                            onChange={(e) =>
                                onChange({
                                    ...size,
                                    [field.name]: e.target.value,
                                })
                            }
                            required
                        />
                        <InputError message={errors[field.name]} />
                    </div>
                ))}
            </div>
        </section>
    );
}
