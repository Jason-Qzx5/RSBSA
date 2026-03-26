<?php

namespace App\Http\Controllers;

use App\Models\Beneficiary;
use App\Models\File;
use App\Services\PsgcLocationService;
use App\Services\RsbsaDashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly RsbsaDashboardService $dashboardService,
        private readonly PsgcLocationService $locationService,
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

    public function uploadForm()
    {
        return view('rsbsa.upload', [
            'uploadHistory' => File::query()->latest()->take(10)->get(),
        ]);
    }

    public function uploadStore(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:51200',
            'description' => 'nullable|string|max:1000',
            'import_data' => 'nullable|boolean',
        ], [
            'file.max' => 'The file must not exceed 50MB.',
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];
        $fileName = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('public/uploads', $fileName);
        $shouldImport = (bool) ($validated['import_data'] ?? false);

        $history = File::create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'status' => 'uploaded',
            'description' => $validated['description'] ?? null,
            'imported_records' => 0,
        ]);

        try {
            if ($shouldImport && $this->supportsImport($file)) {
                $importCount = $this->importBeneficiariesFast($file);

                $history->update([
                    'status' => 'imported',
                    'imported_records' => $importCount,
                    'description' => trim(($validated['description'] ?? '') . ' (' . $importCount . ' records imported)'),
                ]);

                return $this->uploadResponse($request, [
                    'message' => "File uploaded successfully. {$importCount} records imported.",
                    'history' => $history->fresh(),
                ]);
            }

            if ($shouldImport) {
                $history->update([
                    'status' => 'stored_only',
                    'upload_error' => 'File stored successfully, but only CSV/TXT files can be imported in this build.',
                ]);
            }

            return $this->uploadResponse($request, [
                'message' => 'File uploaded successfully.',
                'history' => $history->fresh(),
            ]);
        } catch (\Throwable $exception) {
            $history->update([
                'status' => 'failed',
                'upload_error' => $exception->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The file was uploaded, but import failed.',
                    'error' => $exception->getMessage(),
                    'history' => $history->fresh(),
                ], 422);
            }

            return redirect()
                ->route('rsbsa.upload')
                ->with('error', 'The file was uploaded, but import failed: ' . $exception->getMessage());
        }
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
        $search = $request->get('search', '');
        
        $duplicates = Beneficiary::query()
            ->selectRaw('rsbsa_no, COUNT(*) as count')
            ->whereNotNull('rsbsa_no')
            ->where('rsbsa_no', '!=', '')
            ->groupBy('rsbsa_no')
            ->having('count', '>', 1)
            ->orderByDesc('count')
            ->pluck('rsbsa_no');
        
        $query = Beneficiary::query()
            ->whereIn('rsbsa_no', $duplicates)
            ->orderBy('rsbsa_no')
            ->orderBy('created_at', 'desc');
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('rsbsa_no', 'like', "%{$search}%");
            });
        }
        
        $records = $query->paginate(20);
        
        return view('rsbsa.duplicates', [
            'duplicates' => $records,
            'search' => $search,
            'totalDuplicates' => $duplicates->count(),
        ]);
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

    private function uploadResponse(Request $request, array $payload)
    {
        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()->route('rsbsa.upload')->with('success', $payload['message']);
    }

    private function supportsImport(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true);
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
            }
        }

        $getColumn = function (string $name, array $row) use ($columnMap): ?string {
            $lowerName = strtolower($name);

            if (isset($columnMap[$lowerName], $row[$columnMap[$lowerName]])) {
                return $this->normalizeCsvValue($row[$columnMap[$lowerName]]);
            }

            return null;
        };

        $count = 0;
        $duplicates = 0;
        $batchSize = 1000;
        $batch = [];
        $now = now()->format('Y-m-d H:i:s');
        $rsbsaNumbers = [];

        $existingRsbsaNos = Beneficiary::whereNotNull('rsbsa_no')
            ->where('rsbsa_no', '!=', '')
            ->pluck('rsbsa_no')
            ->map(fn($v) => trim($v))
            ->filter()
            ->toArray();

        DB::transaction(function () use ($handle, $header, $getColumn, &$count, &$duplicates, &$batch, $batchSize, $now, $existingRsbsaNos, &$rsbsaNumbers) {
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
                    if (in_array($rsbsaNo, $existingRsbsaNos, true) || in_array($rsbsaNo, $rsbsaNumbers, true)) {
                        $duplicates++;
                        continue;
                    }
                    $rsbsaNumbers[] = $rsbsaNo;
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

                $batch[] = [
                    'rsbsa_no' => $rsbsaNo,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'ext_name' => $getColumn('ext_name', $row),
                    'barangay' => $getColumn('farmer_address_bgy', $row),
                    'municipality' => $municipality ? $this->normalizeProvinceName($municipality) : 'Unknown',
                    'province' => $province ? $this->normalizeProvinceName($province) : 'Unknown',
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

                $count++;

                if (count($batch) >= $batchSize) {
                    Beneficiary::insert($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                Beneficiary::insert($batch);
            }
        });

        if ($duplicates > 0) {
            session()->flash('warning', "{$duplicates} duplicate RSBSA number(s) were skipped.");
        }

        fclose($handle);

        return $count;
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
}
