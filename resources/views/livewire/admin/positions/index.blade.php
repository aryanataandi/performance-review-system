<?php

use App\Models\Position;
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
        $position = Position::withCount('users')->findOrFail($id);

        if ($position->users_count > 0) {
            session()->flash('error', 'Position cannot be deleted because it is still assigned to users.');

            return;
        }

        $position->delete();

        session()->flash('success', 'Position deleted successfully.');
    }

    public function with(): array
    {
        return [
            'positions' => Position::query()
                ->with('department')
                ->withCount('users')
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6" x-data="{ deleteModalOpen: false, deleteId: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Positions') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage position and job title master data.') }}</p>
        </div>

        <a href="{{ route('admin.positions.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add Position') }}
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
                placeholder="{{ __('Search position name...') }}"
            />

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Position Name') }}</th>
                            <th>{{ __('Department') }}</th>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Users') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($positions as $position)
                            <tr wire:key="position-{{ $position->id }}">
                                <td class="font-medium">{{ $position->name }}</td>
                                <td>{{ $position->department->name }}</td>
                                <td class="max-w-md truncate">{{ $position->description ?: '-' }}</td>
                                <td>
                                    <span class="badge badge-ghost">{{ $position->users_count }}</span>
                                </td>
                                <td>{{ $position->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.positions.edit', $position) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-error"
                                            @click="deleteId = {{ $position->id }}; deleteModalOpen = true"
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center opacity-70">
                                    {{ __('No positions found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $positions->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Hapus -->
    <dialog class="modal" :class="deleteModalOpen ? 'modal-open' : ''">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-error">{{ __('Confirm Deletion') }}</h3>
            <p class="py-4">{{ __('Are you sure you want to delete this position? This action cannot be undone.') }}</p>
            <div class="modal-action">
                <button type="button" class="btn" @click="deleteModalOpen = false">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-error" @click="$wire.delete(deleteId); deleteModalOpen = false">{{ __('Yes, Delete') }}</button>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button type="button" @click="deleteModalOpen = false">close</button>
        </form>
    </dialog>
</div>
