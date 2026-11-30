import { Form, Head, Link } from '@inertiajs/react';
import { CheckCircle2, ClipboardList, Send } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import dc from '@/routes/dc';

type Task = {
    id: number;
    description: string;
    employee: string;
    coordinator: string;
    created_at: string | null;
    completed_at: string | null;
    packages: { id: number; tracking_code: string }[];
    can_complete: boolean;
};

type Props = {
    tasks: Task[];
    canCreate: boolean;
    employees: { id: number; name: string }[];
};

export default function DcTasks({ tasks, canCreate, employees }: Props) {
    const open = tasks.filter((t) => !t.completed_at);
    const done = tasks.filter((t) => t.completed_at);

    return (
        <>
            <Head title="Taken" />

            <div className="flex flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-bold">Taken</h1>
                    <p className="text-sm text-muted-foreground">
                        {canCreate
                            ? 'Geef taken door aan de magazijnmedewerkers.'
                            : 'De taken die de coördinator aan jou heeft gegeven.'}
                    </p>
                </div>

                <div
                    className={
                        canCreate ? 'grid gap-6 lg:grid-cols-[1fr_22rem]' : ''
                    }
                >
                    <div className="grid h-fit gap-6">
                        <TaskList title="Open" tasks={open} />
                        {done.length > 0 && (
                            <TaskList title="Afgerond" tasks={done} />
                        )}
                    </div>

                    {canCreate && (
                        <Form
                            {...dc.tasks.store.form()}
                            resetOnSuccess
                            className="grid h-fit gap-4 rounded-xl border p-6"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <h2 className="font-semibold">
                                        Nieuwe taak
                                    </h2>
                                    <div className="grid gap-2">
                                        <Label htmlFor="employee_id">
                                            Magazijnmedewerker
                                        </Label>
                                        <select
                                            id="employee_id"
                                            name="employee_id"
                                            required
                                            defaultValue=""
                                            className="h-10 rounded-md border bg-background px-3 text-sm"
                                        >
                                            <option value="" disabled>
                                                Kies een medewerker
                                            </option>
                                            {employees.map((e) => (
                                                <option key={e.id} value={e.id}>
                                                    {e.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.employee_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="description">
                                            Wat moet er gebeuren?
                                        </Label>
                                        <textarea
                                            id="description"
                                            name="description"
                                            required
                                            maxLength={255}
                                            rows={3}
                                            className="rounded-md border bg-background px-3 py-2 text-sm"
                                        />
                                        <InputError
                                            message={errors.description}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="tracking_codes">
                                            Trackingcodes (optioneel)
                                        </Label>
                                        <Input
                                            id="tracking_codes"
                                            name="tracking_codes"
                                            placeholder="SP123…, SP456…"
                                            className="font-mono"
                                        />
                                        <InputError
                                            message={errors.tracking_codes}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="bg-[#3753a2] text-white hover:bg-[#2c4485]"
                                    >
                                        <Send />
                                        Taak doorgeven
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </div>
            </div>
        </>
    );
}

function TaskList({ title, tasks }: { title: string; tasks: Task[] }) {
    return (
        <section className="rounded-xl border">
            <h2 className="border-b p-4 font-semibold">
                {title} ({tasks.length})
            </h2>
            {tasks.length === 0 ? (
                <div className="p-8 text-center text-sm text-muted-foreground">
                    <ClipboardList className="mx-auto mb-2 size-8" />
                    Geen taken.
                </div>
            ) : (
                <ul className="divide-y">
                    {tasks.map((task) => (
                        <li
                            key={task.id}
                            className="flex flex-wrap items-start justify-between gap-3 p-4"
                        >
                            <div className="min-w-0 flex-1">
                                <p
                                    className={
                                        task.completed_at
                                            ? 'text-muted-foreground line-through'
                                            : 'font-medium'
                                    }
                                >
                                    {task.description}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Voor {task.employee} · van{' '}
                                    {task.coordinator} · {task.created_at}
                                    {task.completed_at &&
                                        ` · afgerond ${task.completed_at}`}
                                </p>
                                {task.packages.length > 0 && (
                                    <div className="mt-2 flex flex-wrap gap-1">
                                        {task.packages.map((p) => (
                                            <Link
                                                key={p.id}
                                                href={dc.packages.show(p.id)}
                                                className="rounded bg-muted px-2 py-0.5 font-mono text-xs hover:underline"
                                            >
                                                {p.tracking_code}
                                            </Link>
                                        ))}
                                    </div>
                                )}
                            </div>
                            {task.can_complete && (
                                <Form {...dc.tasks.complete.form(task.id)}>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="outline"
                                    >
                                        <CheckCircle2 />
                                        Afronden
                                    </Button>
                                </Form>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

DcTasks.layout = {
    breadcrumbs: [
        { title: 'Distributiecentrum', href: dc.index() },
        { title: 'Taken', href: dc.tasks.index() },
    ],
};
