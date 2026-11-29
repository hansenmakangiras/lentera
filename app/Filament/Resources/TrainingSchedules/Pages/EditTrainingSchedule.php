<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingSchedules\Pages;

use App\Filament\Resources\TrainingSchedules\TrainingScheduleResource;
use App\Models\SubTopic;
use App\Models\SystemSetting;
use App\Models\Topic;
use App\Models\TrainingSchedule;
use App\Services\ScheduleConflictService;
use Carbon\CarbonImmutable;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

final class EditTrainingSchedule extends EditRecord
{
    protected static string $resource = TrainingScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $start = CarbonImmutable::parse($data['waktu_mulai'], 'Asia/Makassar');
        $end = CarbonImmutable::parse($data['waktu_selesai'], 'Asia/Makassar');

        if ($end->lte($start)) {
            throw ValidationException::withMessages([
                'data.waktu_selesai' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ]);
        }

        if (filled($data['topic_id'] ?? null)) {
            $topicMatches = Topic::query()
                ->where('id', (int) $data['topic_id'])
                ->where('course_id', (int) $data['course_id'])
                ->exists();

            if (! $topicMatches) {
                throw ValidationException::withMessages([
                    'data.topic_id' => 'Topik tidak termasuk dalam mata pelajaran yang dipilih.',
                ]);
            }
        }

        if (filled($data['sub_topic_id'] ?? null)) {
            $subTopicQuery = SubTopic::query()
                ->where('id', (int) $data['sub_topic_id'])
                ->whereHas('topic', fn ($q) => $q->where('course_id', (int) $data['course_id']));

            if (filled($data['topic_id'] ?? null)) {
                $subTopicQuery->where('topic_id', (int) $data['topic_id']);
            }

            if (! $subTopicQuery->exists()) {
                throw ValidationException::withMessages([
                    'data.sub_topic_id' => 'Sub-topik tidak sesuai dengan mata pelajaran/topik yang dipilih.',
                ]);
            }
        }

        $facilityId = filled($data['facility_id'] ?? null) ? (int) $data['facility_id'] : null;
        $dosenId = filled($data['dosen_id'] ?? null) ? (int) $data['dosen_id'] : null;
        $cohortId = filled($data['cohort_id'] ?? null) ? (int) $data['cohort_id'] : null;

        $conflict = app(ScheduleConflictService::class)->checkConflict(
            $start,
            $end,
            $facilityId,
            $dosenId,
            $this->record instanceof TrainingSchedule ? $this->record->id : null,
            $cohortId,
            true,
        );

        if ($conflict['has_conflict']) {
            throw ValidationException::withMessages([
                'data.waktu_mulai' => implode(' ', $conflict['messages']),
            ]);
        }

        return $data;
    }

    /**
     * @param  TrainingSchedule  $record
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $oldStart = $record->waktu_mulai->toDateTimeString();
        $oldEnd = $record->waktu_selesai->toDateTimeString();

        $record->update($data);

        $record->refresh();
        $wasRescheduled = ($oldStart !== $record->waktu_mulai->toDateTimeString())
            || ($oldEnd !== $record->waktu_selesai->toDateTimeString());

        if ($wasRescheduled) {
            $cohortName = $record->cohort->name;

            activity('reschedule_jadwal')
                ->causedBy(auth()->user())
                ->performedOn($record)
                ->withProperties([
                    'waktu_mulai' => $record->waktu_mulai->toDateTimeString(),
                    'waktu_selesai' => $record->waktu_selesai->toDateTimeString(),
                    'unlock_at' => $record->unlock_at?->toDateTimeString(),
                ])
                ->log("Reschedule jadwal sesi {$record->title} ({$cohortName}) ke ".$record->waktu_mulai->format('d/m/Y H:i').' WITA.');

            if (SystemSetting::isFeatureEnabled('reschedule_kalender_otomatis')) {
                if ($record->unlock_at === null || $oldStart !== $record->waktu_mulai->toDateTimeString()) {
                    $record->updateQuietly(['unlock_at' => $record->waktu_mulai]);
                }

                $subsequentSchedules = TrainingSchedule::query()
                    ->where('cohort_id', $record->cohort_id)
                    ->where('id', '!=', $record->id)
                    ->where('waktu_mulai', '>=', $record->waktu_selesai)
                    ->orderBy('waktu_mulai')
                    ->get();

                foreach ($subsequentSchedules as $subsequent) {
                    if ($subsequent->unlock_at !== null && $subsequent->unlock_at->lt($record->waktu_selesai)) {
                        $subsequent->updateQuietly(['unlock_at' => $subsequent->waktu_mulai]);
                    }
                }
            }
        }

        return $record;
    }
}
