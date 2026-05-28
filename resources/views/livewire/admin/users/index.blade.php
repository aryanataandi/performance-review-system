<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $confirmingUserDeletion = false;
    public ?int $deletingUserId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');

            return;
        }

        $this->deletingUserId = $id;
        $this->confirmingUserDeletion = true;
    }

    public function cancelDelete(): void
    {
        $this->reset('confirmingUserDeletion', 'deletingUserId');
    }

    public function delete(): void
    {
        if ($this->deletingUserId === null) {
            return;
        }

        if ($this->deletingUserId === auth()->id()) {
            $this->cancelDelete();
            session()->flash('error', 'You cannot delete your own account.');

            return;
        }

        $user = User::query()->findOrFail($this->deletingUserId);
        $user->delete();

        $this->cancelDelete();

        session()->flash('success', 'User deleted successfully.');
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->with(['position.department', 'roles'])
                ->when($this->search !== '', function ($query) {
                    $query->where(function ($query) {
                        $query
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('username', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%');
                    });
                })
                ->latest()
                ->paginate(10),
            'deletingUser' => $this->deletingUserId
                ? User::query()->find($this->deletingUserId)
                : null,
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Users') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage employee user accounts.') }}</p>
        </div>

        <a href="{{ route('admin.users.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add User') }}
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-error">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <input
                wire:model.live.debounce.300ms="search"
                type="search"
                class="input input-bordered w-full sm:max-w-sm"
                placeholder="{{ __('Search name, username, or email...') }}"
            />

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Username') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th>{{ __('Position') }}</th>
                            <th>{{ __('Department') }}</th>
                            <th>{{ __('Roles') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td class="font-medium">{{ $user->name }}</td>
                                <td>{{ $user->username ?: '-' }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->position?->name ?? '-' }}</td>
                                <td>{{ $user->position?->department?->name ?? '-' }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($user->roles as $role)
                                            <span class="badge badge-ghost">{{ $role->name }}</span>
                                        @empty
                                            <span class="opacity-70">-</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>{{ $user->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-error"
                                            wire:click="confirmDelete({{ $user->id }})"
                                            @disabled($user->is(auth()->user()))
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center opacity-70">
                                    {{ __('No users found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $users->links() }}
            </div>
        </div>
    </div>

    <dialog class="modal {{ $confirmingUserDeletion ? 'modal-open' : '' }}">
        <div class="modal-box">
            <h3 class="text-lg font-bold">{{ __('Delete User') }}</h3>
            <p class="py-4">
                {{ __('Are you sure you want to delete this user?') }}
                @if ($deletingUser)
                    <span class="font-semibold">{{ $deletingUser->name }}</span>
                @endif
            </p>
            <div class="modal-action">
                <button type="button" class="btn btn-ghost" wire:click="cancelDelete">
                    {{ __('Cancel') }}
                </button>
                <button type="button" class="btn btn-error" wire:click="delete">
                    {{ __('Delete') }}
                </button>
            </div>
        </div>
    </dialog>
</div>
