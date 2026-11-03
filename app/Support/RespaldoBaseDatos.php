<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Copia completa de la base de datos con mysqldump, comprimida en storage/app/private/backups.
 */
class RespaldoBaseDatos
{
    public const CARPETA = 'backups';

    public const DIAS_A_CONSERVAR = 14;

    /**
     * @return string Nombre del archivo creado
     *
     * @throws RuntimeException
     */
    public static function crear(): string
    {
        $disco = Storage::disk('local');
        $disco->makeDirectory(self::CARPETA);

        $nombre = 'respaldo_' . now('America/Lima')->format('Ymd_His') . '.sql';
        $rutaSql = $disco->path(self::CARPETA . '/' . $nombre);
        $db = config('database.connections.mysql');
        $credenciales = self::archivoCredenciales($db);

        try {
            $proceso = Process::timeout(300)->run([
                self::mysqldump(),
                '--defaults-extra-file=' . $credenciales,
                '--single-transaction',
                '--routines',
                '--triggers',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                '--result-file=' . $rutaSql,
                (string) $db['database'],
            ]);
        } finally {
            @unlink($credenciales);
        }

        // Un corte a medias también deja archivo: solo vale si mysqldump llegó al final
        if ($proceso->failed() || ! self::estaCompleto($rutaSql)) {
            @unlink($rutaSql);
            Log::error('backup.failed', ['salida' => $proceso->errorOutput()]);

            throw new RuntimeException('No se pudo generar el respaldo de la base de datos.');
        }

        self::comprimir($rutaSql);
        self::limpiarAntiguos();

        return $nombre . '.gz';
    }

    /** Borra los respaldos vencidos, conservando siempre el más reciente. */
    public static function limpiarAntiguos(): void
    {
        $disco = Storage::disk('local');
        $limite = now()->subDays(self::DIAS_A_CONSERVAR)->getTimestamp();

        collect($disco->files(self::CARPETA))
            ->filter(fn ($ruta) => str_ends_with($ruta, '.sql.gz'))
            ->sortByDesc(fn ($ruta) => $disco->lastModified($ruta))
            ->skip(1)
            ->filter(fn ($ruta) => $disco->lastModified($ruta) < $limite)
            ->each(fn ($ruta) => $disco->delete($ruta));
    }

    private static function mysqldump(): string
    {
        $configurado = (string) config('services.mysqldump');

        if ($configurado !== '') {
            return $configurado;
        }

        return is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump';
    }

    /** La clave va en un archivo temporal: como argumento se vería en la lista de procesos. */
    private static function archivoCredenciales(array $db): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'respaldo');
        $texto = fn ($valor) => '"' . addcslashes((string) $valor, '\\"') . '"';

        file_put_contents($ruta, implode("\n", [
            '[client]',
            'host=' . $texto($db['host']),
            'port=' . (int) $db['port'],
            'user=' . $texto($db['username']),
            'password=' . $texto($db['password']),
            '',
        ]));
        chmod($ruta, 0600);

        return $ruta;
    }

    private static function estaCompleto(string $ruta): bool
    {
        if (! is_file($ruta) || filesize($ruta) === 0) {
            return false;
        }

        $archivo = fopen($ruta, 'rb');
        fseek($archivo, -200, SEEK_END);
        $final = (string) fread($archivo, 200);
        fclose($archivo);

        return str_contains($final, 'Dump completed');
    }

    private static function comprimir(string $ruta): void
    {
        $origen = fopen($ruta, 'rb');
        $destino = gzopen($ruta . '.gz', 'wb9');

        while (! feof($origen)) {
            gzwrite($destino, (string) fread($origen, 1024 * 512));
        }

        fclose($origen);
        gzclose($destino);
        unlink($ruta);
    }
}
