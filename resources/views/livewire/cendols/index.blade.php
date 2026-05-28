<?php

use App\Models\Cendol;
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
            'givenCendols' => Cendol::query()
                ->with('receiver')
                ->where('giver_id', $user->id)
                ->latest()
                ->paginate(10, ['*'], 'givenPage'),
            'receivedCendols' => Cendol::query()
                ->with('giver')
                ->where('receiver_id', $user->id)
                ->latest()
                ->paginate(10, ['*'], 'receivedPage'),
            'cendolUsed' => $limitService->cendolUsed($user),
            'cendolLimit' => $limitService->cendolLimit($user),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ __('Beri Cendol') }}</h1>
            <p class="mt-1 text-sm opacity-70">{{ __('Give appreciation to colleagues who did great work this week.') }}</p>
        </div>

        <div class="flex items-center gap-3">
            <span class="badge badge-outline">{{ __('Used') }}: {{ $cendolUsed }}/{{ $cendolLimit }}</span>
            <a href="{{ route('cendols.create') }}" class="btn btn-primary" wire:navigate>
                {{ __('Give Cendol') }}
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <div>
                    <h2 class="text-lg font-semibold">{{ __('Cendol You Gave') }}</h2>
                    <p class="text-sm opacity-70">{{ __('Recognition you sent to teammates.') }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Receiver') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th>{{ __('Message') }}</th>
                                <th>{{ __('Created At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($givenCendols as $cendol)
                                <tr wire:key="given-cendol-{{ $cendol->id }}">
                                    <td>{{ $cendol->receiver?->name ?? '-' }}</td>
                                    <td><span class="badge badge-outline">{{ str($cendol->category)->replace('_', ' ')->title() }}</span></td>
                                    <td class="max-w-sm truncate">{{ $cendol->message }}</td>
                                    <td>{{ $cendol->created_at->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center opacity-70">{{ __('You have not given any cendol yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $givenCendols->links() }}</div>
            </div>
        </div>

        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <div>
                    <h2 class="text-lg font-semibold">{{ __('Cendol You Received') }}</h2>
                    <p class="text-sm opacity-70">{{ __('Recognition sent to you by teammates.') }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Giver') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th>{{ __('Message') }}</th>
                                <th>{{ __('Created At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($receivedCendols as $cendol)
                                <tr wire:key="received-cendol-{{ $cendol->id }}">
                                    <td>{{ $cendol->giver?->name ?? '-' }}</td>
                                    <td><span class="badge badge-outline">{{ str($cendol->category)->replace('_', ' ')->title() }}</span></td>
                                    <td class="max-w-sm truncate">{{ $cendol->message }}</td>
                                    <td>{{ $cendol->created_at->format('d M Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center opacity-70">{{ __('You have not received any cendol yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $receivedCendols->links() }}</div>
            </div>
        </div>
    </div>
</div>
