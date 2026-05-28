<?php

use App\Models\BataReport;
use App\Models\Cendol;
use App\Models\ReviewAssignment;
use App\Models\ReviewResponse;
use App\Models\ReviewSummary;
use App\Models\User;
use App\Services\DashboardVisibilityService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public string $start_date = '';

    public string $end_date = '';

    public function updatedStartDate(): void
    {
        $this->resetPage();
        $this->dispatchChartsUpdated();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
        $this->dispatchChartsUpdated();
    }

    public function resetFilters(): void
    {
        $this->reset(['start_date', 'end_date']);
        $this->resetPage();
        $this->dispatchChartsUpdated();
    }

    private function startDate(): ?Carbon
    {
        return $this->start_date ? Carbon::parse($this->start_date)->startOfDay() : null;
    }

    private function endDate(): ?Carbon
    {
        return $this->end_date ? Carbon::parse($this->end_date)->endOfDay() : null;
    }

    private function applyDateFilter($query, string $column = 'created_at')
    {
        return $query
            ->when($this->startDate(), fn ($query, Carbon $date) => $query->where($column, '>=', $date))
            ->when($this->endDate(), fn ($query, Carbon $date) => $query->where($column, '<=', $date));
    }

    private function employeeReportQuery()
    {
        $visibility = app(DashboardVisibilityService::class);

        return User::query()
            ->select('users.*')
            ->join('review_summaries', 'users.id', '=', 'review_summaries.reviewee_id')
            ->tap(fn ($query) => $visibility->applyVisibleEmployees($query, auth()->user(), 'users.id'))
            ->when($this->startDate(), fn ($query, Carbon $date) => $query->where('review_summaries.updated_at', '>=', $date))
            ->when($this->endDate(), fn ($query, Carbon $date) => $query->where('review_summaries.updated_at', '<=', $date))
            ->addSelect([
                'review_summaries.self_score',
                'review_summaries.manager_score',
                'review_summaries.peer_score',
                'review_summaries.subordinate_score',
                'review_summaries.final_score as average_review_score',
                'review_summaries.updated_at as last_reviewed_at',
            ])
            ->with(['position.department'])
            ->orderByDesc('review_summaries.updated_at');
    }

    private function summaryCards(): array
    {
        $visibility = app(DashboardVisibilityService::class);
        $user = auth()->user();

        $totalUsers = $visibility->applyVisibleEmployees(User::query(), $user)->count();
        $assignmentQuery = $visibility->applyVisibleEmployees(ReviewAssignment::query(), $user, 'reviewee_id');
        $responseQuery = ReviewResponse::query()
            ->join('review_assignments', 'review_assignments.id', '=', 'review_responses.review_assignment_id')
            ->tap(fn ($query) => $visibility->applyVisibleEmployees($query, $user, 'review_assignments.reviewee_id'));
        $summaryQuery = ReviewSummary::query()
            ->tap(fn ($query) => $visibility->applyVisibleEmployees($query, $user, 'reviewee_id'));

        return [
            'total_users' => $totalUsers,
            'total_assignments' => $this->applyDateFilter($assignmentQuery)->count(),
            'total_responses' => $this->applyDateFilter($responseQuery, 'review_responses.created_at')->count(),
            'average_score' => round((float) $this->applyDateFilter($summaryQuery, 'updated_at')->avg('final_score'), 2),
            'total_cendols' => $this->applyDateFilter(Cendol::query())->count(),
            'total_bata_reports' => $this->applyDateFilter(BataReport::query())->count(),
        ];
    }

    private function employeeScoreChartData(): array
    {
        $employees = $this->employeeReportQuery()
            ->limit(10)
            ->get();

        return [
            'labels' => $employees->pluck('name')->values()->all(),
            'scores' => $employees
                ->pluck('average_review_score')
                ->map(fn ($score) => round((float) $score, 2))
                ->values()
                ->all(),
        ];
    }

    private function cendolBataChartData(): array
    {
        return [
            'labels' => ['Cendol', 'Bata'],
            'values' => [
                $this->applyDateFilter(Cendol::query())->count(),
                $this->applyDateFilter(BataReport::query())->count(),
            ],
        ];
    }

    private function chartPayload(): array
    {
        $canViewCendolBata = app(DashboardVisibilityService::class)->canViewCendolBata(auth()->user());

        return [
            'employeeScoreChart' => $this->employeeScoreChartData(),
            'cendolBataChart' => $canViewCendolBata ? $this->cendolBataChartData() : ['labels' => [], 'values' => []],
        ];
    }

    private function dispatchChartsUpdated(): void
    {
        $this->dispatch('dashboard-charts-updated', payload: $this->chartPayload());
    }

    public function with(): array
    {
        return [
            'summaryCards' => $this->summaryCards(),
            'employeeReports' => $this->employeeReportQuery()->paginate(10),
            'canViewCendolBata' => app(DashboardVisibilityService::class)->canViewCendolBata(auth()->user()),
            ...$this->chartPayload(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Dashboard') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ $canViewCendolBata ? __('Ringkasan penilaian 360 derajat, Cendol, dan Bata.') : __('Ringkasan penilaian 360 derajat.') }}</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto_auto]">
            <label class="form-control">
                <span class="label-text mb-1">{{ __('Start Date') }}</span>
                <input type="date" wire:model.live="start_date" class="input input-bordered w-full" />
            </label>
            <label class="form-control">
                <span class="label-text mb-1">{{ __('End Date') }}</span>
                <input type="date" wire:model.live="end_date" class="input input-bordered w-full" />
            </label>
            <div class="flex items-end">
                <button type="button" wire:click="resetFilters" class="btn btn-outline w-full">
                    {{ __('Reset') }}
                </button>
            </div>
            <div class="flex items-end">
                <a
                    href="{{ route('dashboard.export', ['start_date' => $start_date, 'end_date' => $end_date]) }}"
                    class="btn btn-success w-full"
                >
                    {{ __('Export Excel') }}
                </a>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 {{ $canViewCendolBata ? 'xl:grid-cols-6' : 'xl:grid-cols-4' }}">
        <div class="rounded-lg bg-primary p-4 text-primary-content shadow-sm">
            <div class="text-sm opacity-80">{{ __('Employees') }}</div>
            <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($summaryCards['total_users']) }}</div>
        </div>
        <div class="rounded-lg bg-info p-4 text-info-content shadow-sm">
            <div class="text-sm opacity-80">{{ __('Assignments') }}</div>
            <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($summaryCards['total_assignments']) }}</div>
        </div>
        <div class="rounded-lg bg-success p-4 text-success-content shadow-sm">
            <div class="text-sm opacity-80">{{ __('Responses') }}</div>
            <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($summaryCards['total_responses']) }}</div>
        </div>
        <div class="rounded-lg bg-secondary p-4 text-secondary-content shadow-sm">
            <div class="text-sm opacity-80">{{ __('Average Score') }}</div>
            <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($summaryCards['average_score'], 2) }}</div>
        </div>
        @if ($canViewCendolBata)
            <div class="rounded-lg bg-warning p-4 text-warning-content shadow-sm">
                <div class="text-sm opacity-80">{{ __('Cendol') }}</div>
                <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($summaryCards['total_cendols']) }}</div>
            </div>
            <div class="rounded-lg bg-error p-4 text-error-content shadow-sm">
                <div class="text-sm opacity-80">{{ __('Bata') }}</div>
                <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($summaryCards['total_bata_reports']) }}</div>
            </div>
        @endif
    </div>

    <div class="grid gap-4 {{ $canViewCendolBata ? 'xl:grid-cols-3' : '' }}">
        <div class="card border border-base-300 bg-base-100 shadow-sm {{ $canViewCendolBata ? 'xl:col-span-2' : '' }}">
            <div class="card-body">
                <div>
                    <h2 class="card-title text-base">{{ __('Final Weighted Score by Employee') }}</h2>
                    <p class="text-sm opacity-70">{{ __('Top 10 employees based on selected date range.') }}</p>
                </div>
                <div class="h-80" wire:ignore>
                    <canvas id="employeeScoreChart" class="h-full w-full"></canvas>
                </div>
            </div>
        </div>

        @if ($canViewCendolBata)
            <div class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body">
                    <div>
                        <h2 class="card-title text-base">{{ __('Cendol vs Bata') }}</h2>
                        <p class="text-sm opacity-70">{{ __('Recognition and report volume.') }}</p>
                    </div>
                    <div class="h-80" wire:ignore>
                        <canvas id="cendolBataChart" class="h-full w-full"></canvas>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="card border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body gap-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="card-title text-base">{{ __('Employee 360 Review Report') }}</h2>
                    <p class="text-sm opacity-70">{{ __('Relation scores, weighted final score, and last calculation date for each employee.') }}</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Employee') }}</th>
                            <th>{{ __('Department') }}</th>
                            <th>{{ __('Self') }}</th>
                            <th>{{ __('Manager') }}</th>
                            <th>{{ __('Peer') }}</th>
                            <th>{{ __('Subordinate') }}</th>
                            <th>{{ __('Final Score') }}</th>
                            <th>{{ __('Last Review Date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employeeReports as $employee)
                            <tr wire:key="employee-report-{{ $employee->id }}">
                                <td>
                                    <div class="font-medium">{{ $employee->name }}</div>
                                    <div class="text-xs opacity-70">{{ $employee->email }}</div>
                                </td>
                                <td>{{ $employee->position?->department?->name ?? '-' }}</td>
                                <td>
                                    {{ $employee->self_score !== null ? number_format((float) $employee->self_score, 2) : '-' }}
                                </td>
                                <td>
                                    {{ $employee->manager_score !== null ? number_format((float) $employee->manager_score, 2) : '-' }}
                                </td>
                                <td>
                                    {{ $employee->peer_score !== null ? number_format((float) $employee->peer_score, 2) : '-' }}
                                </td>
                                <td>
                                    {{ $employee->subordinate_score !== null ? number_format((float) $employee->subordinate_score, 2) : '-' }}
                                </td>
                                <td>
                                    <span class="badge badge-primary">{{ $employee->average_review_score !== null ? number_format((float) $employee->average_review_score, 2) : '-' }}</span>
                                </td>
                                <td>
                                    {{ $employee->last_reviewed_at ? Carbon::parse($employee->last_reviewed_at)->format('d M Y') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center opacity-70">
                                    {{ __('No review report data found for the selected date range.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $employeeReports->links() }}
            </div>
        </div>
    </div>
</div>

@script
<script>
    let employeeScoreChart;
    let cendolBataChart;

    function renderDashboardCharts(employeeData, cendolBataData) {
        const employeeCanvas = document.getElementById('employeeScoreChart');
        const cendolBataCanvas = document.getElementById('cendolBataChart');

        if (!window.Chart) {
            return;
        }

        if (employeeScoreChart) {
            employeeScoreChart.destroy();
        }

        if (cendolBataChart) {
            cendolBataChart.destroy();
        }

        if (employeeCanvas) {
            employeeScoreChart = new Chart(employeeCanvas, {
                type: 'bar',
                data: {
                    labels: employeeData.labels,
                    datasets: [{
                        label: 'Average Score',
                        data: employeeData.scores,
                        backgroundColor: '#60a5fa',
                        borderColor: '#2563eb',
                        borderWidth: 1,
                        borderRadius: 8,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 5,
                        },
                    },
                },
            });
        }

        if (cendolBataCanvas) {
            cendolBataChart = new Chart(cendolBataCanvas, {
                type: 'doughnut',
                data: {
                    labels: cendolBataData.labels,
                    datasets: [{
                        data: cendolBataData.values,
                        backgroundColor: ['#facc15', '#ef4444'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                    },
                },
            });
        }
    }

    renderDashboardCharts(@js($employeeScoreChart), @js($cendolBataChart));

    $wire.on('dashboard-charts-updated', (event) => {
        const data = event.payload ?? event;
        renderDashboardCharts(data.employeeScoreChart, data.cendolBataChart);
    });
</script>
@endscript
