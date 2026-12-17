<?php

use App\Models\User;
use App\Services\AuditLogger;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Users')] class extends Component {
    use WithPagination;

    public const ROLES = ['System Administrator', 'Initiator', 'HR Reviewer'];

    public string $name = '';
    public string $email = '';
    public string $role = '';

    public function mount(): void
    {
        Gate::authorize('users.manage');
    }

    /**
     * Create an account and email the user a link to set their password.
     */
    public function createUser(AuditLogger $audit): void
    {
        Gate::authorize('users.manage');

        $this->email = Str::lower($this->email);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::in(self::ROLES)],
        ]);

        DB::transaction(function () use ($validated, $audit) {
            $user = new User;
            $user->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ])->save();

            $user->assignRole($validated['role']);

            $audit->log('user.created', $user, null, $validated);
        });

        Password::sendResetLink(['email' => $validated['email']]);

        $this->reset('name', 'email', 'role');

        Flux::toast(variant: 'success', text: __('User created.'));
    }

    public function toggleActive(int $userId, AuditLogger $audit): void
    {
        Gate::authorize('users.manage');

        abort_if($userId === Auth::id(), 403);

        $user = User::findOrFail($userId);
        $wasActive = (bool) $user->is_active;

        DB::transaction(function () use ($user, $wasActive, $audit) {
            $user->forceFill(['is_active' => ! $wasActive])->save();

            $audit->log(
                $wasActive ? 'user.deactivated' : 'user.activated',
                $user,
                ['is_active' => $wasActive],
                ['is_active' => ! $wasActive],
            );
        });

        Flux::toast(variant: 'success', text: __('User updated.'));
    }

    #[Computed]
    public function users()
    {
        return User::with('roles')->orderBy('name')->paginate(15);
    }
}; ?>

<section class="w-full space-y-6">
    <flux:heading size="xl" level="1">{{ __('Users') }}</flux:heading>

    <form wire:submit="createUser" class="max-w-lg space-y-4">
        <flux:input wire:model="name" :label="__('Name')" type="text" required />
        <flux:input wire:model="email" :label="__('Email')" type="email" required />

        <flux:select wire:model="role" :label="__('Role')" required>
            <flux:select.option value="">{{ __('Choose a role') }}</flux:select.option>
            @foreach (self::ROLES as $option)
                <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:button variant="primary" type="submit">{{ __('Create user') }}</flux:button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-start text-sm">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-700">
                    <th class="py-2 text-start">{{ __('Name') }}</th>
                    <th class="py-2 text-start">{{ __('Email') }}</th>
                    <th class="py-2 text-start">{{ __('Role') }}</th>
                    <th class="py-2 text-start">{{ __('Status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->users as $user)
                    <tr wire:key="user-{{ $user->id }}" class="border-b border-zinc-200 dark:border-zinc-700">
                        <td class="py-2 pe-4">{{ $user->name }}</td>
                        <td class="py-2 pe-4">{{ $user->email }}</td>
                        <td class="py-2 pe-4">{{ $user->roles->pluck('name')->join(', ') }}</td>
                        <td class="py-2 pe-4">{{ $user->is_active ? __('Active') : __('Inactive') }}</td>
                        <td class="py-2 text-end">
                            @if ($user->id !== auth()->id())
                                <flux:button size="sm" wire:click="toggleActive({{ $user->id }})">
                                    {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                                </flux:button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $this->users->links() }}
</section>
