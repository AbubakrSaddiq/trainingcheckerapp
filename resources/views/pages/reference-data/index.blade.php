<?php

use App\Models\Department;
use App\Models\Unit;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Departments and units')] class extends Component {
    public string $departmentName = '';
    public string $unitName = '';
    public string $unitDepartmentId = '';

    public function mount(): void
    {
        Gate::authorize('reference-data.manage');
    }

    public function createDepartment(AuditLogger $audit): void
    {
        Gate::authorize('reference-data.manage');

        $this->departmentName = trim($this->departmentName);

        $validated = $this->validate([
            'departmentName' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (Department::whereRaw('lower(name) = ?', [Str::lower($value)])->exists()) {
                        $fail(__('That department already exists.'));
                    }
                },
            ],
        ]);

        DB::transaction(function () use ($validated, $audit) {
            $department = Department::create(['name' => $validated['departmentName']]);
            $audit->log('department.created', $department, null, ['name' => $department->name]);
        });

        $this->reset('departmentName');
        Flux::toast(variant: 'success', text: __('Department created.'));
    }

    public function createUnit(AuditLogger $audit): void
    {
        Gate::authorize('reference-data.manage');

        $this->unitName = trim($this->unitName);

        $validated = $this->validate([
            'unitDepartmentId' => [
                'required',
                Rule::exists('departments', 'id')->where('is_active', true),
            ],
            'unitName' => [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, Closure $fail) {
                    $exists = Unit::where('department_id', $this->unitDepartmentId)
                        ->whereRaw('lower(name) = ?', [Str::lower($value)])
                        ->exists();

                    if ($exists) {
                        $fail(__('That unit already exists in this department.'));
                    }
                },
            ],
        ]);

        DB::transaction(function () use ($validated, $audit) {
            $unit = Unit::create([
                'department_id' => $validated['unitDepartmentId'],
                'name' => $validated['unitName'],
            ]);

            $audit->log('unit.created', $unit, null, [
                'name' => $unit->name,
                'department_id' => $unit->department_id,
            ]);
        });

        $this->reset('unitName');
        Flux::toast(variant: 'success', text: __('Unit created.'));
    }

    public function toggleDepartment(int $departmentId, AuditLogger $audit): void
    {
        Gate::authorize('reference-data.manage');

        $this->toggle(Department::findOrFail($departmentId), 'department', $audit);
    }

    public function toggleUnit(int $unitId, AuditLogger $audit): void
    {
        Gate::authorize('reference-data.manage');

        $this->toggle(Unit::findOrFail($unitId), 'unit', $audit);
    }

    private function toggle(Department|Unit $record, string $type, AuditLogger $audit): void
    {
        $wasActive = $record->is_active;

        DB::transaction(function () use ($record, $wasActive, $type, $audit) {
            $record->update(['is_active' => ! $wasActive]);

            $audit->log(
                $wasActive ? "{$type}.deactivated" : "{$type}.activated",
                $record,
                ['is_active' => $wasActive],
                ['is_active' => ! $wasActive],
            );
        });

        Flux::toast(variant: 'success', text: __('Updated.'));
    }

    #[Computed]
    public function departments()
    {
        return Department::with(['units' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function activeDepartments()
    {
        return $this->departments->where('is_active', true);
    }
}; ?>

<section class="w-full space-y-8">
    <flux:heading size="xl" level="1">{{ __('Departments and units') }}</flux:heading>

    <div class="grid gap-8 lg:grid-cols-2">
        <form wire:submit="createDepartment" class="space-y-4">
            <flux:heading level="2">{{ __('New department') }}</flux:heading>
            <flux:input wire:model="departmentName" :label="__('Department name')" type="text" required />
            <flux:button variant="primary" type="submit">{{ __('Add department') }}</flux:button>
        </form>

        <form wire:submit="createUnit" class="space-y-4">
            <flux:heading level="2">{{ __('New unit') }}</flux:heading>

            <flux:select wire:model="unitDepartmentId" :label="__('Department')" required>
                <flux:select.option value="">{{ __('Choose a department') }}</flux:select.option>
                @foreach ($this->activeDepartments as $department)
                    <flux:select.option value="{{ $department->id }}">{{ $department->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="unitName" :label="__('Unit name')" type="text" required />
            <flux:button variant="primary" type="submit">{{ __('Add unit') }}</flux:button>
        </form>
    </div>

    <div class="space-y-6">
        @forelse ($this->departments as $department)
            <div wire:key="department-{{ $department->id }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <flux:heading level="3">{{ $department->name }}</flux:heading>
                        <flux:text>{{ $department->is_active ? __('Active') : __('Inactive') }}</flux:text>
                    </div>

                    <flux:button size="sm" wire:click="toggleDepartment({{ $department->id }})">
                        {{ $department->is_active ? __('Deactivate') : __('Activate') }}
                    </flux:button>
                </div>

                <ul class="mt-4 space-y-2">
                    @forelse ($department->units as $unit)
                        <li wire:key="unit-{{ $unit->id }}" class="flex items-center justify-between gap-4 text-sm">
                            <span>
                                {{ $unit->name }}
                                @unless ($unit->is_active)
                                    <span class="text-zinc-500">({{ __('Inactive') }})</span>
                                @endunless
                            </span>

                            <flux:button size="xs" wire:click="toggleUnit({{ $unit->id }})">
                                {{ $unit->is_active ? __('Deactivate') : __('Activate') }}
                            </flux:button>
                        </li>
                    @empty
                        <li class="text-sm text-zinc-500">{{ __('No units yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        @empty
            <flux:text>{{ __('No departments yet.') }}</flux:text>
        @endforelse
    </div>
</section>
