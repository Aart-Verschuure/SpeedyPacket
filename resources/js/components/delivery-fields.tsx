import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { DeliveryData, TimeSlot } from '@/lib/packages';
import { timeSlotLabels, tomorrow } from '@/lib/packages';

/**
 * De velden voor de ontvanger en de bezorging. Wordt gebruikt bij het
 * versturen en bij het wijzigen van een zending.
 */
export default function DeliveryFields({
    errors,
    defaults,
    lockAddress = false,
    receiverTitle = 'Ontvanger',
}: {
    errors: Partial<Record<string, string>>;
    defaults?: Partial<DeliveryData>;
    /** Adres alleen tonen, niet wijzigen (pakket heeft het DC al verlaten). */
    lockAddress?: boolean;
    receiverTitle?: string;
}) {
    return (
        <div className="grid gap-6">
            <section className="grid gap-4">
                <h2 className="font-semibold">{receiverTitle}</h2>
                {lockAddress && (
                    <p className="rounded-lg bg-muted p-3 text-sm">
                        Het pakket heeft het distributiecentrum al verlaten. Het
                        adres kan niet meer worden gewijzigd.
                    </p>
                )}

                <div className="grid gap-2">
                    <Label htmlFor="receiver_name">Naam ontvanger</Label>
                    <Input
                        id="receiver_name"
                        name="receiver_name"
                        defaultValue={defaults?.receiver_name}
                        readOnly={lockAddress}
                        autoComplete="off"
                        placeholder="Voor- en achternaam"
                        required
                    />
                    <InputError message={errors.receiver_name} />
                </div>

                <div className="grid gap-4 sm:grid-cols-[1fr_8rem]">
                    <div className="grid gap-2">
                        <Label htmlFor="delivery_street">Straat</Label>
                        <Input
                            id="delivery_street"
                            name="delivery_street"
                            defaultValue={defaults?.delivery_street}
                            readOnly={lockAddress}
                            placeholder="Kerkstraat"
                            required
                        />
                        <InputError message={errors.delivery_street} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="delivery_house_number">
                            Huisnummer
                        </Label>
                        <Input
                            id="delivery_house_number"
                            name="delivery_house_number"
                            defaultValue={defaults?.delivery_house_number}
                            readOnly={lockAddress}
                            placeholder="12a"
                            required
                        />
                        <InputError message={errors.delivery_house_number} />
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-[10rem_1fr]">
                    <div className="grid gap-2">
                        <Label htmlFor="delivery_postal_code">Postcode</Label>
                        <Input
                            id="delivery_postal_code"
                            name="delivery_postal_code"
                            defaultValue={defaults?.delivery_postal_code}
                            readOnly={lockAddress}
                            placeholder="1234 AB"
                            required
                        />
                        <InputError message={errors.delivery_postal_code} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="delivery_city">Plaats</Label>
                        <Input
                            id="delivery_city"
                            name="delivery_city"
                            defaultValue={defaults?.delivery_city}
                            readOnly={lockAddress}
                            placeholder="Amsterdam"
                            required
                        />
                        <InputError message={errors.delivery_city} />
                    </div>
                </div>
            </section>

            <section className="grid gap-4">
                <h2 className="font-semibold">Bezorging</h2>

                <div className="grid gap-2 sm:max-w-xs">
                    <Label htmlFor="desired_delivery_date">
                        Gewenste bezorgdatum
                    </Label>
                    <Input
                        id="desired_delivery_date"
                        name="desired_delivery_date"
                        type="date"
                        min={tomorrow()}
                        defaultValue={
                            defaults?.desired_delivery_date ?? tomorrow()
                        }
                        required
                    />
                    <InputError message={errors.desired_delivery_date} />
                </div>

                <fieldset className="grid gap-2">
                    <legend className="mb-2 text-sm font-medium">
                        Tijdvak
                    </legend>
                    <div className="grid gap-2 sm:grid-cols-3">
                        {(Object.keys(timeSlotLabels) as TimeSlot[]).map(
                            (slot) => (
                                <label
                                    key={slot}
                                    className="flex cursor-pointer items-center gap-2 rounded-lg border p-3 text-sm has-checked:border-[#3753a2] has-checked:bg-[#3753a2]/5"
                                >
                                    <input
                                        type="radio"
                                        name="time_slot"
                                        value={slot}
                                        defaultChecked={
                                            (defaults?.time_slot ??
                                                'afternoon') === slot
                                        }
                                        className="accent-[#3753a2]"
                                    />
                                    {timeSlotLabels[slot]}
                                </label>
                            ),
                        )}
                    </div>
                    <InputError message={errors.time_slot} />
                </fieldset>
            </section>
        </div>
    );
}
