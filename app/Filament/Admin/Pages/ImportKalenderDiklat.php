<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Enums\UserRole;
use App\Models\CalendarImportBatch;
use App\Services\CalendarImportService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use UnitEnum;

final class ImportKalenderDiklat extends Page
{
    use WithFileUploads;

    /**
     * @var TemporaryUploadedFile|null
     */
    public $spreadsheet;

    public ?int $batchId = null;

    public bool $isProcessing = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'Jadwal & Kalender Diklat';

    protected static ?string $navigationLabel = 'Import Kalender Diklat';

    protected static ?string $title = 'Import Kalender Diklat DKP Non-Revalidasi';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.admin.pages.import-kalender-diklat';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        if ($user->hasRole(UserRole::Superadmin->value)) {
            return true;
        }

        return $user->can('import_kalender_diklat')
            || $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value]);
    }

    public function downloadTemplate(CalendarImportService $service): BinaryFileResponse
    {
        $filePath = $service->generateTemplateFile();

        return response()->download($filePath, 'Template_Kalender_Diklat_LENTERA_Poltekpel_Barombong.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function uploadAndStage(CalendarImportService $service): void
    {
        $this->validate([
            'spreadsheet' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ], [
            'spreadsheet.required' => 'Silakan pilih file Excel (.xlsx) terlebih dahulu.',
            'spreadsheet.mimes' => 'File harus berformat Excel (.xlsx atau .xls).',
            'spreadsheet.max' => 'Ukuran file maksimal adalah 10 MB.',
        ]);

        $this->isProcessing = true;
        $storedPath = null;

        try {
            $user = auth()->user();
            $originalName = $this->spreadsheet->getClientOriginalName();
            $storedPath = $this->spreadsheet->store('imports/calendar', 'local');
            $fullPath = Storage::disk('local')->path($storedPath);

            $batch = $service->stageFromXlsx($fullPath, $originalName, $user);
            $this->batchId = $batch->id;

            Notification::make()
                ->title('Staging File Selesai Diproses')
                ->body("File '{$originalName}' berhasil dipelajari. Ditemukan {$batch->total_rows} baris ({$batch->valid_rows} valid, {$batch->filtered_revalidasi_rows} revalidasi dikecualikan).")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Memproses File')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            $this->isProcessing = false;
        }
    }

    public function confirmBatch(CalendarImportService $service): void
    {
        if ($this->batchId === null) {
            return;
        }

        $batch = CalendarImportBatch::query()->find($this->batchId);

        if ($batch === null || $batch->status !== 'staging') {
            Notification::make()
                ->title('Batch Tidak Valid')
                ->body('Data staging kalender tidak ditemukan atau sudah pernah dikonfirmasi.')
                ->warning()
                ->send();

            return;
        }

        if ($batch->valid_rows === 0) {
            Notification::make()
                ->title('Tidak Ada Baris Valid')
                ->body('Tidak terdapat baris valid yang dapat disimpan ke Kalender Diklat. Silakan perbaiki berkas dan unggah ulang.')
                ->warning()
                ->send();

            return;
        }

        try {
            $count = $service->confirmBatch($batch, auth()->user());

            Notification::make()
                ->title('Kalender Berhasil Diimpor')
                ->body("Sebanyak {$count} jadwal sesi pembelajaran DKP berhasil disimpan ke sistem dan waktu buka (unlock WITA) telah diatur otomatis.")
                ->success()
                ->send();

            $this->batchId = null;
            $this->spreadsheet = null;
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal Menyimpan Jadwal')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function cancelBatch(): void
    {
        if ($this->batchId !== null) {
            $batch = CalendarImportBatch::query()->find($this->batchId);
            if ($batch !== null && $batch->status === 'staging') {
                $batch->rows()->delete();
                $batch->delete();
            }
            $this->batchId = null;
            $this->spreadsheet = null;

            Notification::make()
                ->title('Staging Dibatalkan')
                ->body('Pratinjau impor telah dibersihkan.')
                ->info()
                ->send();
        }
    }

    public function getActiveBatchProperty(): ?CalendarImportBatch
    {
        if ($this->batchId === null) {
            return null;
        }

        return CalendarImportBatch::query()
            ->with(['rows' => fn ($q) => $q->orderBy('row_number')])
            ->find($this->batchId);
    }
}
