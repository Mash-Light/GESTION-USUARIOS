<?php

namespace App\Services;

use App\Models\ImportBatch;
use App\Models\Person;
use App\Models\User;
use App\Support\IdentityRules;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CsvImportService
{
    public function import(UploadedFile $file, User $actor): array
    {
        $hash = hash_file('sha256', $file->getRealPath());
        $stream = fopen($file->getRealPath(), 'rb');
        if (! $stream) {
            throw ValidationException::withMessages(['file' => 'No se pudo leer el archivo.']);
        }
        $columns = ['identification', 'first_name', 'first_surname', 'second_surname', 'birth_date'];
        $rows = [];
        try {
            $header = fgetcsv($stream, null, ',', '"', '');
            if (! $header) {
                throw ValidationException::withMessages(['file' => 'El CSV está vacío.']);
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
            if (array_diff($columns, $header) || count(array_unique($header)) !== count($header)) {
                throw ValidationException::withMessages(['file' => 'Encabezados requeridos, sin duplicados: '.implode(', ', $columns)]);
            }
            $indexes = array_flip($header);
            $line = 1;
            while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $line++;
                if ($line > 10001) {
                    throw ValidationException::withMessages(['file' => 'El CSV supera las 10000 filas. No se guardó ninguna fila.']);
                }
                if (! count(array_filter($row, fn ($value) => trim((string) $value) !== ''))) {
                    continue;
                }
                $data = [];
                foreach ($columns as $column) {
                    $data[$column] = trim((string) ($row[$indexes[$column]] ?? ''));
                }
                $data['second_surname'] = $data['second_surname'] ?: null;
                $data['birth_date'] = $data['birth_date'] ?: null;
                $rows[] = ['row' => $line, 'data' => $data, 'columns_valid' => count($row) === count($header)];
            }
        } finally {
            fclose($stream);
        }

        $result = DB::transaction(function () use ($hash, $actor, $rows): array {
            DB::table('import_batches')->insertOrIgnore(['user_id' => $actor->id, 'sha256' => $hash, 'created_at' => now(), 'updated_at' => now()]);
            $batch = ImportBatch::where('sha256', $hash)->lockForUpdate()->firstOrFail();
            if ($batch->completed_at) {
                return ['data' => $batch, 'idempotent_replay' => true, 'errors_truncated' => $batch->skipped_count > count($batch->errors ?? [])];
            }
            $batch->fill(['rows_seen' => 0, 'created_count' => 0, 'skipped_count' => 0]);
            $errors = [];
            foreach ($rows as $row) {
                $batch->rows_seen++;
                $validator = Validator::make($row['data'], IdentityRules::person(null, false));
                $fields = $validator->errors()->toArray();
                if (! $row['columns_valid']) {
                    $fields['file'] = ['La cantidad de columnas no coincide con la cabecera.'];
                }
                if (! $fields && Person::withTrashed()->where('identification', $row['data']['identification'])->exists()) {
                    $fields['identification'] = ['La identificación ya existe.'];
                }
                if (! $fields) {
                    try {
                        Person::create($row['data']);
                        $batch->created_count++;

                        continue;
                    } catch (QueryException $exception) {
                        if (($exception->errorInfo[1] ?? null) !== 1062) {
                            throw $exception;
                        }
                        $fields['identification'] = ['La identificación ya existe.'];
                    }
                }
                $batch->skipped_count++;
                if (count($errors) < 100) {
                    $errors[] = ['row' => $row['row'], 'message' => implode(' ', array_merge(...array_values($fields))), 'fields' => $fields];
                }
            }
            $batch->fill(['errors' => $errors, 'completed_at' => now()])->save();

            return ['data' => $batch, 'idempotent_replay' => false, 'errors_truncated' => $batch->skipped_count > count($errors)];
        }, 3);

        return $result;
    }
}
