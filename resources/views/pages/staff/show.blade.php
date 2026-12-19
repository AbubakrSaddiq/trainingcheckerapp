<?php

use App\Models\AuditLog;
use App\Models\Staff;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Staff profile')] class extends Component {
    public int $staffId;

    public function mount(string $staffId): void
    {
        Gate::authorize('staff.view');

        // Stops here with a 404 page if the record does not exist.
        $this->staffId = Staff::findOrFail($staffId)->id;
    }

    #[Computed]
    public function member(): Staff
    {
        return Staff::with(['department', 'unit'])->findOrFail($this->staffId);
    }

    #[Computed]
    public function history()
    {
        if (Gate::denies('audit.view')) {
            return collect();
        }

        return AuditLog::query()
            ->where('auditable_type', $this->member->getMorphClass())
            ->where('auditable_id', $this->member->id)
            ->latest('id')
            ->limit(10)
            ->get();
    }

    #[Computed]
    public function users()
    {
        return \App\Models\User::whereIn('id', $this->history->pluck('user_id')->filter())
            ->pluck('name', 'id');
    }
}; ?>

<section class="w-full space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ $this->member->fullName() }}</flux:heading>
            <flux:text>{{ $this->member->staff_id }}</flux:text>
        </div>

        <div class="flex gap-2">
            <flux:button :href="route('staff.index')" wire:navigate>{{ __('Back to list') }}</flux:button>
            @can('staff.update')
                <flux:button variant="primary" :href="route('staff.edit', $this->member->id)" wire:navigate>
                    {{ __('Edit') }}
                </flux:button>
            @endcan
        </div>
    </div>

    <dl class="grid max-w-3xl gap-x-8 gap-y-4 text-sm md:grid-cols-2">
        @foreach ([
            __('Designation') => $this->member->designation,
            __('Grade level') => $this->member->grade_level,
            __('Gender') => $this->member->gender,
            __('Employment status') => ucfirst($this->member->employment_status),
            __('Department') => $this->member->department->name,
            __('Unit') => $this->member->unit?->name ?? '—',
            __('Official email') => $this->member->official_email ?? '—',
            __('Phone number') => $this->member->phone_number ?? '—',
        ] as $label => $value)
            <div>
                <dt class="text-zinc-500">{{ $label }}</dt>
                <dd class="font-medium">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="max-w-3xl rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading level="2">{{ __('Training history') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Training and travel records will appear here once those modules are added.') }}</flux:text>
    </div>

    @can('audit.view')
        <div class="max-w-3xl space-y-2">
            <flux:heading level="2">{{ __('Recent changes') }}</flux:heading>

            @forelse ($this->history as $entry)
                <div wire:key="audit-{{ $entry->id }}" class="text-sm">
                    <span class="font-medium">{{ $entry->action }}</span>
                    {{ __('by') }} {{ $this->users[$entry->user_id] ?? __('unknown') }}
                    <span class="text-zinc-500">· {{ $entry->created_at->format('j M Y, H:i') }}</span>
                </div>
            @empty
                <flux:text>{{ __('No recorded changes.') }}</flux:text>
            @endforelse
        </div>
    @endcan
</section>
