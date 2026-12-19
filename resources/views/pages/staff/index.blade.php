<?php

use App\Models\Department;
use App\Models\Staff;
use App\Models\Unit;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Staff register')] class extends Component {
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'department')]
    public string $departmentId = '';

    #[Url(as: 'unit')]
    public string $unitId = '';

    #[Url(as: 'grade')]
    public string $gradeLevel = '';

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(): void
    {
        Gate::authorize('staff.view');
    }

    public function updated(string $property): void
    {
        // Any change to the search or filters goes back to page 1.
        $this->resetPage();

        // A unit only makes sense inside its department.
        if ($property === 'departmentId') {
            $this->unitId = '';
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'departmentId', 'unitId', 'gradeLevel', 'status');
        $this->resetPage();
    }

    #[Computed]
    public function staff()
    {
        $query = Staff::with(['department', 'unit'])
            ->orderBy('surname')
            ->orderBy('first_name');

        // Every word typed must match the staff ID or part of a name.
        foreach (preg_split('/\s+/', trim($this->search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $word).'%';

            $query->where(function ($q) use ($like) {
                $q->where('staff_id', 'ilike', $like)
                    ->orWhere('surname', 'ilike', $like)
                    ->orWhere('first_name', 'ilike', $like)
                    ->orWhere('other_names', 'ilike', $like);
            });
        }

        return $query
            ->when($this->departmentId !== '', fn ($q) => $q->where('department_id', $this->departmentId))
            ->when($this->unitId !== '', fn ($q) => $q->where('unit_id', $this->unitId))
            ->when($this->gradeLevel !== '', fn ($q) => $q->where('grade_level', $this->gradeLevel))
            ->when($this->status !== '', fn ($q) => $q->where('employment_status', $this->status))
            ->paginate(20);
    }

    #[Computed]
    public function departments()
    {
        return Department::orderBy('name')->get();
    }

    #[Computed]
    public function units()
    {
        if ($this->departmentId === '') {
            return collect();
        }

        return Unit::where('department_id', $this->departmentId)->orderBy('name')->get();
    }

    #[Computed]
    public function gradeLevels()
    {
        return Staff::query()
            ->distinct()
            ->pluck('grade_level')
            ->sortBy(fn ($grade) => (int) $grade, SORT_NATURAL)
            ->values();
    }
}; ?>

<section class="w-full space-y-6">
    <flux:heading size="xl" level="1">{{ __('Staff Register') }}</flux:heading>
    @can('staff.create')
    <flux:button variant="primary" :href="route('staff.create')" wire:navigate>{{ __('Add staff') }}</flux:button>
    @endcan
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        <flux:input
            wire:model.live.debounce.300ms="search"
            :label="__('Search')"
            :placeholder="__('Staff ID or name')"
            type="search"
        />

        <flux:select wire:model.live="departmentId" :label="__('Department')">
            <flux:select.option value="">{{ __('All departments') }}</flux:select.option>
            @foreach ($this->departments as $department)
                <flux:select.option value="{{ $department->id }}">{{ $department->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="unitId" :label="__('Unit')" :disabled="$this->units->isEmpty()">
            <flux:select.option value="">{{ __('All units') }}</flux:select.option>
            @foreach ($this->units as $unit)
                <flux:select.option value="{{ $unit->id }}">{{ $unit->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="gradeLevel" :label="__('Grade level')">
            <flux:select.option value="">{{ __('All grade levels') }}</flux:select.option>
            @foreach ($this->gradeLevels as $grade)
                <flux:select.option value="{{ $grade }}">{{ $grade }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="status" :label="__('Employment status')">
            <flux:select.option value="">{{ __('All') }}</flux:select.option>
            @foreach (config('staff.statuses') as $option)
                <flux:select.option value="{{ $option }}">{{ ucfirst($option) }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="flex items-end">
            <flux:button wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-700">
                    <th class="py-2 text-start">{{ __('Staff ID') }}</th>
                    <th class="py-2 text-start">{{ __('Name') }}</th>
                    <th class="py-2 text-start">{{ __('Designation') }}</th>
                    <th class="py-2 text-start">{{ __('Grade') }}</th>
                    <th class="py-2 text-start">{{ __('Department') }}</th>
                    <th class="py-2 text-start">{{ __('Unit') }}</th>
                    <th class="py-2 text-start">{{ __('Status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->staff as $member)
                    <tr wire:key="staff-{{ $member->id }}" class="border-b border-zinc-200 dark:border-zinc-700">
                        <td class="py-2 pe-4 whitespace-nowrap">{{ $member->staff_id }}</td>
                        <td class="py-2 pe-4"><flux:link :href="route('staff.show', $member->id)" wire:navigate>{{ $member->fullName() }}</flux:link></td>
                        <td class="py-2 pe-4">{{ $member->designation }}</td>
                        <td class="py-2 pe-4">{{ $member->grade_level }}</td>
                        <td class="py-2 pe-4">{{ $member->department->name }}</td>
                        <td class="py-2 pe-4">{{ $member->unit?->name ?? '—' }}</td>
                        <td class="py-2 pe-4">{{ ucfirst($member->employment_status) }}</td>
                        <td class="py-2 text-end">
                            @can('staff.update')
                                <flux:button size="xs" :href="route('staff.edit', $member->id)" wire:navigate>{{ __('Edit') }}</flux:button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-6 text-center text-zinc-500">{{ __('No staff match your search.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $this->staff->links() }}
</section>
