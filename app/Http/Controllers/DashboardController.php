<?php

namespace App\Http\Controllers;

use App\Models\Beneficiary;
use App\Models\File;
use App\Services\CommodityStatisticsService;
use App\Services\LivestockStatisticsService;
use App\Services\PsgcLocationService;
use App\Services\RsbsaDashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    private const UPLOAD_MAX_MB = 512;

    private const UPLOAD_MAX_KB = self::UPLOAD_MAX_MB * 1024;

    private const IMPORT_BATCH_SIZE = 5000;

    public function __construct(
        private readonly RsbsaDashboardService $dashboardService,
        private readonly PsgcLocationService $locationService,
        private readonly CommodityStatisticsService $commodityStatisticsService,
        private readonly LivestockStatisticsService $livestockStatisticsService,
    ) {
    }

    public function dashboard()
    {
        return view('rsbsa.dashboard', [
            'initialFilters' => [
                'province' => '',
                'municipality' => '',
                'barangay' => '',
                'livelihood' => '',
                'gender' => '',
                'category' => '',
                'search' => '',
                'sort' => 'name',
                'direction' => 'asc',
                'per_page' => 10,
            ],
            'provinces' => $this->locationService->provinces(),
        ]);
    }

    public function commodityStatistics(Request $request)
    {
        $filters = array_merge(
            $this->commodityStatisticsService->defaultFilters(),
            $this->validatedCommodityFilters($request)
        );

        return view('rsbsa.commodity-statistics', [
            'initialFilters' => $filters,
            'initialPayload' => $this->commodityStatisticsService->loadingPayload($filters),
            'commodityCatalog' => $this->commodityStatisticsService->catalog(),
        ]);
    }

    public function commodityStatisticsData(Request $request)
    {
        $filters = array_merge(
            $this->commodityStatisticsService->defaultFilters(),
            $this->validatedCommodityFilters($request)
        );

        return response()->json($this->commodityStatisticsService->payload($filters));
    }

    public function livestockStatistics(Request $request)
    {
        $filters = array_merge(
            $this->livestockStatisticsService->defaultFilters(),
            $this->validatedLivestockFilters($request)
        );

        return view('rsbsa.livestock-statistics', [
            'initialFilters' => $filters,
            'initialPayload' => $this->livestockStatisticsService->payload($filters),
            'livestockCatalog' => $this->livestockStatisticsService->catalog(),
        ]);
    }

    public function livestockStatisticsData(Request $request)
    {
        $filters = array_merge(
            $this->livestockStatisticsService->defaultFilters(),
            $this->validatedLivestockFilters($request)
        );

        return response()->json($this->livestockStatisticsService->payload($filters));
    }

    public function livestockStatisticsExportCsv(Request $request): StreamedResponse
    {
        $filters = array_merge(
            $this->livestockStatisticsService->defaultFilters(),
            $this->validatedLivestockFilters($request)
        );

        $rows = $this->livestockStatisticsService->exportRows($filters);
        $headers = $rows !== [] ? array_keys($rows[0]) : ['Level', 'Location', 'Province', 'Municipality', 'Selected Livestock Total'];

        return response()->streamDownload(function () use ($rows, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 'rsbsa-livestock-statistics.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function commodityStatisticsExportCsv(Request $request): StreamedResponse
    {
        $filters = array_merge(
            $this->commodityStatisticsService->defaultFilters(),
            $this->validatedCommodityFilters($request)
        );

        $rows = $this->commodityStatisticsService->exportRows($filters);
        $headers = $rows !== [] ? array_keys($rows[0]) : ['Level', 'Location', 'Province', 'Municipality', 'Selected Commodity Total'];

        return response()->streamDownload(function () use ($rows, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 'rsbsa-basic-commodity-statistics.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function uploadForm()
    {
        return $this->renderUploadForm('rsbsa.upload');
    }

    public function adminUploadForm()
    {
        return $this->renderUploadForm('upload');
    }

    public function uploadStore(Request $request)
    {
        return $this->handleUpload($request, 'rsbsa.upload');
    }

    public function adminUploadStore(Request $request)
    {
        return $this->handleUpload($request, 'upload.form');
    }

    private function renderUploadForm(string $view)
    {
        return view($view, [
            'uploadHistory' => File::query()->latest()->take(10)->get(),
            'uploadMaxMb' => self::UPLOAD_MAX_MB,
        ]);
    }

    private function handleUpload(Request $request, string $redirectRoute)
    {
        @ini_set('memory_limit', '1024M');
        @ini_set('max_execution_time', '900');
        @ini_set('max_input_time', '900');
        @set_time_limit(900);

        $validator = Validator::make($request->all(), [
            'file' => 'nullable|file|mimes:csv,txt,xlsx,xls|max:' . self::UPLOAD_MAX_KB,
            'files' => 'nullable|array|min:1',
            'files.*' => 'file|mimes:csv,txt,xlsx,xls|max:' . self::UPLOAD_MAX_KB,
            'description' => 'nullable|string|max:1000',
            'import_data' => 'nullable|boolean',
            'import_mode' => 'nullable|in:replace,merge',
            'report_profile' => 'nullable|in:full_registry,livelihood_update,ip_update,four_ps_update,pwd_update',
        ], [
            'file.max' => 'The file must not exceed ' . self::UPLOAD_MAX_MB . 'MB.',
            'files.*.max' => 'Each file must not exceed ' . self::UPLOAD_MAX_MB . 'MB.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $singleFile = $request->hasFile('file');
            $bulkFiles = collect($request->file('files', []))->filter()->values();

            if (!$singleFile && $bulkFiles->isEmpty()) {
                $validator->errors()->add('files', 'Please upload at least one file.');
            }

            $shouldImport = (bool) $request->boolean('import_data');
            $importMode = $request->input('import_mode', 'replace');

            if ($shouldImport && $importMode === 'replace' && $bulkFiles->count() > 1) {
                $validator->errors()->add('files', 'Bulk live import only supports merge mode. Use merge mode or upload one replace file at a time.');
            }
        });

        $validated = $validator->validate();

        $uploadedFiles = collect($request->file('files', []))->filter()->values();

        if ($uploadedFiles->isEmpty() && $request->hasFile('file')) {
            $uploadedFiles = collect([$request->file('file')]);
        }

        $shouldImport = (bool) ($validated['import_data'] ?? false);
        $importMode = $validated['import_mode'] ?? 'replace';
        $reportProfile = $validated['report_profile'] ?? 'full_registry';
        $historyDescription = trim(implode(' | ', array_filter([
            $validated['description'] ?? null,
            $importMode === 'merge' ? 'Merge update' : 'Replace registry',
            $this->reportProfileLabel($reportProfile),
        ])));

        $results = [];
        $failed = 0;

        foreach ($uploadedFiles as $file) {
            try {
                $results[] = $this->processUploadedFile(
                    $file,
                    $shouldImport,
                    $importMode,
                    $reportProfile,
                    $historyDescription
                );
            } catch (\Throwable $exception) {
                $failed++;

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'One of the files failed during upload or import.',
                        'error' => $exception->getMessage(),
                    ], 422);
                }

                return redirect()
                    ->route($redirectRoute)
                    ->with('error', 'One of the files failed during upload or import: ' . $exception->getMessage());
            }
        }

        $histories = collect($results)->pluck('history')->values();
        $totalImportedRecords = collect($results)->sum('imported_records');
        $importedFiles = collect($results)->where('status', 'imported')->count();
        $storedOnlyFiles = collect($results)->where('status', 'stored_only')->count();
        $processedFiles = $histories->count();

        $message = $processedFiles === 1
            ? ($importedFiles === 1
                ? ($importMode === 'merge'
                    ? "File uploaded successfully. {$totalImportedRecords} records merged and updated."
                    : "File uploaded successfully. {$totalImportedRecords} records imported.")
                : 'File uploaded successfully.')
            : "{$processedFiles} files processed. {$importedFiles} imported, {$storedOnlyFiles} stored only, {$totalImportedRecords} total records imported.";

        $payload = [
            'message' => $message,
            'histories' => $histories,
            'summary' => [
                'processed_files' => $processedFiles,
                'imported_files' => $importedFiles,
                'stored_only_files' => $storedOnlyFiles,
                'failed_files' => $failed,
                'total_imported_records' => $totalImportedRecords,
            ],
        ];

        if ($histories->count() === 1) {
            $payload['history'] = $histories->first();
        }

        return $this->uploadResponse($request, $payload, $redirectRoute);
    }

    private function processUploadedFile(
        UploadedFile $file,
        bool $shouldImport,
        string $importMode,
        string $reportProfile,
        string $historyDescription
    ): array {
        $fileName = now()->format('YmdHisv') . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('public/uploads', $fileName);

        $history = File::create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'status' => 'uploaded',
            'description' => $historyDescription !== '' ? $historyDescription : null,
            'imported_records' => 0,
        ]);

        try {
            if ($shouldImport && $this->supportsImport($file)) {
                $importCount = $importMode === 'merge'
                    ? $this->mergeBeneficiariesFast($file, $reportProfile)
                    : $this->importBeneficiariesFast($file);

                $history->update([
                    'status' => 'imported',
                    'imported_records' => $importCount,
                    'description' => trim(($historyDescription !== '' ? $historyDescription : '') . ' (' . $importCount . ' records imported)'),
                ]);
            } elseif ($shouldImport) {
                $history->update([
                    'status' => 'stored_only',
                    'upload_error' => 'File stored successfully, but only CSV/TXT files can be imported in this build.',
                ]);
            }
        } catch (\Throwable $exception) {
            $history->update([
                'status' => 'failed',
                'upload_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $freshHistory = $history->fresh();

        return [
            'history' => $freshHistory,
            'status' => $freshHistory->status,
            'imported_records' => (int) ($freshHistory->imported_records ?? 0),
        ];
    }

    public function uploadDownload($id)
    {
        $file = File::find($id);

        if (!$file) {
            return redirect()->back()->with('error', 'File not found.');
        }

        return response()->download(storage_path('app/' . $file->file_path), $file->file_name);
    }

    public function reports()
    {
        return view('rsbsa.reports');
    }

    public function duplicates(Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $showAll = $request->get('show') === 'all';

        $duplicateNumbers = $this->duplicateRsbsaNumbers();
        $visibleDuplicateNumbers = $duplicateNumbers;

        if ($search !== '') {
            $visibleDuplicateNumbers = Beneficiary::query()
                ->whereIn('rsbsa_no', $duplicateNumbers)
                ->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('rsbsa_no', 'like', "%{$search}%");
                })
                ->distinct()
                ->orderBy('rsbsa_no')
                ->pluck('rsbsa_no');
        }

        $query = Beneficiary::query()
            ->whereIn('rsbsa_no', $visibleDuplicateNumbers)
            ->orderBy('rsbsa_no')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $visibleDuplicateRecords = (clone $query)->count();
        $records = $query
            ->paginate($showAll ? max($visibleDuplicateRecords, 1) : 20)
            ->withQueryString();
        
        return view('rsbsa.duplicates', [
            'duplicates' => $records,
            'search' => $search,
            'showAllDuplicates' => $showAll,
            'totalDuplicates' => $duplicateNumbers->count(),
            'totalDuplicateRecords' => Beneficiary::query()->whereIn('rsbsa_no', $duplicateNumbers)->count(),
            'visibleDuplicateGroups' => $visibleDuplicateNumbers->count(),
            'visibleDuplicateRecords' => $visibleDuplicateRecords,
            'keepRecordIds' => $this->newestDuplicateRecordIds($visibleDuplicateNumbers),
            'duplicateGroupSizes' => $this->duplicateGroupSizes($visibleDuplicateNumbers),
        ]);
    }

    public function resolveAllDuplicates()
    {
        $summary = $this->resolveDuplicateNumbers($this->duplicateRsbsaNumbers());

        if ($summary['deleted_records'] === 0) {
            return redirect()
                ->route('rsbsa.duplicates')
                ->with('warning', 'No duplicate records needed to be removed.');
        }

        return redirect()
            ->route('rsbsa.duplicates')
            ->with('success', "Resolved {$summary['groups']} duplicate group(s) and removed {$summary['deleted_records']} older record(s).");
    }

    public function resolveDuplicateGroup(Request $request)
    {
        $validated = $request->validate([
            'rsbsa_no' => 'required|string|max:150',
        ]);

        $summary = $this->resolveDuplicateNumbers(collect([$validated['rsbsa_no']]));

        if ($summary['deleted_records'] === 0) {
            return redirect()
                ->route('rsbsa.duplicates')
                ->with('warning', "No extra records were found for RSBSA No {$validated['rsbsa_no']}.");
        }

        return redirect()
            ->route('rsbsa.duplicates')
            ->with('success', "Resolved duplicate records for RSBSA No {$validated['rsbsa_no']} and removed {$summary['deleted_records']} older record(s).");
    }

    public function deleteDuplicate($id)
    {
        $beneficiary = Beneficiary::findOrFail($id);
        $beneficiary->delete();
        
        return redirect()->route('rsbsa.duplicates')->with('success', 'Duplicate record deleted successfully.');
    }

    public function analytics(Request $request)
    {
        return response()->json($this->dashboardService->analytics($this->validatedFilters($request)));
    }

    public function records(Request $request)
    {
        $records = $this->dashboardService->records($this->validatedFilters($request));

        return response()->json([
            'data' => $records->items(),
            'pagination' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'from' => $records->firstItem(),
                'to' => $records->lastItem(),
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->dashboardService->exportRows($this->validatedFilters($request));
        $headers = $rows->first() ? array_keys($rows->first()) : [];

        return response()->streamDownload(function () use ($rows, $headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 'rsbsa-filtered-data.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $rows = $this->dashboardService->exportRows($this->validatedFilters($request));
        $headers = $rows->first() ? array_keys($rows->first()) : [];

        return response()->streamDownload(function () use ($rows, $headers) {
            echo '<table border="1"><thead><tr>';

            foreach ($headers as $header) {
                echo '<th>' . e($header) . '</th>';
            }

            echo '</tr></thead><tbody>';

            foreach ($rows as $row) {
                echo '<tr>';

                foreach ($row as $value) {
                    echo '<td>' . e((string) $value) . '</td>';
                }

                echo '</tr>';
            }

            echo '</tbody></table>';
        }, 'rsbsa-filtered-data.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    public function locations(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:provinces,municipalities,barangays',
            'province' => 'nullable|string|max:150',
            'municipality' => 'nullable|string|max:150',
        ]);

        $data = match ($validated['type']) {
            'provinces' => $this->locationService->provinces(),
            'municipalities' => $this->locationService->municipalities($validated['province'] ?? null),
            'barangays' => $this->locationService->barangays($validated['province'] ?? null, $validated['municipality'] ?? null),
        };

        return response()->json(['data' => $data]);
    }

    private function uploadResponse(Request $request, array $payload, string $redirectRoute)
    {
        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()->route($redirectRoute)->with('success', $payload['message']);
    }

    private function supportsImport(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true);
    }

    private function clearBeneficiariesForReplace(): void
    {
        if (!Beneficiary::query()->exists()) {
            return;
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            Beneficiary::query()->delete();

            return;
        }

        Schema::disableForeignKeyConstraints();

        try {
            DB::table('beneficiaries')->truncate();
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function validatedFilters(Request $request): array
    {
        return Validator::make($request->all(), [
            'province' => 'nullable|string|max:150',
            'municipality' => 'nullable|string|max:150',
            'barangay' => 'nullable|string|max:150',
            'registry_rsbsa_no' => 'nullable|string|max:150',
            'livelihood' => 'nullable|in:Farmer,Fisherfolk,Farm Worker,AGRIYOUTH',
            'gender' => 'nullable|in:Male,Female',
            'category' => 'nullable|in:4Ps,IPs,PWD,AGRIYOUTH',
            'search' => 'nullable|string|max:150',
            'sort' => 'nullable|in:name,province,municipality,barangay,gender,livelihood,created_at',
            'direction' => 'nullable|in:asc,desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:5|max:50',
        ])->validate();
    }

    private function parseDate(?string $dateStr): ?string
    {
        if (blank($dateStr)) {
            return null;
        }

        $timestamp = strtotime(trim($dateStr));

        return $timestamp !== false ? date('Y-m-d', $timestamp) : null;
    }

    private function importBeneficiariesFast(UploadedFile $file): int
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (!$header) {
            throw new \RuntimeException('The uploaded file is empty or unreadable.');
        }

        $columnMap = [];
        foreach ($header as $index => $column) {
            $normalizedColumn = strtolower($this->normalizeCsvValue($column) ?? '');

            if ($normalizedColumn !== '') {
                $columnMap[$normalizedColumn] = $index;
                $columnMap[$this->normalizeCommodityHeader($normalizedColumn)] = $index;
            }
        }

        if ($this->hasNormalizedCommodityRows($columnMap)) {
            fclose($handle);

            return $this->upsertBeneficiariesFast($file, 'full_registry', true);
        }

        $getColumn = function (string $name, array $row) use ($columnMap): ?string {
            $lowerName = strtolower($name);

            if (isset($columnMap[$lowerName], $row[$columnMap[$lowerName]])) {
                return $this->normalizeCsvValue($row[$columnMap[$lowerName]]);
            }

            return null;
        };

        $this->clearBeneficiariesForReplace();

        $count = 0;
        $duplicates = 0;
        $batchSize = self::IMPORT_BATCH_SIZE;
        $batch = [];
        $now = now()->format('Y-m-d H:i:s');
        $seenRsbsaNumbers = [];
        $commodityMetricsEnabled = $this->hasCommodityMetricsColumn();
        $livestockMetricsEnabled = $this->hasLivestockMetricsColumn();
        DB::connection()->disableQueryLog();

        DB::transaction(function () use ($handle, $header, $getColumn, $columnMap, &$count, &$duplicates, &$batch, $batchSize, $now, &$seenRsbsaNumbers, $commodityMetricsEnabled, $livestockMetricsEnabled) {
            while (($row = fgetcsv($handle, 10000, ',')) !== false) {
                if (count($row) < count($header)) {
                    continue;
                }

                $firstName = $getColumn('first_name', $row);
                $lastName = $getColumn('last_name', $row);

                if (!$firstName || !$lastName) {
                    continue;
                }

                $rsbsaNo = $getColumn('rsbsa_no', $row);
                if ($rsbsaNo) {
                    $rsbsaNo = trim($rsbsaNo);
                    if (isset($seenRsbsaNumbers[$rsbsaNo])) {
                        $duplicates++;
                        continue;
                    }
                    $seenRsbsaNumbers[$rsbsaNo] = true;
                }

                $gender = $getColumn('gender', $row);
                if ($gender) {
                    $gender = ucfirst(strtolower($gender));
                }

                if (!in_array($gender, ['Male', 'Female'], true)) {
                    $gender = 'Male';
                }

                $province = $getColumn('farmer_address_prv', $row);
                $municipality = $getColumn('farmer_address_mun', $row);

                $record = [
                    'rsbsa_no' => $rsbsaNo,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'ext_name' => $getColumn('ext_name', $row),
                    'barangay' => $getColumn('farmer_address_bgy', $row),
                    'municipality' => $municipality ? trim($municipality) : 'Unknown',
                    'province' => $province ? trim($province) : 'Unknown',
                    'birthday' => $this->parseDate($getColumn('birthday', $row)),
                    'gender' => $gender,
                    'is_farmer' => $this->toBoolean($getColumn('farmer', $row)),
                    'is_farmworker' => $this->toBoolean($getColumn('farmworker', $row)),
                    'is_fisherfolk' => $this->toBoolean($getColumn('fisherfolk', $row)),
                    'is_ip' => $this->toBoolean($getColumn('ip', $row)),
                    'is_pwd' => $this->toBoolean($getColumn('pwd', $row)),
                    'is_4ps' => $this->toBoolean($getColumn('4ps', $row)),
                    'is_agriyouth' => $this->toBoolean($getColumn('agriyouth', $row)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($commodityMetricsEnabled) {
                    $commodityMetrics = $this->extractCommodityMetrics($row, $columnMap);
                    $record['commodity_metrics'] = $commodityMetrics !== []
                        ? json_encode($commodityMetrics, JSON_UNESCAPED_UNICODE)
                        : null;
                }

                if ($livestockMetricsEnabled) {
                    $livestockMetrics = $this->extractLivestockMetrics($row, $columnMap);
                    $record['livestock_metrics'] = $livestockMetrics !== []
                        ? json_encode($livestockMetrics, JSON_UNESCAPED_UNICODE)
                        : null;
                }

                $batch[] = $record;

                $count++;

                if (count($batch) >= $batchSize) {
                    DB::table('beneficiaries')->insert($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                DB::table('beneficiaries')->insert($batch);
            }
        });

        if ($duplicates > 0) {
            session()->flash('warning', "{$duplicates} duplicate RSBSA number(s) were skipped.");
        }

        fclose($handle);

        return $count;
    }

    private function mergeBeneficiariesFast(UploadedFile $file, string $reportProfile): int
    {
        return $this->upsertBeneficiariesFast($file, $reportProfile, false);
    }

    private function upsertBeneficiariesFast(UploadedFile $file, string $reportProfile, bool $replaceExisting): int
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (!$header) {
            throw new \RuntimeException('The uploaded file is empty or unreadable.');
        }

        $columnMap = [];
        foreach ($header as $index => $column) {
            $normalizedColumn = strtolower($this->normalizeCsvValue($column) ?? '');

            if ($normalizedColumn !== '') {
                $columnMap[$normalizedColumn] = $index;
                $columnMap[$this->normalizeCommodityHeader($normalizedColumn)] = $index;
            }
        }

        $getColumn = function (string $name, array $row) use ($columnMap): ?string {
            $lowerName = strtolower($name);

            if (isset($columnMap[$lowerName], $row[$columnMap[$lowerName]])) {
                return $this->normalizeCsvValue($row[$columnMap[$lowerName]]);
            }

            return null;
        };

        $commodityMetricsEnabled = $this->hasCommodityMetricsColumn();
        $livestockMetricsEnabled = $this->hasLivestockMetricsColumn();

        if ($this->hasNormalizedCommodityRows($columnMap)) {
            if ($replaceExisting) {
                $this->clearBeneficiariesForReplace();
            }

            $count = $this->upsertNormalizedCommodityRowsFast(
                $handle,
                $header,
                $columnMap,
                $getColumn,
                $reportProfile,
                $replaceExisting,
                $commodityMetricsEnabled,
                $livestockMetricsEnabled
            );

            fclose($handle);

            return $count;
        }

        if ($replaceExisting) {
            $this->clearBeneficiariesForReplace();
        }

        $count = 0;
        $insertBatch = [];
        $mergeBatch = [];
        $batchSize = self::IMPORT_BATCH_SIZE;
        $mergeBatchSize = 2000;
        $now = now()->format('Y-m-d H:i:s');

        $flushMergeBatch = function () use (&$mergeBatch, $reportProfile, &$count) {
            if ($mergeBatch === []) {
                return;
            }

            $this->flushBeneficiaryMergeBatch($mergeBatch, $reportProfile, $count);
            $mergeBatch = [];
        };

        DB::connection()->disableQueryLog();

        DB::transaction(function () use ($handle, $header, $columnMap, $getColumn, $reportProfile, $replaceExisting, &$count, &$insertBatch, &$mergeBatch, $batchSize, $mergeBatchSize, $now, $flushMergeBatch, $commodityMetricsEnabled, $livestockMetricsEnabled) {
            while (($row = fgetcsv($handle, 10000, ',')) !== false) {
                if (count($row) < count($header)) {
                    continue;
                }

                $payload = $this->beneficiaryPayloadFromRow($row, $columnMap, $getColumn, $commodityMetricsEnabled, $livestockMetricsEnabled);

                if (!$payload['first_name'] || !$payload['last_name']) {
                    continue;
                }

                $payload = $this->applyReportProfileToPayload($payload, $reportProfile);

                if ($replaceExisting) {
                    $attributes = $this->mergedBeneficiaryAttributes(null, $payload, $reportProfile);
                    $databaseAttributes = $this->databaseReadyBeneficiaryAttributes($attributes);
                    $databaseAttributes['created_at'] = $now;
                    $databaseAttributes['updated_at'] = $now;
                    $insertBatch[] = $databaseAttributes;
                    $count++;

                    if (count($insertBatch) >= $batchSize) {
                        DB::table('beneficiaries')->insert($insertBatch);
                        $insertBatch = [];
                    }

                    continue;
                }

                $mergeBatch[] = $payload;

                if (count($mergeBatch) >= $mergeBatchSize) {
                    $flushMergeBatch();
                }
            }

            $flushMergeBatch();

            if ($insertBatch !== []) {
                DB::table('beneficiaries')->insert($insertBatch);
                $insertBatch = [];
            }
        });

        fclose($handle);

        return $count;
    }

    private function upsertNormalizedCommodityRowsFast(
        mixed $handle,
        array $header,
        array $columnMap,
        callable $getColumn,
        string $reportProfile,
        bool $replaceExisting,
        bool $commodityMetricsEnabled,
        bool $livestockMetricsEnabled
    ): int {
        $commodityKeyByName = $this->commodityKeyLookup();
        $cropNameIndex = $this->firstMappedColumnIndex($columnMap, [
            'cropname',
            'crop name',
            'commodity',
            'commodity name',
        ]);
        $cropAreaIndex = $this->firstMappedColumnIndex($columnMap, [
            'crop_area',
            'crop area',
            'area',
            'verified_area(for_testing)',
            'verified area for testing',
            'verified_area',
            'verified area',
        ]);

        if ($cropNameIndex === null || $cropAreaIndex === null) {
            return 0;
        }

        $count = 0;
        $insertBatch = [];
        $mergeBatch = [];
        $batchSize = self::IMPORT_BATCH_SIZE;
        $mergeBatchSize = 2000;
        $now = now()->format('Y-m-d H:i:s');
        $currentGroupKey = null;
        $currentPayload = null;

        $flushMergeBatch = function () use (&$mergeBatch, $reportProfile, &$count) {
            if ($mergeBatch === []) {
                return;
            }

            $this->flushBeneficiaryMergeBatch($mergeBatch, $reportProfile, $count);
            $mergeBatch = [];
        };

        $flushCurrentPayload = function () use (&$currentPayload, &$count, &$insertBatch, &$mergeBatch, $batchSize, $mergeBatchSize, $now, $replaceExisting, $reportProfile, $flushMergeBatch) {
            if ($currentPayload === null || !$currentPayload['first_name'] || !$currentPayload['last_name']) {
                $currentPayload = null;

                return;
            }

            $payload = $this->applyReportProfileToPayload($currentPayload, $reportProfile);

            if ($replaceExisting) {
                $attributes = $this->mergedBeneficiaryAttributes(null, $payload, $reportProfile);
                $databaseAttributes = $this->databaseReadyBeneficiaryAttributes($attributes);
                $databaseAttributes['created_at'] = $now;
                $databaseAttributes['updated_at'] = $now;
                $insertBatch[] = $databaseAttributes;
                $count++;

                if (count($insertBatch) >= $batchSize) {
                    DB::table('beneficiaries')->insert($insertBatch);
                    $insertBatch = [];
                }

                $currentPayload = null;

                return;
            }

            $mergeBatch[] = $payload;

            if (count($mergeBatch) >= $mergeBatchSize) {
                $flushMergeBatch();
            }

            $currentPayload = null;
        };

        DB::connection()->disableQueryLog();
        DB::transaction(function () use ($handle, $header, $columnMap, $getColumn, $commodityMetricsEnabled, $livestockMetricsEnabled, $commodityKeyByName, $cropNameIndex, $cropAreaIndex, &$currentGroupKey, &$currentPayload, &$insertBatch, &$flushCurrentPayload, $flushMergeBatch) {
            while (($row = fgetcsv($handle, 10000, ',')) !== false) {
                if (count($row) < count($header)) {
                    continue;
                }

                $payload = $this->beneficiaryPayloadFromRow($row, $columnMap, $getColumn, false, $livestockMetricsEnabled);

                if (!$payload['first_name'] || !$payload['last_name']) {
                    continue;
                }

                $payload['commodity_metrics'] = $commodityMetricsEnabled
                    ? $this->normalizedCommodityMetricFromRow($row, $cropNameIndex, $cropAreaIndex, $commodityKeyByName)
                    : [];

                $groupKey = $this->beneficiaryPayloadMergeKey($payload);

                if ($currentGroupKey !== null && $groupKey !== $currentGroupKey) {
                    $flushCurrentPayload();
                }

                $currentGroupKey = $groupKey;
                $currentPayload = $currentPayload === null
                    ? $payload
                    : $this->mergeCommodityRowPayload($currentPayload, $payload);
            }

            $flushCurrentPayload();
            $flushMergeBatch();

            if ($insertBatch !== []) {
                DB::table('beneficiaries')->insert($insertBatch);
                $insertBatch = [];
            }
        });

        return $count;
    }

    private function commodityKeyLookup(): array
    {
        $lookup = [];

        foreach (config('commodity_catalog', []) as $commodity) {
            foreach ($commodity['aliases'] ?? [] as $alias) {
                $lookup[$this->normalizeCommodityHeader($alias)] = $commodity['key'];
            }
        }

        return $lookup;
    }

    private function firstMappedColumnIndex(array $columnMap, array $aliases): ?int
    {
        foreach ($aliases as $alias) {
            $normalizedAlias = $this->normalizeCommodityHeader($alias);

            if (isset($columnMap[$normalizedAlias])) {
                return $columnMap[$normalizedAlias];
            }
        }

        return null;
    }

    private function normalizedCommodityMetricFromRow(array $row, int $cropNameIndex, int $cropAreaIndex, array $commodityKeyByName): array
    {
        $cropName = isset($row[$cropNameIndex])
            ? $this->normalizeCsvValue($row[$cropNameIndex])
            : null;

        if ($cropName === null) {
            return [];
        }

        $metric = isset($row[$cropAreaIndex])
            ? $this->parseCommodityMetricValue($row[$cropAreaIndex])
            : null;

        if ($metric === null || $metric <= 0) {
            return [];
        }

        $commodityKey = $commodityKeyByName[$this->normalizeCommodityHeader($cropName)] ?? null;

        return $commodityKey ? [$commodityKey => $metric] : [];
    }

    private function mergeCommodityRowPayload(array $base, array $next): array
    {
        foreach (['rsbsa_no', 'first_name', 'last_name', 'ext_name', 'barangay', 'municipality', 'province', 'birthday', 'gender'] as $field) {
            if (blank($base[$field] ?? null) && !blank($next[$field] ?? null)) {
                $base[$field] = $next[$field];
            }
        }

        foreach (['is_farmer', 'is_farmworker', 'is_fisherfolk', 'is_ip', 'is_pwd', 'is_4ps', 'is_agriyouth'] as $flag) {
            if (($base[$flag] ?? null) === null && ($next[$flag] ?? null) !== null) {
                $base[$flag] = $next[$flag];
            } elseif (($next[$flag] ?? null) === true) {
                $base[$flag] = true;
            }
        }

        foreach ($next['commodity_metrics'] ?? [] as $key => $value) {
            $base['commodity_metrics'][$key] = round((float) ($base['commodity_metrics'][$key] ?? 0) + (float) $value, 4);
        }

        foreach ($next['livestock_metrics'] ?? [] as $key => $value) {
            $base['livestock_metrics'][$key] = round((float) ($base['livestock_metrics'][$key] ?? 0) + (float) $value, 4);
        }

        return $base;
    }

    private function normalizeCsvValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;

        if ($value !== '' && !mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252,ISO-8859-1,ISO-8859-15');
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return in_array(strtolower($value), ['null', 'n/a', 'na'], true) ? null : $value;
    }

    private function toBoolean(?string $value): bool
    {
        return in_array(strtolower((string) $value), ['yes', '1', 'true', 'y'], true);
    }

    private function normalizeProvinceName(?string $value): ?string
    {
        if (blank($value)) {
            return $value;
        }

        $value = trim($value);

        $cities = ['Iligan City', 'Cagayan De Oro City', 'Cagayan de Oro City', 'City of Cagayan de Oro'];
        foreach ($cities as $city) {
            if (stripos($value, $city) !== false) {
                $value = str_ireplace($city, '', $value);
                $value = trim($value);
                break;
            }
        }

        $provinceMap = [
            'MISAMIS OCCIDENTAL' => 'Misamis Occidental',
            'MISAMIS ORIENTAL' => 'Misamis Oriental',
            'LANAO DEL NORTE' => 'Lanao del Norte',
            'LANAO DEL SUR' => 'Lanao del Sur',
            'MAGUINDANAO' => 'Maguindanao',
            'SULTAN KUDARAT' => 'Sultan Kudarat',
            'COTABATO' => 'Cotabato',
            'NORTH COTABATO' => 'North Cotabato',
            'SOUTH COTABATO' => 'South Cotabato',
            'SARAW' => 'Sarangani',
            'BUKIDNON' => 'Bukidnon',
            'CAMIGUIN' => 'Camiguin',
        ];

        $upperKey = strtoupper($value);
        if (isset($provinceMap[$upperKey])) {
            return $provinceMap[$upperKey];
        }

        return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }

    private function beneficiaryPayloadFromRow(array $row, array $columnMap, callable $getColumn, bool $commodityMetricsEnabled, bool $livestockMetricsEnabled): array
    {
        $firstName = $getColumn('first_name', $row);
        $lastName = $getColumn('last_name', $row);
        $gender = $this->normalizeGender($getColumn('gender', $row));
        $province = $getColumn('farmer_address_prv', $row);
        $municipality = $getColumn('farmer_address_mun', $row);

        return [
            'rsbsa_no' => $this->normalizeCsvValue($getColumn('rsbsa_no', $row)),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'ext_name' => $getColumn('ext_name', $row),
            'barangay' => $getColumn('farmer_address_bgy', $row),
            'municipality' => $municipality ? trim($municipality) : 'Unknown',
            'province' => $province ? trim($province) : 'Unknown',
            'birthday' => $this->parseDate($getColumn('birthday', $row)),
            'gender' => $gender ?? 'Male',
            'is_farmer' => $this->nullableBoolean($getColumn('farmer', $row)),
            'is_farmworker' => $this->nullableBoolean($getColumn('farmworker', $row)),
            'is_fisherfolk' => $this->nullableBoolean($getColumn('fisherfolk', $row)),
            'is_ip' => $this->nullableBoolean($getColumn('ip', $row)),
            'is_pwd' => $this->nullableBoolean($getColumn('pwd', $row)),
            'is_4ps' => $this->nullableBoolean($getColumn('4ps', $row)),
            'is_agriyouth' => $this->nullableBoolean($getColumn('agriyouth', $row)),
            'commodity_metrics' => $commodityMetricsEnabled ? $this->extractCommodityMetrics($row, $columnMap) : [],
            'livestock_metrics' => $livestockMetricsEnabled ? $this->extractLivestockMetrics($row, $columnMap) : [],
        ];
    }

    private function applyReportProfileToPayload(array $payload, string $reportProfile): array
    {
        if ((($payload['commodity_metrics'] ?? []) !== [] || ($payload['livestock_metrics'] ?? []) !== []) && $payload['is_farmer'] === null) {
            $payload['is_farmer'] = true;
        }

        return match ($reportProfile) {
            'ip_update' => array_merge($payload, ['is_ip' => true]),
            'four_ps_update' => array_merge($payload, ['is_4ps' => true]),
            'pwd_update' => array_merge($payload, ['is_pwd' => true]),
            default => $payload,
        };
    }

    private function findExistingBeneficiarySnapshotForMerge(array $payload, array $rsbsaIndex, array $identityIndex): ?array
    {
        if (!blank($payload['rsbsa_no'] ?? null)) {
            $existing = $rsbsaIndex[trim((string) $payload['rsbsa_no'])] ?? null;

            if ($existing) {
                return $existing;
            }
        }

        return $identityIndex[$this->beneficiaryIdentityKey($payload)] ?? null;
    }

    private function mergedBeneficiaryAttributes(?array $existing, array $payload, string $reportProfile): array
    {
        $attributes = array_merge([
            'rsbsa_no' => null,
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'ext_name' => null,
            'barangay' => null,
            'municipality' => 'Unknown',
            'province' => 'Unknown',
            'birthday' => null,
            'gender' => 'Male',
            'is_farmer' => false,
            'is_farmworker' => false,
            'is_fisherfolk' => false,
            'is_ip' => false,
            'is_pwd' => false,
            'is_4ps' => false,
            'is_agriyouth' => false,
            'commodity_metrics' => [],
            'livestock_metrics' => [],
        ], $existing ?? []);

        foreach (['rsbsa_no', 'first_name', 'last_name', 'ext_name', 'barangay', 'municipality', 'province', 'birthday', 'gender'] as $field) {
            if ($payload[$field] !== null && $payload[$field] !== '') {
                $attributes[$field] = $payload[$field];
            }
        }

        $mutableFlags = match ($reportProfile) {
            'ip_update' => ['is_ip'],
            'four_ps_update' => ['is_4ps'],
            'pwd_update' => ['is_pwd'],
            default => ['is_farmer', 'is_farmworker', 'is_fisherfolk', 'is_ip', 'is_pwd', 'is_4ps', 'is_agriyouth'],
        };

        foreach ($mutableFlags as $flag) {
            if ($payload[$flag] !== null) {
                $attributes[$flag] = $payload[$flag];
            }
        }

        $existingCommodityMetrics = is_array($attributes['commodity_metrics'] ?? null) ? $attributes['commodity_metrics'] : [];
        if (($payload['commodity_metrics'] ?? []) !== []) {
            $attributes['commodity_metrics'] = array_merge($existingCommodityMetrics, $payload['commodity_metrics']);
        } else {
            $attributes['commodity_metrics'] = $existingCommodityMetrics;
        }

        $existingLivestockMetrics = is_array($attributes['livestock_metrics'] ?? null) ? $attributes['livestock_metrics'] : [];
        if (($payload['livestock_metrics'] ?? []) !== []) {
            $attributes['livestock_metrics'] = array_merge($existingLivestockMetrics, $payload['livestock_metrics']);
        } else {
            $attributes['livestock_metrics'] = $existingLivestockMetrics;
        }

        return $attributes;
    }

    private function flushBeneficiaryMergeBatch(array $payloads, string $reportProfile, int &$count): void
    {
        $payloads = $this->compactBeneficiaryMergePayloads($payloads);

        if ($payloads === []) {
            return;
        }

        [$rsbsaIndex, $identityIndex] = $this->existingBeneficiarySnapshotsForPayloads($payloads);
        $insertBatch = [];
        $now = now()->format('Y-m-d H:i:s');
        $touchedExistingIds = [];

        foreach ($payloads as $payload) {
            $existing = $this->findExistingBeneficiarySnapshotForMerge($payload, $rsbsaIndex, $identityIndex);
            $attributes = $this->mergedBeneficiaryAttributes($existing, $payload, $reportProfile);

            if ($existing) {
                $databaseAttributes = $this->databaseReadyBeneficiaryAttributes($attributes);
                Beneficiary::query()->whereKey($existing['id'])->update($databaseAttributes);
                $attributes['id'] = $existing['id'];
                $attributes['created_at'] = $existing['created_at'] ?? null;

                $this->rememberBeneficiarySnapshot($attributes, $rsbsaIndex, $identityIndex);

                $beneficiaryId = (int) $attributes['id'];
                if (!isset($touchedExistingIds[$beneficiaryId])) {
                    $touchedExistingIds[$beneficiaryId] = true;
                    $count++;
                }

                continue;
            }

            $databaseAttributes = $this->databaseReadyBeneficiaryAttributes($attributes);
            $databaseAttributes['created_at'] = $now;
            $databaseAttributes['updated_at'] = $now;
            $insertBatch[] = $databaseAttributes;
            $count++;
        }

        foreach (array_chunk($insertBatch, self::IMPORT_BATCH_SIZE) as $chunk) {
            DB::table('beneficiaries')->insert($chunk);
        }
    }

    private function compactBeneficiaryMergePayloads(array $payloads): array
    {
        $compacted = [];

        foreach ($payloads as $payload) {
            $key = $this->beneficiaryPayloadMergeKey($payload);
            $compacted[$key] = isset($compacted[$key])
                ? $this->mergeCommodityRowPayload($compacted[$key], $payload)
                : $payload;
        }

        return array_values($compacted);
    }

    private function beneficiaryPayloadMergeKey(array $payload): string
    {
        if (!blank($payload['rsbsa_no'] ?? null)) {
            return 'rsbsa:' . trim((string) $payload['rsbsa_no']);
        }

        return 'identity:' . $this->beneficiaryIdentityKey($payload);
    }

    private function existingBeneficiarySnapshotsForPayloads(array $payloads): array
    {
        $rsbsaIndex = [];
        $identityIndex = [];
        $rsbsaNumbers = [];
        $identityPayloads = [];

        foreach ($payloads as $payload) {
            if (!blank($payload['rsbsa_no'] ?? null)) {
                $rsbsaNumbers[trim((string) $payload['rsbsa_no'])] = true;

                continue;
            }

            $identityPayloads[] = $payload;
        }

        $selectColumns = $this->beneficiarySnapshotSelectColumns();

        foreach (array_chunk(array_keys($rsbsaNumbers), 1000) as $chunk) {
            Beneficiary::query()
                ->select($selectColumns)
                ->whereIn('rsbsa_no', $chunk)
                ->orderBy('id')
                ->get()
                ->each(function (Beneficiary $beneficiary) use (&$rsbsaIndex, &$identityIndex) {
                    $this->rememberBeneficiarySnapshot(
                        $this->beneficiarySnapshotFromModel($beneficiary),
                        $rsbsaIndex,
                        $identityIndex
                    );
                });
        }

        if ($identityPayloads === []) {
            return [$rsbsaIndex, $identityIndex];
        }

        $identityKeys = [];
        $firstNames = [];
        $lastNames = [];

        foreach ($identityPayloads as $payload) {
            if (blank($payload['first_name'] ?? null) || blank($payload['last_name'] ?? null)) {
                continue;
            }

            $identityKeys[$this->beneficiaryIdentityKey($payload)] = true;
            $firstNames[(string) $payload['first_name']] = true;
            $lastNames[(string) $payload['last_name']] = true;
        }

        if ($identityKeys === [] || $firstNames === [] || $lastNames === []) {
            return [$rsbsaIndex, $identityIndex];
        }

        foreach (array_chunk(array_keys($firstNames), 500) as $firstNameChunk) {
            foreach (array_chunk(array_keys($lastNames), 500) as $lastNameChunk) {
                Beneficiary::query()
                    ->select($selectColumns)
                    ->whereIn('first_name', $firstNameChunk)
                    ->whereIn('last_name', $lastNameChunk)
                    ->orderBy('id')
                    ->get()
                    ->each(function (Beneficiary $beneficiary) use (&$rsbsaIndex, &$identityIndex, $identityKeys) {
                        $snapshot = $this->beneficiarySnapshotFromModel($beneficiary);

                        if (isset($identityKeys[$this->beneficiaryIdentityKey($snapshot)])) {
                            $this->rememberBeneficiarySnapshot($snapshot, $rsbsaIndex, $identityIndex);
                        }
                    });
            }
        }

        return [$rsbsaIndex, $identityIndex];
    }

    private function beneficiarySnapshotSelectColumns(): array
    {
        $selectColumns = [
            'id',
            'rsbsa_no',
            'first_name',
            'last_name',
            'ext_name',
            'barangay',
            'municipality',
            'province',
            'birthday',
            'gender',
            'is_farmer',
            'is_farmworker',
            'is_fisherfolk',
            'is_ip',
            'is_pwd',
            'is_4ps',
            'is_agriyouth',
            'created_at',
        ];

        if ($this->hasCommodityMetricsColumn()) {
            $selectColumns[] = 'commodity_metrics';
        }

        if ($this->hasLivestockMetricsColumn()) {
            $selectColumns[] = 'livestock_metrics';
        }

        return $selectColumns;
    }

    private function beneficiarySnapshotFromModel(Beneficiary $beneficiary): array
    {
        $snapshot = $beneficiary->toArray();
        $snapshot['birthday'] = $this->dateForDatabase($beneficiary->birthday);
        $snapshot['commodity_metrics'] = is_array($beneficiary->commodity_metrics ?? null) ? $beneficiary->commodity_metrics : [];
        $snapshot['livestock_metrics'] = is_array($beneficiary->livestock_metrics ?? null) ? $beneficiary->livestock_metrics : [];
        $snapshot['created_at'] = optional($beneficiary->created_at)->format('Y-m-d H:i:s');

        return $snapshot;
    }

    private function existingBeneficiaryIndexes(): array
    {
        $rsbsaIndex = [];
        $identityIndex = [];
        $selectColumns = $this->beneficiarySnapshotSelectColumns();

        Beneficiary::query()
            ->select($selectColumns)
            ->orderBy('id')
            ->chunkById(1000, function ($beneficiaries) use (&$rsbsaIndex, &$identityIndex) {
                foreach ($beneficiaries as $beneficiary) {
                    $this->rememberBeneficiarySnapshot(
                        $this->beneficiarySnapshotFromModel($beneficiary),
                        $rsbsaIndex,
                        $identityIndex
                    );
                }
            });

        return [$rsbsaIndex, $identityIndex];
    }

    private function rememberBeneficiarySnapshot(array $attributes, array &$rsbsaIndex, array &$identityIndex): void
    {
        if (!blank($attributes['rsbsa_no'] ?? null)) {
            $rsbsaIndex[trim((string) $attributes['rsbsa_no'])] = $attributes;
        }

        $identityIndex[$this->beneficiaryIdentityKey($attributes)] = $attributes;
    }

    private function beneficiaryIdentityKey(array $attributes): string
    {
        return implode('|', [
            $this->normalizeMergeKeyPart($attributes['first_name'] ?? null),
            $this->normalizeMergeKeyPart($attributes['last_name'] ?? null),
            $this->normalizeMergeKeyPart($attributes['province'] ?? null),
            $this->normalizeMergeKeyPart($attributes['municipality'] ?? null),
            $this->normalizeMergeKeyPart($attributes['ext_name'] ?? null),
            $this->normalizeMergeKeyPart($attributes['barangay'] ?? null),
        ]);
    }

    private function normalizeMergeKeyPart(mixed $value): string
    {
        return mb_strtolower(trim((string) ($value ?? '')), 'UTF-8');
    }

    private function databaseReadyBeneficiaryAttributes(array $attributes): array
    {
        $databaseAttributes = $attributes;
        unset($databaseAttributes['id'], $databaseAttributes['created_at']);
        $databaseAttributes['birthday'] = $this->dateForDatabase($databaseAttributes['birthday'] ?? null);

        if ($this->hasCommodityMetricsColumn()) {
            $databaseAttributes['commodity_metrics'] = ($attributes['commodity_metrics'] ?? []) !== []
                ? json_encode($attributes['commodity_metrics'], JSON_UNESCAPED_UNICODE)
                : null;
        } else {
            unset($databaseAttributes['commodity_metrics']);
        }

        if ($this->hasLivestockMetricsColumn()) {
            $databaseAttributes['livestock_metrics'] = ($attributes['livestock_metrics'] ?? []) !== []
                ? json_encode($attributes['livestock_metrics'], JSON_UNESCAPED_UNICODE)
                : null;
        } else {
            unset($databaseAttributes['livestock_metrics']);
        }

        $databaseAttributes['updated_at'] = now()->format('Y-m-d H:i:s');

        return $databaseAttributes;
    }

    private function dateForDatabase(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $this->parseDate(is_string($value) ? $value : null);
    }

    private function normalizeGender(?string $gender): ?string
    {
        if ($gender === null) {
            return null;
        }

        $gender = ucfirst(strtolower(trim($gender)));

        return in_array($gender, ['Male', 'Female'], true) ? $gender : null;
    }

    private function nullableBoolean(?string $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));

        if ($normalized === '') {
            return null;
        }

        if (in_array($normalized, ['yes', '1', 'true', 'y'], true)) {
            return true;
        }

        if (in_array($normalized, ['no', '0', 'false', 'n'], true)) {
            return false;
        }

        return null;
    }

    private function reportProfileLabel(string $reportProfile): string
    {
        return match ($reportProfile) {
            'livelihood_update' => 'Farmers, fisherfolk, farm workers, and agripreneurs report',
            'ip_update' => 'Indigenous Peoples report',
            'four_ps_update' => 'Pantawid Pamilyang Pilipino Program report',
            'pwd_update' => 'PWD report',
            default => 'Full registry report',
        };
    }

    private function duplicateRsbsaNumbers()
    {
        return Beneficiary::query()
            ->select('rsbsa_no')
            ->whereNotNull('rsbsa_no')
            ->where('rsbsa_no', '!=', '')
            ->groupBy('rsbsa_no')
            ->havingRaw('COUNT(*) > 1')
            ->orderByRaw('COUNT(*) DESC')
            ->pluck('rsbsa_no');
    }

    private function duplicateGroupSizes($rsbsaNumbers): array
    {
        $rsbsaNumbers = collect($rsbsaNumbers)
            ->filter(fn ($rsbsaNo) => !blank($rsbsaNo))
            ->values();

        if ($rsbsaNumbers->isEmpty()) {
            return [];
        }

        return Beneficiary::query()
            ->select('rsbsa_no')
            ->selectRaw('COUNT(*) as records_count')
            ->whereIn('rsbsa_no', $rsbsaNumbers)
            ->groupBy('rsbsa_no')
            ->pluck('records_count', 'rsbsa_no')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    private function newestDuplicateRecordIds($rsbsaNumbers): array
    {
        $rsbsaNumbers = collect($rsbsaNumbers)
            ->filter(fn ($rsbsaNo) => !blank($rsbsaNo))
            ->values();

        if ($rsbsaNumbers->isEmpty()) {
            return [];
        }

        $records = Beneficiary::query()
            ->whereIn('rsbsa_no', $rsbsaNumbers)
            ->orderBy('rsbsa_no')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'rsbsa_no']);

        $keepRecordIds = [];

        foreach ($records as $record) {
            if (!isset($keepRecordIds[$record->rsbsa_no])) {
                $keepRecordIds[$record->rsbsa_no] = $record->id;
            }
        }

        return array_values($keepRecordIds);
    }

    private function resolveDuplicateNumbers($rsbsaNumbers): array
    {
        $rsbsaNumbers = collect($rsbsaNumbers)
            ->filter(fn ($rsbsaNo) => !blank($rsbsaNo))
            ->values();

        if ($rsbsaNumbers->isEmpty()) {
            return [
                'groups' => 0,
                'deleted_records' => 0,
            ];
        }

        $records = Beneficiary::query()
            ->whereIn('rsbsa_no', $rsbsaNumbers)
            ->orderBy('rsbsa_no')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'rsbsa_no']);

        $keptGroups = [];
        $resolvedGroups = [];
        $idsToDelete = [];

        foreach ($records as $record) {
            if (!isset($keptGroups[$record->rsbsa_no])) {
                $keptGroups[$record->rsbsa_no] = $record->id;
                continue;
            }

            $resolvedGroups[$record->rsbsa_no] = true;
            $idsToDelete[] = $record->id;
        }

        if ($idsToDelete === []) {
            return [
                'groups' => 0,
                'deleted_records' => 0,
            ];
        }

        DB::transaction(function () use ($idsToDelete) {
            collect($idsToDelete)
                ->chunk(1000)
                ->each(function ($chunk) {
                    Beneficiary::query()->whereIn('id', $chunk->all())->delete();
                });
        });

        return [
            'groups' => count($resolvedGroups),
            'deleted_records' => count($idsToDelete),
        ];
    }

    private function validatedCommodityFilters(Request $request): array
    {
        return Validator::make($request->all(), [
            'region' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:150',
            'municipality' => 'nullable|string|max:150',
            'commodities' => 'nullable|array',
            'commodities.*' => 'string|max:100',
        ])->validate();
    }

    private function validatedLivestockFilters(Request $request): array
    {
        return Validator::make($request->all(), [
            'region' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:150',
            'municipality' => 'nullable|string|max:150',
            'commodities' => 'nullable|array',
            'commodities.*' => 'string|max:100',
        ])->validate();
    }

    private function extractCommodityMetrics(array $row, array $columnMap): array
    {
        $metrics = [];

        foreach (config('commodity_catalog', []) as $commodity) {
            $metric = $this->firstMatchingCommodityMetricValue($row, $columnMap, $commodity['aliases'] ?? []);

            if ($metric !== null && $metric > 0) {
                $metrics[$commodity['key']] = $metric;
            }
        }

        if ($metrics === []) {
            $metrics = $this->extractNormalizedCommodityRowMetric($row, $columnMap);
        }

        return $metrics;
    }

    private function extractLivestockMetrics(array $row, array $columnMap): array
    {
        $metrics = [];

        foreach (config('livestock_catalog', []) as $livestock) {
            $metric = $this->firstMatchingCommodityMetricValue($row, $columnMap, $livestock['aliases'] ?? []);

            if ($metric !== null && $metric > 0) {
                $metrics[$livestock['key']] = $metric;
            }
        }

        return $metrics;
    }

    private function firstMatchingCommodityMetricValue(array $row, array $columnMap, array $aliases): ?float
    {
        foreach ($aliases as $alias) {
            $normalizedAlias = $this->normalizeCommodityHeader($alias);

            if (isset($columnMap[$normalizedAlias], $row[$columnMap[$normalizedAlias]])) {
                return $this->parseCommodityMetricValue($row[$columnMap[$normalizedAlias]]);
            }
        }

        return null;
    }

    private function extractNormalizedCommodityRowMetric(array $row, array $columnMap): array
    {
        $cropName = $this->firstMatchingColumnValue($row, $columnMap, [
            'cropname',
            'crop name',
            'commodity',
            'commodity name',
        ]);

        if ($cropName === null) {
            return [];
        }

        $metric = $this->firstMatchingCommodityMetricValue($row, $columnMap, [
            'crop_area',
            'crop area',
            'area',
            'verified_area(for_testing)',
            'verified area for testing',
            'verified_area',
            'verified area',
        ]);

        if ($metric === null || $metric <= 0) {
            return [];
        }

        $normalizedCropName = $this->normalizeCommodityHeader($cropName);

        foreach (config('commodity_catalog', []) as $commodity) {
            $aliases = $commodity['aliases'] ?? [];

            foreach ($aliases as $alias) {
                if ($this->normalizeCommodityHeader($alias) === $normalizedCropName) {
                    return [$commodity['key'] => $metric];
                }
            }
        }

        return [];
    }

    private function firstMatchingColumnValue(array $row, array $columnMap, array $aliases): ?string
    {
        foreach ($aliases as $alias) {
            $normalizedAlias = $this->normalizeCommodityHeader($alias);

            if (isset($columnMap[$normalizedAlias], $row[$columnMap[$normalizedAlias]])) {
                return $this->normalizeCsvValue($row[$columnMap[$normalizedAlias]]);
            }
        }

        return null;
    }

    private function parseCommodityMetricValue(mixed $value): ?float
    {
        $normalized = $this->normalizeCsvValue($value);

        if ($normalized === null) {
            return null;
        }

        $lowerValue = strtolower($normalized);

        if (in_array($lowerValue, ['yes', 'true', 'y'], true)) {
            return 1.0;
        }

        $numeric = str_replace(',', '', $normalized);

        return is_numeric($numeric) ? (float) $numeric : null;
    }

    private function normalizeCommodityHeader(string $value): string
    {
        $normalized = strtolower($value);
        $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $normalized) ?? $normalized;

        return trim(preg_replace('/\s+/', ' ', $normalized) ?? $normalized);
    }

    private function hasNormalizedCommodityRows(array $columnMap): bool
    {
        return isset($columnMap['cropname']) && (
            isset($columnMap['crop area'])
            || isset($columnMap['crop_area'])
            || isset($columnMap['verified area for testing'])
            || isset($columnMap['verified_area(for_testing)'])
            || isset($columnMap['verified area'])
            || isset($columnMap['verified_area'])
        );
    }

    private function hasCommodityMetricsColumn(): bool
    {
        static $exists;

        if ($exists !== null) {
            return $exists;
        }

        return $exists = Schema::hasColumn('beneficiaries', 'commodity_metrics');
    }

    private function hasLivestockMetricsColumn(): bool
    {
        static $exists;

        if ($exists !== null) {
            return $exists;
        }

        return $exists = Schema::hasColumn('beneficiaries', 'livestock_metrics');
    }
}
