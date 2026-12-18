<?php

use App\Models\Department;
use App\Models\Staff;
use App\Models\Unit;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public ?int $editingId = null;

    public string $staffId = '';
    public string $surname = '';
    public string $firstName = '';
    public string $otherNames = '';
    public string $gender = '';
    public string $designation = '';
    public string $gradeLevel = '';
    public string $departmentId = '';
    public string $unitId = '';
    public string $officialEmail = '';
    public string $phoneNumber = '';

    public function mount(?string $staffId = null): void
    {
        if ($staffId === null) {
            Gate::authorize('staff.create');

            return;
        }

        Gate::authorize('staff.update');

        $member = Staff::findOrFail($staffId);

        $this->editingId = $member->id;
        $this->staffId = $member->staff_id;
        $this->surname = $member->surname;
        $this->firstName = $member->first_name;
        $this->otherNames = $member->other_names ?? '';
        $this->gender = $member->gender;
        $this->designation = $member->designation;
        $this->gradeLevel = $member->grade_level;
        $this->departmentId = (string) $member->department_id;
        $this->unitId = $member->unit_id ? (string) $member->unit_id : '';
        $this->officialEmail = $member->official_email ?? '';
        $this->phoneNumber = $member->phone_number ?? '';
    }

    public function updatedDepartmentId(): void
    {
        $this->unitId = '';
    }

    public function save(AuditLogger $audit): void
    {
        $this->authorizeWrite();

        $this->staffId = Str::upper(trim($this->staffId));
        $this->officialEmail = Str::lower(trim($this->officialEmail));
        foreach (['surname', 'firstName', 'otherNames', 'designation', 'gradeLevel', 'phoneNumber'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $current = $this->editingId ? Staff::findOrFail($this->editingId) : null;

        $rules = [
            'surname' => ['required', 'string', 'max:255'],
            'firstName' => ['required', 'string', 'max:255'],
            'otherNames' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', Rule::in(config('staff.genders'))],
            'designation' => ['required', 'string', 'max:255'],
            'gradeLevel' => ['required', 'string', 'max:10'],
            'departmentId' => [
                'required',
                Rule::exists('departments', 'id')->where(
                    fn ($q) => $q->where('is_active', true)->orWhere('id', $current?->department_id)
                ),
            ],
            'unitId' => [
                'nullable',
                Rule::exists('units', 'id')->where(
                    fn ($q) => $q->where('department_id', $this->departmentId)
                        ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current?->unit_id))
                ),
            ],
            'officialEmail' => [
                'nullable', 'email', 'max:255',
                Rule::unique('staff', 'official_email')->ignore($this->editingId),
            ],
            'phoneNumber' => ['nullable', 'regex:/^[0-9+\s\-()]{7,20}$/'],
        ];

        if (! $current) {
            $rules['staffId'] = [
                'required',
                'regex:'.config('staff.id_pattern'),
                Rule::unique('staff', 'staff_id'),
            ];
        }

        $this->validate($rules, [
            'staffId.regex' => __('Staff ID must look like :example.', ['example' => config('staff.id_example')]),
            'staffId.unique' => __('That staff ID is already registered.'),
            'officialEmail.unique' => __('That email address belongs to another staff member.'),
            'phoneNumber.regex' => __('Enter a valid phone number.'),
        ]);

        $data = [
            'surname' => $this->surname,
            'first_name' => $this->firstName,
            'other_names' => $this->otherNames ?: null,
            'gender' => $this->gender,
            'designation' => $this->designation,
            'grade_level' => $this->gradeLevel,
            'department_id' => (int) $this->departmentId,
            'unit_id' => $this->unitId !== '' ? (int) $this->unitId : null,
            'official_email' => $this->officialEmail ?: null,
            'phone_number' => $this->phoneNumber ?: null,
        ];

        DB::transaction(function () use ($current, $data, $audit) {
            if ($current) {
                $current->fill($data);
                $changes = $current->getDirty();

                if ($changes !== []) {
                    $old = Arr::only($current->getOriginal(), array_keys($changes));
                    $current->save();
                    $audit->log('staff.updated', $current, $old, $changes);
                }

                return;
            }

            $created = Staff::create($data + [
                'staff_id' => $this->staffId,
                'employment_status' => 'active',
            ]);

            $audit->log('staff.created', $created, null, $created->only([
                'staff_id', 'surname', 'first_name', 'department_id', 'unit_id',
            ]));
        });

        Flux::toast(variant: 'success', text: __('Staff record saved.'));

        $this->redirectRoute('staff.index', navigate: true);
    }

    public function toggleStatus(AuditLogger $audit): void
    {
        Gate::authorize('staff.update');
        abort_if($this->editingId === null, 404);

        $member = Staff::findOrFail($this->editingId);
        $old = $member->employment_status;
        $new = $old === 'active' ? 'inactive' : 'active';

        DB::transaction(function () use ($member, $old, $new, $audit) {
            $member->update(['employment_status' => $new]);
            $audit->log(
                $new === 'inactive' ? 'staff.deactivated' : 'staff.activated',
                $member,
                ['employment_status' => $old],
                ['employment_status' => $new],
            );
        });

        Flux::toast(variant: 'success', text: __('Status updated.'));
    }

    private function authorizeWrite(): void
    {
        Gate::authorize($this->editingId ? 'staff.update' : 'staff.create');
    }

    #[Computed]
    public function member(): ?Staff
    {
        return $this->editingId ? Staff::find($this->editingId) : null;
    }

    #[Computed]
    public function departments()
    {
        return Department::where('is_active', true)
            ->orWhere('id', $this->member?->department_id)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function units()
    {
        if ($this->departmentId === '') {
            return collect();
        }

        return Unit::where('department_id', $this->departmentId)
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $this->member?->unit_id))
            ->orderBy('name')
            ->get();
    }
}; ?>

<section class="w-full space-y-6">
    <flux:heading size="xl" level="1">
        {{ $editingId ? __('Edit staff record') : __('Add staff member') }}
    </flux:heading>

    <form wire:submit="save" class="max-w-2xl space-y-4">
        @if ($editingId)
            <flux:input wire:model="staffId" :label="__('Staff ID')" type="text" readonly />
        @else
            <flux:input wire:model="staffId" :label="__('Staff ID')" :placeholder="config('staff.id_example')" type="text" required />
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            <flux:input wire:model="surname" :label="__('Surname')" type="text" required />
            <flux:input wire:model="firstName" :label="__('First name')" type="text" required />
            <flux:input wire:model="otherNames" :label="__('Other names')" type="text" />
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <flux:select wire:model="gender" :label="__('Gender')" required>
                <flux:select.option value="">{{ __('Choose') }}</flux:select.option>
                @foreach (config('staff.genders') as $option)
                    <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="designation" :label="__('Designation')" type="text" required />
            <flux:input wire:model="gradeLevel" :label="__('Grade level')" type="text" required />
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <flux:select wire:model.live="departmentId" :label="__('Department')" required>
                <flux:select.option value="">{{ __('Choose a department') }}</flux:select.option>
                @foreach ($this->departments as $department)
                    <flux:select.option value="{{ $department->id }}">{{ $department->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="unitId" :label="__('Unit')" :disabled="$this->units->isEmpty()">
                <flux:select.option value="">{{ __('No unit') }}</flux:select.option>
                @foreach ($this->units as $unit)
                    <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="officialEmail" :label="__('Official email')" type="email" />
            <flux:input wire:model="phoneNumber" :label="__('Phone number')" type="text" />
        </div>

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button :href="route('staff.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>

    @if ($editingId)
        <div class="max-w-2xl rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading level="2">{{ __('Employment status') }}</flux:heading>
            <flux:text class="mt-1">
                {{ __('Currently :status.', ['status' => $this->member?->employment_status]) }}
                {{ __('Records are deactivated, never deleted, so history is kept.') }}
            </flux:text>

            <flux:button
                class="mt-3"
                wire:click="toggleStatus"
                wire:confirm="{{ __('Change this staff member\'s status?') }}"
            >
                {{ $this->member?->employment_status === 'active' ? __('Deactivate') : __('Reactivate') }}
            </flux:button>
        </div>
    @endif
</section>
