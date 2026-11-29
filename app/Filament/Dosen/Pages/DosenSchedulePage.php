<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Pages;

use App\Enums\AttendanceStatus;
use App\Models\SessionAttendance;
use App\Models\SystemSetting;
use App\Models\TrainingSchedule;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/**
 * @property-read TrainingSchedule|null $selectedSchedule
 * @property-read Collection<int, User> $activeTarunas
 */
final class DosenSchedulePage extends Page
{
    public ?int $selectedScheduleId = null;

    /**
     * @var array<int, array{status: string, notes: ?string}>
     */
    public array $attendanceData = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Jadwal & Agenda';

    protected static ?string $navigationLabel = 'Jadwal Mengajar (WITA)';

    protected static ?string $title = 'Jadwal Mengajar & Simulator Instruktur';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.dosen.pages.dosen-schedule-page';

    /**
     * @return Collection<int, TrainingSchedule>
     */
    public function getSchedulesProperty(): Collection
    {
        $userId = auth()->id();

        return TrainingSchedule::query()
            ->with(['cohort.trainingProgram', 'cohort.tarunas', 'course', 'subTopic', 'facility', 'attendances'])
            ->where('dosen_id', $userId)
            ->orderBy('waktu_mulai')
            ->get();
    }

    public function getSelectedScheduleProperty(): ?TrainingSchedule
    {
        if ($this->selectedScheduleId === null) {
            return null;
        }

        return TrainingSchedule::query()
            ->with(['cohort.trainingProgram', 'cohort.tarunas', 'course', 'subTopic', 'facility', 'attendances.taruna'])
            ->find($this->selectedScheduleId);
    }

    public function openAttendanceModal(int $scheduleId): void
    {
        if (! SystemSetting::isFeatureEnabled('absensi_sesi_diklat')) {
            Notification::make()
                ->title('Fitur Presensi Dinonaktifkan')
                ->body('Pencatatan presensi sesi diklat saat ini sedang dinonaktifkan di pengaturan sistem.')
                ->warning()
                ->send();

            return;
        }

        $this->selectedScheduleId = $scheduleId;
        $schedule = $this->getSelectedScheduleProperty();

        if (! $schedule instanceof TrainingSchedule || $schedule->cohort === null) {
            return;
        }

        $existing = SessionAttendance::query()
            ->where('training_schedule_id', $schedule->id)
            ->get()
            ->keyBy('user_id');

        $data = [];
        foreach ($this->getActiveTarunasProperty() as $taruna) {
            $prev = $existing->get($taruna->id);
            $data[$taruna->id] = [
                'status' => $prev instanceof SessionAttendance ? $prev->status->value : AttendanceStatus::Hadir->value,
                'notes' => $prev instanceof SessionAttendance ? $prev->notes : '',
            ];
        }

        $this->attendanceData = $data;
    }

    /**
     * @return Collection<int, User>
     */
    public function getActiveTarunasProperty(): Collection
    {
        $schedule = $this->getSelectedScheduleProperty();

        if (! $schedule instanceof TrainingSchedule || $schedule->cohort === null) {
            return new Collection;
        }

        return $schedule->cohort->tarunas()
            ->wherePivotIn('status', ['aktif', 'active'])
            ->orderBy('identity_number')
            ->orderBy('name')
            ->get();
    }

    public function closeAttendanceModal(): void
    {
        $this->selectedScheduleId = null;
        $this->attendanceData = [];
    }

    public function saveAttendance(): void
    {
        if (! SystemSetting::isFeatureEnabled('absensi_sesi_diklat')) {
            return;
        }

        $schedule = $this->getSelectedScheduleProperty();

        if (! $schedule instanceof TrainingSchedule || $schedule->cohort === null) {
            return;
        }

        $now = CarbonImmutable::now('Asia/Makassar');
        $recorderId = auth()->id();

        foreach ($this->attendanceData as $tarunaId => $entry) {
            $statusVal = AttendanceStatus::tryFrom($entry['status']) ?? AttendanceStatus::Hadir;
            $notesVal = mb_trim((string) ($entry['notes'] ?? ''));

            SessionAttendance::query()->updateOrCreate(
                [
                    'training_schedule_id' => $schedule->id,
                    'cohort_id' => $schedule->cohort_id,
                    'user_id' => $tarunaId,
                ],
                [
                    'status' => $statusVal,
                    'notes' => $notesVal !== '' ? $notesVal : null,
                    'recorded_by' => $recorderId,
                    'recorded_at' => $now,
                ]
            );
        }

        activity('presensi_sesi')
            ->causedBy(auth()->user())
            ->performedOn($schedule)
            ->withProperties([
                'schedule_id' => $schedule->id,
                'attendees_count' => count($this->attendanceData),
            ])
            ->log("Pencatatan presensi kehadiran sesi {$schedule->title} ({$schedule->cohort->name}) untuk ".count($this->attendanceData).' taruna.');

        Notification::make()
            ->title('Presensi Sesi Berhasil Disimpan')
            ->body("Kehadiran taruna untuk sesi {$schedule->course?->title} telah tercatat di sistem LENTERA.")
            ->success()
            ->send();

        $this->closeAttendanceModal();
    }
}
