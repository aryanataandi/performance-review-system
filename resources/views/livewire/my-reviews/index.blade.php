<?php

use App\Models\ReviewAssignment;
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

    public function with(): array
    {
        return [
            'assignments' => ReviewAssignment::query()
                ->with(['reviewee.position.department', 'reviewPeriod'])
                ->where('reviewer_id', auth()->id())
                ->whereIn('status', [ReviewAssignment::STATUS_ACTIVE, ReviewAssignment::STATUS_COMPLETED])
                ->when($this->search !== '', function ($query) {
                    $query->whereHas('reviewee', function ($q) {
                        $q->where('name', 'like', '%' . $this->search . '%');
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
            <h1 class="text-2xl font-semibold">{{ __('My Review Assignments') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('List of colleagues you need to assess for the current performance periods.') }}</p>
        </div>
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
                    placeholder="{{ __('Search colleague name...') }}"
                />
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Colleague (Reviewee)') }}</th>
                            <th>{{ __('Position / Department') }}</th>
                            <th>{{ __('Relationship') }}</th>
                            <th>{{ __('Review Period') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignments as $assignment)
                            <tr wire:key="assignment-{{ $assignment->id }}">
                                <td>
                                    <div class="font-medium text-base-content">{{ $assignment->reviewee->name }}</div>
                                    <div class="text-xs opacity-60">{{ $assignment->reviewee->email }}</div>
                                </td>
                                <td>
                                    @if ($assignment->reviewee->position)
                                        <div>{{ $assignment->reviewee->position->name }}</div>
                                        <div class="text-xs opacity-60">{{ $assignment->reviewee->position->department->name }}</div>
                                    @else
                                        <span class="text-xs opacity-40">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-outline capitalize">{{ $assignment->relation }}</span>
                                </td>
                                <td>
                                    <div class="font-medium">{{ $assignment->reviewPeriod->name }}</div>
                                    <div class="text-xs opacity-60">
                                        {{ $assignment->reviewPeriod->start_date->format('d M Y') }} - {{ $assignment->reviewPeriod->end_date->format('d M Y') }}
                                    </div>
                                </td>
                                <td>
                                    @if ($assignment->status === \App\Models\ReviewAssignment::STATUS_COMPLETED)
                                        <span class="badge badge-success text-white">{{ __('Completed') }}</span>
                                    @elseif ($assignment->status === \App\Models\ReviewAssignment::STATUS_ACTIVE)
                                        <span class="badge badge-warning text-warning-content">{{ __('Pending') }}</span>
                                    @else
                                        <span class="badge badge-ghost capitalize">{{ $assignment->status }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        @if ($assignment->status === \App\Models\ReviewAssignment::STATUS_ACTIVE)
                                            <a href="{{ route('my-reviews.assess', $assignment) }}" class="btn btn-primary btn-sm" wire:navigate>
                                                {{ __('Assess Now') }}
                                            </a>
                                        @else
                                            <button class="btn btn-sm btn-disabled" disabled>
                                                {{ __('Done') }}
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center opacity-70">
                                    {{ __('No review assignments found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $assignments->links() }}
            </div>
        </div>
    </div>
</div>
