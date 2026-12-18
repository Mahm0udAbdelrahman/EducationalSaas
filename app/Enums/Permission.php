<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Abilities an owner can grant to teachers and assistants. Owners implicitly hold all of them.
 *
 * Every new module adds the permissions it needs here.
 */
enum Permission: string implements HasDescription, HasLabel
{
    case ManageStudents = 'manage_students';
    case ManageGroups = 'manage_groups';
    case ManageAcademics = 'manage_academics';
    case TakeAttendance = 'take_attendance';
    case ManageExams = 'manage_exams';
    case ManageCourses = 'manage_courses';
    case CollectPayments = 'collect_payments';
    case ManageFinances = 'manage_finances';
    case ManageStaff = 'manage_staff';
    case ManageSettings = 'manage_settings';

    public function getLabel(): string
    {
        return match ($this) {
            self::ManageStudents => __('Manage students'),
            self::ManageGroups => __('Manage groups'),
            self::ManageAcademics => __('Manage academic settings'),
            self::TakeAttendance => __('Take attendance'),
            self::ManageExams => __('Manage exams'),
            self::ManageCourses => __('Manage online courses'),
            self::CollectPayments => __('Collect payments'),
            self::ManageFinances => __('Manage finances'),
            self::ManageStaff => __('Manage staff'),
            self::ManageSettings => __('Manage platform settings'),
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::ManageStudents => __('Register students and link them to their guardians.'),
            self::ManageGroups => __('Create groups, set their schedules and enroll students.'),
            self::ManageAcademics => __('Manage stages, subjects and rooms.'),
            self::TakeAttendance => __('Check students in at the door and keep session attendance sheets.'),
            self::ManageExams => __('Create exams, enter grades and send them to parents.'),
            self::ManageCourses => __('Create online courses and upload their videos.'),
            self::CollectPayments => __('Receive money from students and print receipts.'),
            self::ManageFinances => __('Generate fees, set discounts, void receipts, issue wallet recharge codes and see revenue reports.'),
            self::ManageStaff => __('Add, edit and remove teachers and assistants.'),
            self::ManageSettings => __('Change the platform name, logo and colors.'),
        };
    }
}
