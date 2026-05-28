<?php

use App\Models\Position;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts.app')] class extends Component
{
    public string $name = '';
    public string $username = '';
    public string $email = '';
    public string $password = '';
    public string $position_id = '';
    public array $roles = [];

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'] ?: null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'position_id' => $validated['position_id'] ?: null,
        ]);

        $user->syncRoles($validated['roles'] ?? []);

        session()->flash('success', 'User created successfully.');

        $this->redirect(route('admin.users.index'), navigate: true);
    }

    public function with(): array
    {
        return [
            'positions' => Position::query()->with('department')->orderBy('name')->get(),
            'availableRoles' => Role::query()->orderBy('name')->get(),
        ];
    }
}; ?>

<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Add User') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Create a new employee user account.') }}</p>
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <form wire:submit="save" class="card-body space-y-4">
            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Name') }}</span>
                </div>
                <input wire:model="name" type="text" class="input input-bordered w-full" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Username') }}</span>
                </div>
                <input wire:model="username" type="text" class="input input-bordered w-full" />
                <x-input-error :messages="$errors->get('username')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Email') }}</span>
                </div>
                <input wire:model="email" type="email" class="input input-bordered w-full" required />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Password') }}</span>
                </div>
                <input wire:model="password" type="password" class="input input-bordered w-full" required />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </label>

            <label class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Position') }}</span>
                </div>
                <select wire:model="position_id" class="select select-bordered w-full">
                    <option value="">{{ __('No position') }}</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position->id }}">{{ $position->name }} - {{ $position->department->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('position_id')" class="mt-2" />
            </label>

            <div class="form-control w-full">
                <div class="label">
                    <span class="label-text">{{ __('Roles') }}</span>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($availableRoles as $role)
                        <label class="label cursor-pointer justify-start gap-3 rounded-box border border-base-300 px-3">
                            <input type="checkbox" wire:model="roles" value="{{ $role->name }}" class="checkbox checkbox-primary checkbox-sm">
                            <span class="label-text">{{ $role->name }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('roles')" class="mt-2" />
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-ghost" wire:navigate>
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary">
                    {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</div>
