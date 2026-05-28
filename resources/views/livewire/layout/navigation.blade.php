<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<aside class="flex min-h-full w-72 flex-col border-r border-base-300 bg-base-100">
    <div class="flex h-16 items-center gap-3 border-b border-base-300 px-4">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" wire:navigate>
            @php
                $logo = \App\Models\Setting::getVal('app_logo');
            @endphp
            @if ($logo)
                <img src="{{ asset('storage/' . $logo) }}" alt="Logo" class="h-9 w-9 shrink-0 object-contain">
            @else
                <x-application-logo class="h-9 w-9 shrink-0 text-primary" />
            @endif
            <span class="truncate text-sm font-semibold leading-tight">
                {{ \App\Models\Setting::getVal('app_name', config('app.name', 'Laravel')) }}
            </span>
        </a>
    </div>

    <div class="flex-1 overflow-y-auto p-4">
        <ul class="menu gap-1 rounded-box p-0">
            <li class="menu-title">
                <span>{{ __('Menu') }}</span>
            </li>
            <li>
                <a href="{{ route('dashboard') }}"
                   class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"
                   wire:navigate>
                    <i data-lucide="layout-dashboard" class="h-5 w-5" aria-hidden="true"></i>
                    {{ __('Dashboard') }}
                </a>
            </li>
            <li>
                <a href="{{ route('profile') }}"
                   class="{{ request()->routeIs('profile') ? 'active' : '' }}"
                   wire:navigate>
                    <i data-lucide="user-round" class="h-5 w-5" aria-hidden="true"></i>
                    {{ __('Profile') }}
                </a>
            </li>
            <li>
                <a href="{{ route('my-reviews.index') }}"
                   class="{{ request()->routeIs('my-reviews.*') ? 'active' : '' }}"
                   wire:navigate>
                    <i data-lucide="clipboard-check" class="h-5 w-5" aria-hidden="true"></i>
                    {{ __('My Reviews') }}
                </a>
            </li>
            <li>
                <a href="{{ route('cendols.index') }}"
                   class="{{ request()->routeIs('cendols.*') ? 'active' : '' }}"
                   wire:navigate>
                    <i data-lucide="cup-soda" class="h-5 w-5" aria-hidden="true"></i>
                    {{ __('Beri Cendol') }}
                </a>
            </li>
            <li>
                <a href="{{ route('bata-reports.index') }}"
                   class="{{ request()->routeIs('bata-reports.*') ? 'active' : '' }}"
                   wire:navigate>
                    <i data-lucide="cuboid" class="h-5 w-5" aria-hidden="true"></i>
                    {{ __('Beri Bata') }}
                </a>
            </li>

            @canany(['manage users', 'manage departments', 'manage positions'])
                <li class="menu-title">
                    <span>{{ __('Master Data') }}</span>
                </li>

                @can('manage users')
                    <li>
                        <a href="{{ route('admin.users.index') }}"
                           class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="users-round" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Users') }}
                        </a>
                    </li>
                @endcan

                @can('manage departments')
                    <li>
                        <a href="{{ route('admin.departments.index') }}"
                           class="{{ request()->routeIs('admin.departments.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="building-2" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Departments') }}
                        </a>
                    </li>
                @endcan

                @can('manage positions')
                    <li>
                        <a href="{{ route('admin.positions.index') }}"
                           class="{{ request()->routeIs('admin.positions.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="briefcase-business" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Positions') }}
                        </a>
                    </li>
                @endcan
            @endcanany
            @canany(['manage review periods', 'manage competencies', 'manage questions', 'manage review assignments', 'manage review relation weights', 'manage cendol bata limits', 'manage bata reports'])
                <li class="menu-title">
                    <span>{{ __('Review') }}</span>
                </li>
                @can('manage review periods')
                    <li>
                        <a href="{{ route('admin.review-periods.index') }}"
                           class="{{ request()->routeIs('admin.review-periods.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="calendar-days" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Review Periods') }}
                        </a>
                    </li>
                @endcan

                @can('manage competencies')
                    <li>
                        <a href="{{ route('admin.competencies.index') }}"
                           class="{{ request()->routeIs('admin.competencies.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="star" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Competencies') }}
                        </a>
                    </li>
                @endcan

                @can('manage questions')
                    <li>
                        <a href="{{ route('admin.questions.index') }}"
                           class="{{ request()->routeIs('admin.questions.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="message-square-text" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Questions') }}
                        </a>
                    </li>
                @endcan

                @can('manage review assignments')
                    <li>
                        <a href="{{ route('admin.review-assignments.index') }}"
                           class="{{ request()->routeIs('admin.review-assignments.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="network" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Review Assignments') }}
                        </a>
                    </li>
                @endcan

                @can('manage review relation weights')
                    <li>
                        <a href="{{ route('admin.review-relation-weights.index') }}"
                           class="{{ request()->routeIs('admin.review-relation-weights.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="percent" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Relation Weights') }}
                        </a>
                    </li>
                @endcan

                @can('manage cendol bata limits')
                    <li>
                        <a href="{{ route('admin.user-weekly-limits.index') }}"
                           class="{{ request()->routeIs('admin.user-weekly-limits.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="sliders-horizontal" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Cendol/Bata Limits') }}
                        </a>
                    </li>
                @endcan

                @can('manage bata reports')
                    <li>
                        <a href="{{ route('admin.bata-reports.index') }}"
                           class="{{ request()->routeIs('admin.bata-reports.*') ? 'active' : '' }}"
                           wire:navigate>
                            <i data-lucide="triangle-alert" class="h-5 w-5" aria-hidden="true"></i>
                            {{ __('Bata Reports') }}
                        </a>
                    </li>
                @endcan
            @endcanany

            @can('manage settings')
                <li class="menu-title">
                    <span>{{ __('System') }}</span>
                </li>
                <li>
                    <a href="{{ route('admin.settings.index') }}"
                       class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"
                       wire:navigate>
                        <i data-lucide="cog" class="h-5 w-5" aria-hidden="true"></i>
                        {{ __('Settings') }}
                    </a>
                </li>
            @endcan
            <li>
                <button type="button" wire:click="logout" class="text-error">
                    <i data-lucide="log-out" class="h-5 w-5" aria-hidden="true"></i>
                    {{ __('Log Out') }}
                </button>
            </li>
        </ul>
    </div>

    <div class="border-t border-base-300 p-4">
        <div class="flex min-w-0 items-center gap-3 rounded-box bg-base-200 p-3">
            <div class="avatar placeholder">
                <div class="w-10 rounded-full bg-primary text-primary-content">
                    <span>{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                </div>
            </div>
            <div class="min-w-0">
                <div class="truncate text-sm font-medium" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="truncate text-xs opacity-70">{{ auth()->user()->email }}</div>
            </div>
        </div>
    </div>
</aside>
