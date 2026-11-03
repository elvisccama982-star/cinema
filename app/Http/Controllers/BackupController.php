<?php

namespace App\Http\Controllers;

use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\RespaldoBaseDatos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    public function index()
    {
        $this->authorizeBackupAccess();

        $files = collect(Storage::disk('local')->files('backups'))
            ->filter(fn ($path) => str_ends_with($path, '.json') || str_ends_with($path, '.sql.gz'))
            ->map(function ($path) {
                return [
                    'name' => basename($path),
                    'path' => $path,
                    'size' => Storage::disk('local')->size($path),
                    'last_modified' => \Carbon\Carbon::createFromTimestamp(Storage::disk('local')->lastModified($path), 'America/Lima'),
                ];
            })
            ->sortByDesc('last_modified')
            ->values();

        return view('backups.index', compact('files'));
    }

    public function store(Request $request)
    {
        $this->authorizeBackupAccess();

        $validated = $request->validate([
            'codigo_admin' => 'required|string',
            'observacion' => 'nullable|string|max:255',
        ]);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->withInput($request->except('codigo_admin'))->with('error', AdminCodeGuard::errorMessage());
        }

        try {
            $fileName = RespaldoBaseDatos::crear();
        } catch (\RuntimeException $exception) {
            return back()->withInput($request->except('codigo_admin'))->with('error', $exception->getMessage() . ' Revisa que MySQL esté encendido.');
        }

        AuditLogger::log(
            'backups.created',
            null,
            [
                'file' => $fileName,
                'observacion' => $validated['observacion'] ?? null,
            ],
            'Generó un respaldo manual de la base de datos.'
        );

        return redirect()
            ->route('backups.index')
            ->with('success', 'Respaldo generado correctamente: ' . $fileName);
    }

    public function download(string $file)
    {
        $this->authorizeBackupAccess();

        $safeName = basename($file);
        $path = 'backups/' . $safeName;

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $safeName);
    }

    private function authorizeBackupAccess(): void
    {
        $this->requireAnyPermission(['admin_code.view']);

        abort_unless(auth()->user()?->hasAnyRole(['admin', 'super-admin']), response()->view('errors.access-denied', [], 403));
    }
}
