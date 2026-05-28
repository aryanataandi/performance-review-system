<?php

use App\Exports\EmployeeReviewReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use Maatwebsite\Excel\Facades\Excel;

Route::redirect('/', '/login');

Volt::route('dashboard', 'dashboard.index')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('dashboard/export', function (Request $request) {
    return Excel::download(
        new EmployeeReviewReportExport(
            $request->user(),
            $request->query('start_date'),
            $request->query('end_date'),
        ),
        'employee-review-report.xlsx',
    );
})
    ->middleware(['auth', 'verified'])
    ->name('dashboard.export');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth', 'verified', 'can:manage departments'])
    ->prefix('admin/departments')
    ->name('admin.departments.')
    ->group(function () {
        Volt::route('/', 'admin.departments.index')->name('index');
        Volt::route('/create', 'admin.departments.create')->name('create');
        Volt::route('/{department}/edit', 'admin.departments.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage positions'])
    ->prefix('admin/positions')
    ->name('admin.positions.')
    ->group(function () {
        Volt::route('/', 'admin.positions.index')->name('index');
        Volt::route('/create', 'admin.positions.create')->name('create');
        Volt::route('/{position}/edit', 'admin.positions.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage users'])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->group(function () {
        Volt::route('/', 'admin.users.index')->name('index');
        Volt::route('/create', 'admin.users.create')->name('create');
        Volt::route('/{user}/edit', 'admin.users.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage review periods'])
    ->prefix('admin/review-periods')
    ->name('admin.review-periods.')
    ->group(function () {
        Volt::route('/', 'admin.review-periods.index')->name('index');
        Volt::route('/create', 'admin.review-periods.create')->name('create');
        Volt::route('/{reviewPeriod}/edit', 'admin.review-periods.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage competencies'])
    ->prefix('admin/competencies')
    ->name('admin.competencies.')
    ->group(function () {
        Volt::route('/', 'admin.competencies.index')->name('index');
        Volt::route('/create', 'admin.competencies.create')->name('create');
        Volt::route('/{competency}/edit', 'admin.competencies.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage questions'])
    ->prefix('admin/questions')
    ->name('admin.questions.')
    ->group(function () {
        Volt::route('/', 'admin.questions.index')->name('index');
        Volt::route('/create', 'admin.questions.create')->name('create');
        Volt::route('/{question}/edit', 'admin.questions.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage review assignments'])
    ->prefix('admin/review-assignments')
    ->name('admin.review-assignments.')
    ->group(function () {
        Volt::route('/', 'admin.review-assignments.index')->name('index');
        Volt::route('/create', 'admin.review-assignments.create')->name('create');
        Volt::route('/{reviewAssignment}/edit', 'admin.review-assignments.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage review relation weights'])
    ->prefix('admin/review-relation-weights')
    ->name('admin.review-relation-weights.')
    ->group(function () {
        Volt::route('/', 'admin.review-relation-weights.index')->name('index');
        Volt::route('/create', 'admin.review-relation-weights.create')->name('create');
        Volt::route('/{reviewRelationWeight}/edit', 'admin.review-relation-weights.edit')->name('edit');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('my-reviews')
    ->name('my-reviews.')
    ->group(function () {
        Volt::route('/', 'my-reviews.index')->name('index');
        Volt::route('/{assignment}/assess', 'my-reviews.assess')->name('assess');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('cendols')
    ->name('cendols.')
    ->group(function () {
        Volt::route('/', 'cendols.index')->name('index');
        Volt::route('/create', 'cendols.create')->name('create');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('bata-reports')
    ->name('bata-reports.')
    ->group(function () {
        Volt::route('/', 'bata-reports.index')->name('index');
        Volt::route('/create', 'bata-reports.create')->name('create');
    });

Route::middleware(['auth', 'verified', 'can:manage cendol bata limits'])
    ->prefix('admin/user-weekly-limits')
    ->name('admin.user-weekly-limits.')
    ->group(function () {
        Volt::route('/', 'admin.user-weekly-limits.index')->name('index');
        Volt::route('/create', 'admin.user-weekly-limits.create')->name('create');
        Volt::route('/{userWeeklyLimit}/edit', 'admin.user-weekly-limits.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage bata reports'])
    ->prefix('admin/bata-reports')
    ->name('admin.bata-reports.')
    ->group(function () {
        Volt::route('/', 'admin.bata-reports.index')->name('index');
        Volt::route('/{bataReport}/edit', 'admin.bata-reports.edit')->name('edit');
    });

Route::middleware(['auth', 'verified', 'can:manage settings'])
    ->prefix('admin/settings')
    ->name('admin.settings.')
    ->group(function () {
        Volt::route('/', 'admin.settings.index')->name('index');
    });

require __DIR__.'/auth.php';
