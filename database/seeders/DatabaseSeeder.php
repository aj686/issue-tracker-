<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Issue;
use App\Enums\UserRole;
use App\Enums\IssueStatus;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::ADMIN,
        ]);

        $operator = User::create([
            'name' => 'Operator',
            'email' => 'operator@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::OPERATOR,
        ]);

        $mechanic = User::create([
            'name' => 'Ahmad (Mechanic)',
            'email' => 'mechanic@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::MECHANIC,
        ]);

        Issue::create([
            'estate' => 'Klang',
            'issue_date' => now(),
            'type_of_issue' => 'Water leak in bathroom',
            'status' => IssueStatus::PENDING,
            'created_by_id' => $operator->id,
        ]);

        Issue::create([
            'estate' => 'Seremban',
            'issue_date' => now()->subDays(2),
            'type_of_issue' => 'Broken window',
            'status' => IssueStatus::IN_PROGRESS,
            'assigned_mechanic_id' => $mechanic->id,
            'created_by_id' => $operator->id,
            'task_complete_current' => 1,
            'task_complete_total' => 3,
        ]);

        Issue::create([
            'estate' => 'Klang',
            'issue_date' => now()->subDays(5),
            'type_of_issue' => 'Door repair',
            'status' => IssueStatus::COMPLETED,
            'assigned_mechanic_id' => $mechanic->id,
            'created_by_id' => $operator->id,
            'task_complete_current' => 3,
            'task_complete_total' => 3,
        ]);
    }
}
