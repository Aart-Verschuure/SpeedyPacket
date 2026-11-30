import { Form } from '@inertiajs/react';
import { TriangleAlert } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import deviations from '@/routes/deviations';

/**
 * Formulier om een afwijking vast te leggen (koerier en distributiecentrum).
 */
export default function DeviationForm({
    packageId,
    types,
}: {
    packageId: number;
    types: Record<string, string>;
}) {
    return (
        <Form
            {...deviations.store.form(packageId)}
            resetOnSuccess
            className="grid gap-3"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="type">Wat is er aan de hand?</Label>
                        <select
                            id="type"
                            name="type"
                            required
                            defaultValue=""
                            className="h-10 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="" disabled>
                                Kies een afwijking
                            </option>
                            {Object.entries(types).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.type} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="notes">Toelichting (optioneel)</Label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows={2}
                            maxLength={1000}
                            className="rounded-md border bg-background px-3 py-2 text-sm"
                        />
                        <InputError message={errors.notes} />
                    </div>
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={processing}
                        className="justify-start"
                    >
                        <TriangleAlert />
                        Afwijking vastleggen
                    </Button>
                </>
            )}
        </Form>
    );
}
