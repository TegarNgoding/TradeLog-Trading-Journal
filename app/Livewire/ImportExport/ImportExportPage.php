<?php

namespace App\Livewire\ImportExport;

use App\Jobs\ProcessImportBatchJob;
use App\Models\ImportBatch;
use App\Services\ImportService;
use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Impor & Ekspor Data')]
class ImportExportPage extends Component
{
    use WithFileUploads;

    // Wizard Step: 1 = Upload, 2 = Pemetaan & Preview, 3 = Laporan Hasil Queue
    public int $step = 1;

    public $spreadsheetFile;
    public ?int $targetAccountId = null;
    public string $initialBalanceOverride = '';

    public string $storedFilePath = '';
    public array $headers = [];
    public array $mapping = [];
    public array $previewData = [];
    public array $previewSummary = ['total' => 0, 'valid' => 0, 'duplicate' => 0, 'error' => 0];

    public ?int $activeBatchId = null;

    public function mount(): void
    {
        $this->targetAccountId = ActiveAccount::id() ?? Auth::user()->tradingAccounts()->value('id');
    }

    public function analyzeUploadedFile(ImportService $importService): void
    {
        $user = Auth::user();

        $this->validate([
            'targetAccountId' => ['required', 'integer'],
            'spreadsheetFile' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
            'initialBalanceOverride' => ['nullable', 'numeric', 'min:0'],
        ], [
            'targetAccountId.required' => 'Pilih akun trading tujuan impor.',
            'spreadsheetFile.required' => 'Unggah berkas Excel (.xlsx) atau CSV terlebih dahulu.',
            'spreadsheetFile.mimes' => 'Format berkas harus .xlsx atau .csv.',
        ]);

        $account = $user->tradingAccounts()->findOrFail($this->targetAccountId);
        $path = $this->spreadsheetFile->store('imports/'.$user->id, 'local');
        $this->storedFilePath = 'local:'.$path;

        $extracted = $importService->readSpreadsheet('local', $path);
        if (empty($extracted['headers']) || empty($extracted['rows'])) {
            $this->addError('spreadsheetFile', 'Berkas kosong atau tidak memiliki baris data yang dapat dibaca.');
            return;
        }

        $this->headers = $extracted['headers'];
        $this->mapping = $importService->suggestMapping($this->headers);
        $this->refreshPreview($importService, $extracted['rows'], $account);
        $this->step = 2;
    }

    public function updatedMapping(ImportService $importService): void
    {
        if ($this->step !== 2 || $this->storedFilePath === '' || ! $this->targetAccountId) {
            return;
        }

        $account = Auth::user()->tradingAccounts()->find($this->targetAccountId);
        if (! $account) {
            return;
        }

        [, $relPath] = explode(':', $this->storedFilePath, 2);
        $extracted = $importService->readSpreadsheet('local', $relPath);
        $this->refreshPreview($importService, $extracted['rows'], $account);
    }

    public function startQueuedImport(): void
    {
        $user = Auth::user();
        $account = $user->tradingAccounts()->findOrFail($this->targetAccountId);

        // Pastikan kolom wajib sudah dipetakan
        foreach (ImportService::targetFields() as $field => $meta) {
            if ($meta['required'] && ($this->mapping[$field] ?? '') === '') {
                $this->addError('mapping', "Kolom wajib '{$meta['label']}' belum dipetakan.");
                return;
            }
        }

        $batch = ImportBatch::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'file_path' => $this->storedFilePath,
            'mapping_json' => [
                'columns' => $this->mapping,
                'initial_balance' => $this->initialBalanceOverride !== '' ? $this->initialBalanceOverride : null,
            ],
            'status' => 'pending',
            'rows_total' => $this->previewSummary['total'] ?? 0,
        ]);

        ProcessImportBatchJob::dispatch($batch);

        $this->activeBatchId = $batch->id;
        $this->step = 3;
        $this->dispatch('notify', type: 'success', text: 'Tugas impor masuk ke antrean (Queue) dan sedang diproses.');
    }

    public function resetWizard(): void
    {
        $this->reset([
            'step',
            'spreadsheetFile',
            'initialBalanceOverride',
            'storedFilePath',
            'headers',
            'mapping',
            'previewData',
            'previewSummary',
            'activeBatchId',
        ]);
        $this->step = 1;
    }

    private function refreshPreview(ImportService $importService, array $rows, $account): void
    {
        $tz = Auth::user()->timezone ?: 'Asia/Jakarta';
        $result = $importService->previewRows($rows, $this->mapping, $account, $tz, 20);
        $this->previewData = $result['rows'];
        $this->previewSummary = $result['summary'];
    }

    public function render()
    {
        $user = Auth::user();
        $activeBatch = $this->activeBatchId
            ? ImportBatch::where('user_id', $user->id)->find($this->activeBatchId)
            : null;

        return view('livewire.import-export.import-export-page', [
            'accounts' => $user->tradingAccounts()->orderBy('name')->get(),
            'targetFields' => ImportService::targetFields(),
            'activeBatch' => $activeBatch,
            'recentBatches' => ImportBatch::with('account')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(10)
                ->get(),
            'user' => $user,
        ]);
    }
}