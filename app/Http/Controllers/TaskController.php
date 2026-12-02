<?php

namespace App\Http\Controllers;

use App\Models\package;
use App\Models\role;
use App\Models\task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * De coördinator geeft taken door aan de magazijnmedewerkers. Een
 * magazijnmedewerker ziet zijn eigen taken en vinkt ze af.
 */
class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isCoordinator = $user->hasRole(role::COORDINATOR, role::ADMIN);

        $tasks = ($isCoordinator ? task::query() : $user->tasks())
            ->with(['employee', 'coordinator', 'packages'])
            ->orderByRaw('completed_at is not null')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (task $task) => [
                'id' => $task->id,
                'description' => $task->description,
                'employee' => $task->employee->name,
                'coordinator' => $task->coordinator->name,
                'created_at' => $task->created_at?->format('d-m-Y H:i'),
                'completed_at' => $task->completed_at?->format('d-m-Y H:i'),
                'packages' => $task->packages->map(fn (package $p) => ['id' => $p->id, 'tracking_code' => $p->tracking_code]),
                'can_complete' => $task->completed_at === null && ($task->employee_id === $user->id || $isCoordinator),
            ]);

        return Inertia::render('dc/tasks', [
            'tasks' => $tasks,
            'canCreate' => $isCoordinator,
            'employees' => $isCoordinator ? $this->employees()->get(['id', 'name']) : [],
        ]);
    }

    /**
     * De coördinator maakt een taak aan, eventueel voor een of meer pakketten.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists(User::class, 'id')->where(fn ($q) => $q->whereIn(
                'role_id',
                role::query()->where('name', role::WAREHOUSE)->select('id'),
            ))],
            'description' => ['required', 'string', 'max:255'],
            'tracking_codes' => ['nullable', 'string', 'max:1000'],
        ], [
            'employee_id.required' => 'Kies een magazijnmedewerker.',
            'description.required' => 'Beschrijf wat er moet gebeuren.',
        ]);

        $packageIds = $this->packageIdsFrom($validated['tracking_codes'] ?? '');

        DB::transaction(function () use ($request, $validated, $packageIds) {
            $task = task::query()->create([
                'coordinator_id' => $request->user()->id,
                'employee_id' => $validated['employee_id'],
                'description' => $validated['description'],
            ]);

            $task->packages()->attach($packageIds);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'De taak is doorgegeven.']);

        return to_route('dc.tasks.index');
    }

    /**
     * Een taak afronden.
     */
    public function complete(Request $request, task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($task->employee_id === $user->id || $user->hasRole(role::COORDINATOR, role::ADMIN), 403);
        abort_if($task->completed_at !== null, 422, 'Deze taak is al afgerond.');

        $task->update(['completed_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Taak afgerond.']);

        return back();
    }

    /**
     * @return Builder<User>
     */
    private function employees()
    {
        return User::query()->active()->whereHas('role', fn ($q) => $q->where('name', role::WAREHOUSE))->orderBy('name');
    }

    /**
     * Zet een lijst trackingcodes (gescheiden door komma's, spaties of enters)
     * om naar pakket-id's. Een onbekende code geeft een duidelijke fout.
     *
     * @return array<int, int>
     */
    private function packageIdsFrom(string $input): array
    {
        $codes = array_values(array_unique(array_filter(
            array_map(fn (string $code) => strtoupper(trim($code)), preg_split('/[\s,;]+/', $input) ?: []),
        )));

        if ($codes === []) {
            return [];
        }

        $packages = package::query()->whereIn('tracking_code', $codes)->get(['id', 'tracking_code']);
        $unknown = array_diff($codes, $packages->map(fn (package $p) => $p->tracking_code)->all());

        if ($unknown !== []) {
            throw ValidationException::withMessages(['tracking_codes' => 'Onbekende trackingcode(s): '.implode(', ', $unknown)]);
        }

        return $packages->map(fn (package $p) => $p->id)->values()->all();
    }
}
