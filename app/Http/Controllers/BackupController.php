<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Services\DatabaseBackup;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function export(DatabaseBackup $backup): StreamedResponse
    {
        EventLog::record('warning', 'backup', 'Database diekspor');

        return response()->streamDownload(fn () => $backup->export(), 'database-'.now()->format('Ymd-His').'.sql', ['Content-Type' => 'application/sql']);
    }

    /**
     * Replace all data with the backup, then sign out because the accounts may have changed.
     */
    public function import(Request $request, DatabaseBackup $backup): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:sql', 'max:40960'],
            'current_password' => ['required', 'current_password'],
        ]);

        try {
            $backup->import($request->file('file')->getRealPath());
        } catch (QueryException|PDOException $e) {
            report($e);

            throw ValidationException::withMessages(['file' => __('Isi file cadangan rusak atau tidak dikenali.')]);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        EventLog::record('warning', 'backup', 'Database diimpor dari file cadangan');

        return redirect()->route('login')->with('success', __('Database dipulihkan. Silakan login lagi.'));
    }
}
