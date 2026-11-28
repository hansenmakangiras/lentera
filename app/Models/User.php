<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\CausesActivity;
use Spatie\Permission\Traits\HasRoles;

final class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use CausesActivity;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value]),
            'dosen' => $this->hasRole(UserRole::Dosen->value),
            'taruna' => $this->hasRole(UserRole::Taruna->value),
            default => false,
        };
    }

    public function getPanelUrl(): string
    {
        if ($this->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value])) {
            return '/admin';
        }

        if ($this->hasRole(UserRole::Dosen->value)) {
            return '/dosen';
        }

        if ($this->hasRole(UserRole::Taruna->value)) {
            return '/taruna';
        }

        return '/';
    }

    /**
     * @return BelongsToMany<Cohort, $this>
     */
    public function enrolledCohorts(): BelongsToMany
    {
        return $this->belongsToMany(Cohort::class, 'cohort_user')
            ->withPivot(['enrolled_at', 'status'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Course, $this>
     */
    public function taughtCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_lecturer')
            ->withTimestamps();
    }

    /**
     * @return HasMany<TrainingSchedule, $this>
     */
    public function teachingSchedules(): HasMany
    {
        return $this->hasMany(TrainingSchedule::class, 'dosen_id');
    }

    /**
     * @return HasMany<PracticeSubmission, $this>
     */
    public function practiceSubmissions(): HasMany
    {
        return $this->hasMany(PracticeSubmission::class, 'user_id');
    }

    /**
     * @return HasMany<QuizAttempt, $this>
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'user_id');
    }

    /**
     * @return HasMany<FinalExamAttempt, $this>
     */
    public function finalExamAttempts(): HasMany
    {
        return $this->hasMany(FinalExamAttempt::class, 'user_id');
    }

    /**
     * @return HasMany<CourseGrade, $this>
     */
    public function courseGrades(): HasMany
    {
        return $this->hasMany(CourseGrade::class, 'user_id');
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /** @phpstan-ignore-next-line */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        /** @phpstan-ignore-next-line */
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(?array $codes): void
    {
        /** @phpstan-ignore-next-line */
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }
}
