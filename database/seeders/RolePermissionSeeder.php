<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RolePermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const array MODELS = [
        'User',
        'Role',
        'TrainingProgram',
        'Holiday',
        'Facility',
        'Cohort',
        'Course',
        'Topic',
        'SubTopic',
        'LearningMaterial',
        'TrainingSchedule',
        'PracticeSubmission',
        'Quiz',
        'QuizAttempt',
        'FinalExam',
        'FinalExamAttempt',
        'CourseGrade',
        'CohortAnnouncement',
        'SessionAttendance',
        'TarunaDocumentChecklist',
        'SystemSetting',
    ];

    /**
     * @var list<string>
     */
    private const array ACTIONS = [
        'ViewAny',
        'View',
        'Create',
        'Update',
        'Delete',
        'DeleteAny',
    ];

    /**
     * @var list<string>
     */
    private const array CUSTOM_PERMISSIONS = [
        'import_kalender_diklat',
        'override_jadwal_unlock',
        'nilai_praktik_dan_esai',
        'lihat_audit_log',
        'kelola_pengaturan_sistem',
        'View:ImportKalenderDiklatPage',
        'View:ManageSystemSettingsPage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = [];

        foreach (self::MODELS as $model) {
            foreach (self::ACTIONS as $action) {
                $name = "{$action}:{$model}";
                Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]);
                $allPermissions[] = $name;
            }
        }

        foreach (self::CUSTOM_PERMISSIONS as $custom) {
            Permission::query()->firstOrCreate([
                'name' => $custom,
                'guard_name' => 'web',
            ]);
            $allPermissions[] = $custom;
        }

        $superadmin = Role::query()->firstOrCreate(['name' => UserRole::Superadmin->value, 'guard_name' => 'web']);
        $adminAkademik = Role::query()->firstOrCreate(['name' => UserRole::AdminAkademik->value, 'guard_name' => 'web']);
        $dosen = Role::query()->firstOrCreate(['name' => UserRole::Dosen->value, 'guard_name' => 'web']);
        $taruna = Role::query()->firstOrCreate(['name' => UserRole::Taruna->value, 'guard_name' => 'web']);

        $superadmin->syncPermissions($allPermissions);

        $adminAkademik->syncPermissions([
            'ViewAny:User', 'View:User',
            'ViewAny:TrainingProgram', 'View:TrainingProgram',
            'ViewAny:Holiday', 'View:Holiday',
            'ViewAny:Facility', 'View:Facility',
            'ViewAny:Cohort', 'View:Cohort', 'Create:Cohort', 'Update:Cohort', 'Delete:Cohort', 'DeleteAny:Cohort',
            'ViewAny:Course', 'View:Course', 'Create:Course', 'Update:Course', 'Delete:Course', 'DeleteAny:Course',
            'ViewAny:Topic', 'View:Topic', 'Create:Topic', 'Update:Topic', 'Delete:Topic', 'DeleteAny:Topic',
            'ViewAny:SubTopic', 'View:SubTopic', 'Create:SubTopic', 'Update:SubTopic', 'Delete:SubTopic', 'DeleteAny:SubTopic',
            'ViewAny:LearningMaterial', 'View:LearningMaterial',
            'ViewAny:TrainingSchedule', 'View:TrainingSchedule', 'Create:TrainingSchedule', 'Update:TrainingSchedule', 'Delete:TrainingSchedule', 'DeleteAny:TrainingSchedule',
            'ViewAny:PracticeSubmission', 'View:PracticeSubmission',
            'ViewAny:Quiz', 'View:Quiz',
            'ViewAny:QuizAttempt', 'View:QuizAttempt',
            'ViewAny:FinalExam', 'View:FinalExam',
            'ViewAny:FinalExamAttempt', 'View:FinalExamAttempt',
            'ViewAny:CourseGrade', 'View:CourseGrade',
            'ViewAny:CohortAnnouncement', 'View:CohortAnnouncement', 'Create:CohortAnnouncement', 'Update:CohortAnnouncement', 'Delete:CohortAnnouncement', 'DeleteAny:CohortAnnouncement',
            'ViewAny:SessionAttendance', 'View:SessionAttendance', 'Create:SessionAttendance', 'Update:SessionAttendance', 'Delete:SessionAttendance', 'DeleteAny:SessionAttendance',
            'ViewAny:TarunaDocumentChecklist', 'View:TarunaDocumentChecklist', 'Create:TarunaDocumentChecklist', 'Update:TarunaDocumentChecklist', 'Delete:TarunaDocumentChecklist', 'DeleteAny:TarunaDocumentChecklist',
            'import_kalender_diklat',
            'override_jadwal_unlock',
            'kelola_pengaturan_sistem',
            'View:ImportKalenderDiklatPage',
            'View:ManageSystemSettingsPage',
        ]);

        $dosen->syncPermissions([
            'ViewAny:Course', 'View:Course',
            'ViewAny:LearningMaterial', 'View:LearningMaterial', 'Create:LearningMaterial', 'Update:LearningMaterial', 'Delete:LearningMaterial',
            'ViewAny:TrainingSchedule', 'View:TrainingSchedule',
            'ViewAny:PracticeSubmission', 'View:PracticeSubmission', 'Update:PracticeSubmission',
            'ViewAny:Quiz', 'View:Quiz', 'Create:Quiz', 'Update:Quiz', 'Delete:Quiz',
            'ViewAny:QuizAttempt', 'View:QuizAttempt', 'Update:QuizAttempt',
            'ViewAny:FinalExam', 'View:FinalExam', 'Create:FinalExam', 'Update:FinalExam', 'Delete:FinalExam',
            'ViewAny:FinalExamAttempt', 'View:FinalExamAttempt', 'Update:FinalExamAttempt',
            'ViewAny:CourseGrade', 'View:CourseGrade',
            'ViewAny:CohortAnnouncement', 'View:CohortAnnouncement',
            'ViewAny:SessionAttendance', 'View:SessionAttendance', 'Create:SessionAttendance', 'Update:SessionAttendance',
            'nilai_praktik_dan_esai',
        ]);

        $taruna->syncPermissions([
            'ViewAny:Cohort', 'View:Cohort',
            'ViewAny:TrainingSchedule', 'View:TrainingSchedule',
            'ViewAny:PracticeSubmission', 'View:PracticeSubmission', 'Create:PracticeSubmission',
            'ViewAny:CourseGrade', 'View:CourseGrade',
            'ViewAny:CohortAnnouncement', 'View:CohortAnnouncement',
            'ViewAny:SessionAttendance', 'View:SessionAttendance',
            'ViewAny:TarunaDocumentChecklist', 'View:TarunaDocumentChecklist',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
