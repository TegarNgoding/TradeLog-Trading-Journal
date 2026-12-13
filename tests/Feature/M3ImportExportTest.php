<?php

namespace Tests\Feature;

use App\Livewire\ImportExport\ImportExportPage;
use App\Models\ImportBatch;
use App\Models\Trade;
use App\Models\TradingAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class M3ImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_download_import_template_and_exports(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'Export Account',
            'broker' => 'Exness',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000,
        ]);

        $this->actingAs($user)->get(route('export.template'))->assertOk();
        $this->actingAs($user)->get(route('export.excel'))->assertOk();
        $this->actingAs($user)->get(route('export.csv'))->assertOk();
        $this->actingAs($user)
            ->get(route('export.json'))
            ->assertOk()
            ->assertJsonStructure(['exported_at_utc', 'user', 'trading_accounts', 'trades']);
    }

    public function test_csv_import_wizard_validates_imports_and_skips_duplicates_on_reimport(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'timezone' => 'Asia/Jakarta',
        ]);

        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'Migration Account',
            'broker' => 'IC Markets',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000,
        ]);

        $csvContent = implode("\n", [
            'No,Pair,Buy/Sell,Waktu Buka,Waktu Tutup,Harga Masuk,Harga Keluar,TP,SL,Lot,Risiko,Komisi,Swap,PnL,Kondisi Psikologis,Alasan Entry,Refleksi,Saldo',
            '1,XAUUSD,Buy,2026-12-05 08:00:00,2026-12-05 09:30:00,2640.00,2650.00,2655.00,2635.00,0.10,50,0,0,100.00,Tenang & Objektif,Breakout H1,Sesuai rencana,1100.00',
            '2,INVALIDPAIR,Sideways,2026-12-06 08:00:00,2026-12-06 09:00:00,0,0,,,0,0,0,0,abc,FOMO,Salah input,Error baris,1100.00',
        ]);

        $file1 = UploadedFile::fake()->createWithContent('jurnal_lama.csv', $csvContent);

        // Impor pertama: 1 baris valid masuk (source = import), 1 baris gagal tercatat di error_report
        Livewire::actingAs($user)
            ->test(ImportExportPage::class)
            ->set('targetAccountId', $account->id)
            ->set('spreadsheetFile', $file1)
            ->call('analyzeUploadedFile')
            ->assertSet('step', 2)
            ->assertSet('previewSummary.valid', 1)
            ->assertSet('previewSummary.error', 1)
            ->call('startQueuedImport')
            ->assertSet('step', 3);

        $batch1 = ImportBatch::latest('id')->firstOrFail();
        $this->assertEquals('completed', $batch1->status);
        $this->assertEquals(1, $batch1->rows_ok);
        $this->assertEquals(1, $batch1->rows_failed);

        $trade = Trade::where('account_id', $account->id)->firstOrFail();
        $this->assertEquals('import', $trade->source);
        $this->assertEquals('1100.00000', $trade->balance_after);
        $this->assertTrue($trade->note->is_complete);

        // Impor kedua dengan berkas yang sama: baris pertama dilewati (rows_skipped = 1), tidak ada duplikat
        $file2 = UploadedFile::fake()->createWithContent('jurnal_lama_ulang.csv', $csvContent);

        Livewire::actingAs($user)
            ->test(ImportExportPage::class)
            ->set('targetAccountId', $account->id)
            ->set('spreadsheetFile', $file2)
            ->call('analyzeUploadedFile')
            ->assertSet('previewSummary.duplicate', 1)
            ->call('startQueuedImport');

        $batch2 = ImportBatch::latest('id')->firstOrFail();
        $this->assertEquals(0, $batch2->rows_ok);
        $this->assertEquals(1, $batch2->rows_skipped);
        $this->assertEquals(1, Trade::where('account_id', $account->id)->count());
    }
}