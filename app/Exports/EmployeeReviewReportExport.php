<?php

namespace App\Exports;

use App\Models\User;
use App\Services\DashboardVisibilityService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EmployeeReviewReportExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly User $user,
        private readonly ?string $startDate = null,
        private readonly ?string $endDate = null,
    ) {}

    public function collection(): Collection
    {
        $visibility = app(DashboardVisibilityService::class);

        return User::query()
            ->select('users.*')
            ->join('review_summaries', 'users.id', '=', 'review_summaries.reviewee_id')
            ->tap(fn ($query) => $visibility->applyVisibleEmployees($query, $this->user, 'users.id'))
            ->when($this->startDate, fn ($query) => $query->where('review_summaries.updated_at', '>=', Carbon::parse($this->startDate)->startOfDay()))
            ->when($this->endDate, fn ($query) => $query->where('review_summaries.updated_at', '<=', Carbon::parse($this->endDate)->endOfDay()))
            ->addSelect([
                'review_summaries.self_score',
                'review_summaries.manager_score',
                'review_summaries.peer_score',
                'review_summaries.subordinate_score',
                'review_summaries.final_score',
                'review_summaries.updated_at as last_reviewed_at',
            ])
            ->with(['position.department'])
            ->orderByDesc('review_summaries.updated_at')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Nama Karyawan',
            'Email',
            'Departemen',
            'Self Score',
            'Manager Score',
            'Peer Score',
            'Subordinate Score',
            'Final Weighted Score',
            'Tanggal Penilaian Terakhir',
        ];
    }

    public function map($employee): array
    {
        return [
            $employee->name,
            $employee->email,
            $employee->position?->department?->name ?? '-',
            $employee->self_score !== null ? number_format((float) $employee->self_score, 2) : '-',
            $employee->manager_score !== null ? number_format((float) $employee->manager_score, 2) : '-',
            $employee->peer_score !== null ? number_format((float) $employee->peer_score, 2) : '-',
            $employee->subordinate_score !== null ? number_format((float) $employee->subordinate_score, 2) : '-',
            $employee->final_score !== null ? number_format((float) $employee->final_score, 2) : '-',
            $employee->last_reviewed_at ? Carbon::parse($employee->last_reviewed_at)->format('Y-m-d H:i:s') : '-',
        ];
    }
}
