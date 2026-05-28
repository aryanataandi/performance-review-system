<?php

use App\Models\BataReport;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'reports' => BataReport::query()
                ->with(['reporter', 'reportedUser'])
                ->when($this->search !== '', function ($query) {
                    $query->where(function ($query) {
                        $query
                            ->whereHas('reporter', fn ($reporterQuery) => $reporterQuery->where('name', 'like', '%'.$this->search.'%'))
                            ->orWhereHas('reportedUser', fn ($reportedQuery) => $reportedQuery->where('name', 'like', '%'.$this->search.'%'))
                            ->orWhere('category', 'like', '%'.$this->search.'%');
                    });
                })
                ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
                ->latest()
                ->paginate(10),
            'statuses' => BataReport::STATUSES,
        ];
    }
}; ?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Bata Reports') }}</h1>
        <p class="mt-1 text-sm opacity-70">{{ __('Review and update whistleblower reports submitted by users.') }}</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success"><span>{{ session('success') }}</span></div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <input wire:model.live.debounce.300ms="search" type="search" class="input input-bordered w-full" placeholder="{{ __('Search reporter, reported user, or category...') }}" />
                <select wire:model.live="status" class="select select-bordered w-full">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}">{{ str($statusOption)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Reporter') }}</th>
                            <th>{{ __('Reported User') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Created At') }}</th>
                            <th class="text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reports as $report)
                            <tr wire:key="admin-bata-report-{{ $report->id }}">
                                <td>{{ $report->reporter?->name ?? '-' }}</td>
                                <td>{{ $report->reportedUser?->name ?? '-' }}</td>
                                <td><span class="badge badge-outline">{{ str($report->category)->replace('_', ' ')->title() }}</span></td>
                                <td><span class="badge badge-ghost">{{ str($report->status)->replace('_', ' ')->title() }}</span></td>
                                <td>{{ $report->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex justify-end">
                                        <a href="{{ route('admin.bata-reports.edit', $report) }}" class="btn btn-ghost btn-sm" wire:navigate>{{ __('Review') }}</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center opacity-70">{{ __('No reports found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $reports->links() }}</div>
        </div>
    </div>
</div>
