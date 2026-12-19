<?php

namespace App\Http\Controllers;

use App\Services\ExcelJournalImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class ImportController extends Controller
{
    public function importExcel(Request $request, ExcelJournalImportService $importer): RedirectResponse
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'import_initial_balance' => ['nullable', 'boolean'],
            'skip_duplicates' => ['nullable', 'boolean'],
        ], [
            'excel_file.required' => 'Pilih file Excel (.xlsx) jurnal Anda terlebih dahulu.',
            'excel_file.mimes' => 'Format file harus .xlsx atau .xls.',
        ]);

        $account = $request->user()->ensureDefaultAccount();
        $file = $request->file('excel_file');

        try {
            $result = $importer->import(
                $file->getRealPath(),
                $account,
                $request->boolean('import_initial_balance'),
                $request->boolean('skip_duplicates', true),
            );

            $sheetInfo = implode(', ', $result['sheets']);
            $msg = "Import selesai dari sheet [{$sheetInfo}]: {$result['imported']} transaksi ditambahkan, {$result['skipped']} dilewati (kosong/duplikat).";

            if ($request->boolean('import_initial_balance') && $result['initial_balance'] !== null) {
                $msg .= ' Modal Awal diperbarui menjadi $'.number_format($result['initial_balance'], 2).'.';
            }

            return redirect()->route('import-export.index')->with('status', $msg);
        } catch (Throwable $e) {
            return redirect()->route('import-export.index')->with('error', 'Gagal membaca file Excel: '.$e->getMessage());
        }
    }
}