<?php

use App\Models\Department;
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
        $department = Department::withCount('positions')->findOrFail($id);

        if ($department->positions_count > 0) {
            session()->flash('error', 'Department cannot be deleted because it still has positions.');

            return;
        }

        $department->delete();

        session()->flash('success', 'Department deleted successfully.');
    }

    public function with(): array
    {
        return [
            'departments' => Department::query()
                ->withCount('positions')
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6" x-data="{ deleteModalOpen: false, deleteId: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Departments') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage company department master data.') }}</p>
        </div>

        <a href="{{ route('admin.departments.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add Department') }}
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
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <input
                    wire:model.live.debounce.300ms="search"
                    type="search"
                    class="input input-bordered w-full sm:max-w-sm"
                    placeholder="{{ __('Search department name...') }}"
                />
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Positions') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departments as $department)
                            <tr wire:key="department-{{ $department->id }}">
                                <td class="font-medium">{{ $department->name }}</td>
                                <td class="max-w-md truncate">{{ $department->description ?: '-' }}</td>
                                <td>
                                    <span class="badge badge-ghost">{{ $department->positions_count }}</span>
                                </td>
                                <td>{{ $department->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-error"
                                            @click="deleteId = {{ $department->id }}; deleteModalOpen = true"
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center opacity-70">
                                    {{ __('No departments found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $departments->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Hapus -->
    <dialog class="modal" :class="deleteModalOpen ? 'modal-open' : ''">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-error">{{ __('Confirm Deletion') }}</h3>
            <p class="py-4">{{ __('Are you sure you want to delete this department? This action cannot be undone.') }}</p>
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
