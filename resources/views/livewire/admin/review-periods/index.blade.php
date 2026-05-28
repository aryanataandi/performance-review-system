<?php

use App\Models\ReviewPeriod;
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
        $reviewPeriod = ReviewPeriod::query()->findOrFail($id);
        $reviewPeriod->delete();

        session()->flash('success', 'Review period deleted successfully.');
    }

    public function with(): array
    {
        return [
            'reviewPeriods' => ReviewPeriod::query()
                ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6" x-data="{ deleteModalOpen: false, deleteId: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Review Periods') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Manage 360 degree review cycles.') }}</p>
        </div>

        <a href="{{ route('admin.review-periods.create') }}" class="btn btn-primary" wire:navigate>
            {{ __('Add Review Period') }}
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <input
                wire:model.live.debounce.300ms="search"
                type="search"
                class="input input-bordered w-full sm:max-w-sm"
                placeholder="{{ __('Search review period name...') }}"
            />

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Start Date') }}</th>
                            <th>{{ __('End Date') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reviewPeriods as $reviewPeriod)
                            <tr wire:key="review-period-{{ $reviewPeriod->id }}">
                                <td class="font-medium">{{ $reviewPeriod->name }}</td>
                                <td>{{ $reviewPeriod->start_date->format('d M Y') }}</td>
                                <td>{{ $reviewPeriod->end_date->format('d M Y') }}</td>
                                <td>
                                    <span @class([
                                        'badge',
                                        'badge-neutral' => $reviewPeriod->status === 'draft',
                                        'badge-success' => $reviewPeriod->status === 'active',
                                        'badge-ghost' => $reviewPeriod->status === 'closed',
                                    ])>
                                        {{ ucfirst($reviewPeriod->status) }}
                                    </span>
                                </td>
                                <td>{{ $reviewPeriod->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.review-periods.edit', $reviewPeriod) }}" class="btn btn-ghost btn-sm" wire:navigate>
                                            {{ __('Edit') }}
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-ghost btn-sm text-error"
                                            @click="deleteId = {{ $reviewPeriod->id }}; deleteModalOpen = true"
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center opacity-70">
                                    {{ __('No review periods found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $reviewPeriods->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Hapus -->
    <dialog class="modal" :class="deleteModalOpen ? 'modal-open' : ''">
        <div class="modal-box">
            <h3 class="font-bold text-lg text-error">{{ __('Confirm Deletion') }}</h3>
            <p class="py-4">{{ __('Are you sure you want to delete this review period? This action cannot be undone.') }}</p>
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
