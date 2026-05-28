<?php

use App\Models\BataReport;
use App\Services\WeeklyUserLimitService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public function with(WeeklyUserLimitService $limitService): array
    {
        $user = auth()->user();

        return [
            'reports' => BataReport::query()
                ->with('reportedUser')
                ->where('reporter_id', $user->id)
                ->latest()
                ->paginate(10),
            'bataUsed' => $limitService->bataUsed($user),
            'bataLimit' => $limitService->bataLimit($user),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Beri Bata') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Report a workplace concern that should be reviewed by administrators.') }}</p>
        </div>

        <div class="flex items-center gap-3">
            <span class="badge badge-outline">{{ __('Used') }}: {{ $bataUsed }}/{{ $bataLimit }}</span>
            <a href="{{ route('bata-reports.create') }}" class="btn btn-primary" wire:navigate>
                {{ __('Create Report') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Reported User') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Created At') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reports as $report)
                            <tr wire:key="bata-report-{{ $report->id }}">
                                <td>{{ $report->reportedUser?->name ?? '-' }}</td>
                                <td><span class="badge badge-outline">{{ str($report->category)->replace('_', ' ')->title() }}</span></td>
                                <td class="max-w-xl truncate">{{ $report->description }}</td>
                                <td><span class="badge badge-ghost">{{ str($report->status)->replace('_', ' ')->title() }}</span></td>
                                <td>{{ $report->created_at->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center opacity-70">{{ __('You have not created any reports yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $reports->links() }}</div>
        </div>
    </div>
</div>
