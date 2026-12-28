<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard
            [
                'name' => 'View Dashboard',
                'slug' => 'dashboard.view',
                'description' => 'Allows viewing the dashboard.',
            ],

            // Users
            [
                'name' => 'View Users',
                'slug' => 'users.view',
                'description' => 'Allows viewing user accounts.',
            ],
            [
                'name' => 'Create Users',
                'slug' => 'users.create',
                'description' => 'Allows creating user accounts.',
            ],
            [
                'name' => 'Update Users',
                'slug' => 'users.update',
                'description' => 'Allows updating user accounts.',
            ],
            [
                'name' => 'Deactivate Users',
                'slug' => 'users.deactivate',
                'description' => 'Allows deactivating user accounts.',
            ],

            // Roles and Permissions
            [
                'name' => 'View Roles',
                'slug' => 'roles.view',
                'description' => 'Allows viewing system roles.',
            ],
            [
                'name' => 'Manage Roles',
                'slug' => 'roles.manage',
                'description' => 'Allows managing roles and assignments.',
            ],
            [
                'name' => 'View Permissions',
                'slug' => 'permissions.view',
                'description' => 'Allows viewing system permissions.',
            ],
            [
                'name' => 'Manage Permissions',
                'slug' => 'permissions.manage',
                'description' => 'Allows managing system permissions.',
            ],

            // Faculties
            [
                'name' => 'View Faculties',
                'slug' => 'faculties.view',
                'description' => 'Allows viewing faculties.',
            ],
            [
                'name' => 'Manage Faculties',
                'slug' => 'faculties.manage',
                'description' => 'Allows managing faculties.',
            ],

            // Departments
            [
                'name' => 'View Departments',
                'slug' => 'departments.view',
                'description' => 'Allows viewing departments.',
            ],
            [
                'name' => 'Manage Departments',
                'slug' => 'departments.manage',
                'description' => 'Allows managing departments.',
            ],

            // Degree Programs
            [
                'name' => 'View Degree Programs',
                'slug' => 'programs.view',
                'description' => 'Allows viewing degree programs.',
            ],
            [
                'name' => 'Manage Degree Programs',
                'slug' => 'programs.manage',
                'description' => 'Allows managing degree programs.',
            ],

            // Students
            [
                'name' => 'View Students',
                'slug' => 'students.view',
                'description' => 'Allows viewing student records.',
            ],
            [
                'name' => 'Create Students',
                'slug' => 'students.create',
                'description' => 'Allows registering new students.',
            ],
            [
                'name' => 'Update Students',
                'slug' => 'students.update',
                'description' => 'Allows updating student records.',
            ],
            [
                'name' => 'Withdraw Students',
                'slug' => 'students.withdraw',
                'description' => 'Allows processing student withdrawals.',
            ],

            // Lecturers
            [
                'name' => 'View Lecturers',
                'slug' => 'lecturers.view',
                'description' => 'Allows viewing lecturer records.',
            ],
            [
                'name' => 'Manage Lecturers',
                'slug' => 'lecturers.manage',
                'description' => 'Allows managing lecturer records.',
            ],

            // Courses
            [
                'name' => 'View Courses',
                'slug' => 'courses.view',
                'description' => 'Allows viewing courses.',
            ],
            [
                'name' => 'Manage Courses',
                'slug' => 'courses.manage',
                'description' => 'Allows managing courses.',
            ],

            // Course Offerings
            [
                'name' => 'View Course Offerings',
                'slug' => 'course_offerings.view',
                'description' => 'Allows viewing course offerings.',
            ],
            [
                'name' => 'Manage Course Offerings',
                'slug' => 'course_offerings.manage',
                'description' => 'Allows managing course offerings.',
            ],
            [
                'name' => 'Assign Lecturers',
                'slug' => 'course_offerings.assign_lecturer',
                'description' => 'Allows assigning lecturers to course offerings.',
            ],

            // Student Enrollments
            [
                'name' => 'View Enrollments',
                'slug' => 'enrollments.view',
                'description' => 'Allows viewing student enrollments.',
            ],
            [
                'name' => 'Manage Enrollments',
                'slug' => 'enrollments.manage',
                'description' => 'Allows managing student enrollments.',
            ],

            // Attendance
            [
                'name' => 'View Attendance',
                'slug' => 'attendance.view',
                'description' => 'Allows viewing attendance records.',
            ],
            [
                'name' => 'Mark Attendance',
                'slug' => 'attendance.mark',
                'description' => 'Allows marking student attendance.',
            ],

            // Quizzes
            [
                'name' => 'View Quizzes',
                'slug' => 'quizzes.view',
                'description' => 'Allows viewing assigned and published quizzes.',
            ],
            [
                'name' => 'Manage Quizzes',
                'slug' => 'quizzes.manage',
                'description' => 'Allows creating quizzes and grading responses.',
            ],

            // Learning Resources
            [
                'name' => 'View Learning Resources',
                'slug' => 'resources.view',
                'description' => 'Allows viewing learning resources available to the user.',
            ],
            [
                'name' => 'Manage Learning Resources',
                'slug' => 'resources.manage',
                'description' => 'Allows creating learning resources for assigned course offerings.',
            ],

            // Examinations
            [
                'name' => 'View Examinations',
                'slug' => 'examinations.view',
                'description' => 'Allows viewing examinations.',
            ],
            [
                'name' => 'Manage Examinations',
                'slug' => 'examinations.manage',
                'description' => 'Allows managing examinations.',
            ],

            // Results
            [
                'name' => 'View Results',
                'slug' => 'results.view',
                'description' => 'Allows viewing examination results.',
            ],
            [
                'name' => 'Enter Results',
                'slug' => 'results.enter',
                'description' => 'Allows entering examination marks.',
            ],
            [
                'name' => 'Publish Results',
                'slug' => 'results.publish',
                'description' => 'Allows publishing examination results.',
            ],

            // Timetable
            [
                'name' => 'View Timetable',
                'slug' => 'timetable.view',
                'description' => 'Allows viewing timetables.',
            ],
            [
                'name' => 'Manage Timetable',
                'slug' => 'timetable.manage',
                'description' => 'Allows managing timetable entries.',
            ],

            // Finance
            [
                'name' => 'View Finance',
                'slug' => 'finance.view',
                'description' => 'Allows viewing financial records.',
            ],
            [
                'name' => 'Manage Finance',
                'slug' => 'finance.manage',
                'description' => 'Allows managing invoices and fees.',
            ],
            [
                'name' => 'Record Payments',
                'slug' => 'payments.record',
                'description' => 'Allows recording student payments.',
            ],

            // Notifications
            [
                'name' => 'View Notifications',
                'slug' => 'notifications.view',
                'description' => 'Allows viewing notifications.',
            ],
            [
                'name' => 'Manage Notifications',
                'slug' => 'notifications.manage',
                'description' => 'Allows creating and managing notifications.',
            ],

            // Reports
            [
                'name' => 'View Reports',
                'slug' => 'reports.view',
                'description' => 'Allows viewing system reports.',
            ],
            [
                'name' => 'Export Reports',
                'slug' => 'reports.export',
                'description' => 'Allows exporting reports.',
            ],

            // Profile
            [
                'name' => 'View Profile',
                'slug' => 'profile.view',
                'description' => 'Allows viewing personal profile information.',
            ],
            [
                'name' => 'Update Profile',
                'slug' => 'profile.update',
                'description' => 'Allows updating personal profile information.',
            ],
        ];

        $now = now();

        foreach ($permissions as &$permission) {
            $permission['created_at'] = $now;
            $permission['updated_at'] = $now;
        }

        unset($permission);

        DB::table('permissions')->upsert(
            $permissions,
            ['slug'],
            ['name', 'description', 'updated_at']
        );
    }
}
