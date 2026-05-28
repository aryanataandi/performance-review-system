<?php

use App\Models\UserWeeklyLimit;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        UserWeeklyLimit::query()->findOrFail($id)->delete();

        session()->flash('success', 'User weekly limit deleted successfully.');
    }

    public function with(): array
    {
        return [
            'limits' => UserWeeklyLimit::query()
                ->with('user')
                ->when($this->search !== '', function ($query) {
                    $query->whereHas('user', function ($userQuery) {
                        $userQuery
                            ->where('name', 'like', '%'.$this->search.'%')
                            ->orWhere('email', 'like', '%'.$this->search.'%');
                    });
                })
                ->latest()
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Cendol/Bata Limits') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage weekly giving limits for each user.') }}</p>
        </div>

        <a href="{{ route('admin.user-weekly-limits.create') }}" class="btn btn-primary" wire:navigate>{{ __('Add Limit') }}</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success"><span>{{ session('success') }}</span></div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <input wire:model.live.debounce.300ms="search" type="search" class="input input-bordered w-full sm:max-w-sm" placeholder="{{ __('Search user name or email...') }}" />

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('User') }}</th>
                            <th>{{ __('Cendol Limit') }}</th>
                            <th>{{ __('Bata Limit') }}</th>
                            <th>{{ __('Active') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($limits as $limit)
                            <tr wire:key="user-weekly-limit-{{ $limit->id }}">
                                <td>
                                    <div class="font-medium">{{ $limit->user?->name ?? '-' }}</div>
                                    <div class="text-xs opacity-70">{{ $limit->user?->email }}</div>
                                </td>
                                <td>{{ $limit->cendol_limit_per_week }}</td>
                                <td>{{ $limit->bata_limit_per_week }}</td>
                                <td><span class="badge {{ $limit->is_active ? 'badge-success' : 'badge-ghost' }}">{{ $limit->is_active ? __('Active') : __('Inactive') }}</span></td>
                                <td>{{ $limit->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.user-weekly-limits.edit', $limit) }}" class="btn btn-ghost btn-sm" wire:navigate>{{ __('Edit') }}</a>
                                        <button type="button" class="btn btn-ghost btn-sm text-error" wire:click="delete({{ $limit->id }})" wire:confirm="{{ __('Are you sure you want to delete this weekly limit?') }}">{{ __('Delete') }}</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center opacity-70">{{ __('No limits found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $limits->links() }}</div>
        </div>
    </div>
</div>
