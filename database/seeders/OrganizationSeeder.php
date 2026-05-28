<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Support\DummyPassword;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $positions = collect();

        $positionsByDepartment = [
            'Engineering' => ['Engineering Manager', 'Backend Engineer', 'Frontend Engineer', 'QA Engineer'],
            'Product' => ['Product Manager', 'Product Designer', 'Business Analyst', 'Product Operations'],
            'Sales' => ['Sales Manager', 'Account Executive', 'Sales Development Representative', 'Customer Success Specialist'],
            'Human Resources' => ['HR Manager', 'Recruiter', 'People Operations Specialist', 'Learning Specialist'],
            'Finance' => ['Finance Manager', 'Accountant', 'Financial Analyst', 'Payroll Specialist'],
            'Maintenance' => ['Maintenance Manager', 'Senior Maintenance Programmer', 'Junior Maintenance Programmer'],
        ];

        foreach ($positionsByDepartment as $departmentName => $positionNames) {
            $department = Department::create([
                'name' => $departmentName,
                'description' => fake()->sentence(),
            ]);

            foreach ($positionNames as $positionName) {
                $positions->push(Position::create([
                    'department_id' => $department->id,
                    'name' => $positionName,
                    'description' => fake()->sentence(),
                ]));
            }
        }

        $this->createManualUsers($positions);
        $this->createFakerUsers($positions);
    }

    private function createManualUsers(Collection $positions): void
    {
        $manualUsers = [
            ['name' => 'Manager Engineering', 'username' => 'manager_engineering', 'email' => 'manager.engineering@example.com', 'role' => 'manager', 'position' => 'Engineering Manager'],
            ['name' => 'Manager Product', 'username' => 'manager_product', 'email' => 'manager.product@example.com', 'role' => 'manager', 'position' => 'Product Manager'],
            ['name' => 'Manager Sales', 'username' => 'manager_sales', 'email' => 'manager.sales@example.com', 'role' => 'manager', 'position' => 'Sales Manager'],
            ['name' => 'Manager HR', 'username' => 'manager_hr', 'email' => 'manager.hr@example.com', 'role' => 'manager', 'position' => 'HR Manager'],
            ['name' => 'Manager Finance', 'username' => 'manager_finance', 'email' => 'manager.finance@example.com', 'role' => 'manager', 'position' => 'Finance Manager'],
            ['name' => 'Employee One', 'username' => 'employee_one', 'email' => 'employee.one@example.com', 'role' => 'employee', 'position' => 'Backend Engineer'],
            ['name' => 'Employee Two', 'username' => 'employee_two', 'email' => 'employee.two@example.com', 'role' => 'employee', 'position' => 'Frontend Engineer'],
            ['name' => 'Employee Three', 'username' => 'employee_three', 'email' => 'employee.three@example.com', 'role' => 'employee', 'position' => 'Product Designer'],
            ['name' => 'Kunto', 'username' => 'kunto', 'email' => 'kunto@medify.id', 'role' => 'manager', 'position' => 'Maintenance Manager', 'password' => DummyPassword::value()],
            ['name' => 'Yayak', 'username' => 'yayak', 'email' => 'yayak@medify.id', 'role' => 'employee', 'position' => 'Senior Maintenance Programmer', 'password' => DummyPassword::value()],
            ['name' => 'Fahmy', 'username' => 'fahmy', 'email' => 'fahmy@medify.id', 'role' => 'employee', 'position' => 'Senior Maintenance Programmer', 'password' => DummyPassword::value()],
            ['name' => 'Edo', 'username' => 'edo', 'email' => 'edo@medify.id', 'role' => 'employee', 'position' => 'Junior Maintenance Programmer', 'password' => DummyPassword::value()],
            ['name' => 'Bintang', 'username' => 'bintang', 'email' => 'bintang@medify.id', 'role' => 'employee', 'position' => 'Junior Maintenance Programmer', 'password' => DummyPassword::value()],
            ['name' => 'Aziiz', 'username' => 'aziiz', 'email' => 'aziiz@medify.id', 'role' => 'employee', 'position' => 'Junior Maintenance Programmer', 'password' => DummyPassword::value()],
        ];

        foreach ($manualUsers as $manualUser) {
            $user = User::create([
                'name' => $manualUser['name'],
                'username' => $manualUser['username'],
                'position_id' => $positions->firstWhere('name', $manualUser['position'])->id,
                'email' => $manualUser['email'],
                'email_verified_at' => now(),
                'password' => Hash::make($manualUser['password'] ?? 'password'),
            ]);

            $user->assignRole($manualUser['role']);
        }
    }

    private function createFakerUsers(Collection $positions): void
    {
        for ($index = 1; $index <= 90; $index++) {
            $role = $index <= 15 ? 'manager' : 'employee';
            $positionPool = $role === 'manager'
                ? $positions->filter(fn (Position $position) => str_contains($position->name, 'Manager'))
                : $positions->reject(fn (Position $position) => str_contains($position->name, 'Manager'));

            $user = User::factory()->create([
                'position_id' => $positionPool->isNotEmpty() ? $positionPool->random()->id : $positions->random()->id,
                'password' => Hash::make('password'),
            ]);

            $user->assignRole($role);
        }
    }
}
