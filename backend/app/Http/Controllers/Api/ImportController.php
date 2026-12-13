<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\CsvImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImportController extends Controller
{
    public function store(Request $request, CsvImportService $importer): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $result = DB::transaction(function () use ($request, $importer): array {
            $result = $importer->import($request->file('file'), $request->user());
            if (! $result['idempotent_replay']) {
                $batch = $result['data'];
                app(AuditLogger::class)->record($request, $request->user(), null, 'people.csv_imported', 'success', [
                    'batch_id' => $batch->id,
                    'rows' => $batch->rows_seen,
                    'created' => $batch->created_count,
                ]);
            }

            return $result;
        }, 3);

        return response()->json($result, $result['idempotent_replay'] ? 200 : 201);
    }
}
