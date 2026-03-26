<?php

namespace App\Services;

use App\Models\Beneficiary;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;

class RsbsaDashboardService
{
    public function analytics(array $filters): array
    {
        return Cache::remember(
            $this->analyticsCacheKey($filters),
            now()->addSeconds(30),
            fn () => $this->buildAnalytics($filters)
        );
    }

    private function buildAnalytics(array $filters): array
    {
        $query = Beneficiary::query()->applyDashboardFilters($filters);

        $provinceChart = $this->groupChartData(clone $query, 'province');
        $municipalityChart = $this->groupChartData(clone $query, 'municipality');
        $barangayChart = filled($filters['municipality'] ?? null)
            ? $this->groupChartData(clone $query, 'barangay')
            : ['labels' => [], 'data' => []];

        $summary = $this->summaryCounts(clone $query);

        $livelihoodCounts = [
            'Farmer' => $summary['farmers'],
            'Fisherfolk' => $summary['fisherfolk'],
            'Farm Worker' => $summary['farmworkers'],
            'AGRIYOUTH' => $summary['agriyouth'],
        ];

        $genderCounts = [
            'Male' => $summary['male'],
            'Female' => $summary['female'],
        ];

        $categoryCounts = [
            '4Ps' => $summary['four_ps'],
            'IPs' => $summary['ip'],
            'PWD' => $summary['pwd'],
            'AGRIYOUTH' => $summary['agriyouth'],
        ];

        $sexByAgeChart = $this->sexByAgeChartData(clone $query);

        return [
            'stats' => [
                'total' => $summary['total'],
                'farmers' => $summary['farmers'],
                'fisherfolk' => $summary['fisherfolk'],
                'farmworkers' => $summary['farmworkers'],
                'four_ps' => $summary['four_ps'],
            ],
            'charts' => [
                'province' => $provinceChart,
                'municipality' => $municipalityChart,
                'barangay' => $barangayChart,
                'livelihood' => [
                    'labels' => array_keys($livelihoodCounts),
                    'data' => array_values($livelihoodCounts),
                ],
                'gender' => [
                    'labels' => array_keys($genderCounts),
                    'data' => array_values($genderCounts),
                ],
                'category' => [
                    'labels' => array_keys($categoryCounts),
                    'data' => array_values($categoryCounts),
                ],
                'sex_by_age' => $sexByAgeChart,
            ],
        ];
    }

    public function records(array $filters): LengthAwarePaginator
    {
        $perPage = max(5, min((int) ($filters['per_page'] ?? 10), 50));

        return Beneficiary::query()
            ->applyDashboardFilters($filters)
            ->select([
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
            ])
            ->orderForDashboard($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')
            ->paginate($perPage)
            ->through(fn (Beneficiary $beneficiary) => [
                'id' => $beneficiary->id,
                'rsbsa_no' => $beneficiary->rsbsa_no,
                'first_name' => $beneficiary->first_name,
                'last_name' => $beneficiary->last_name,
                'ext_name' => $beneficiary->ext_name,
                'name' => $beneficiary->name,
                'farmer_address' => [
                    'barangay' => $beneficiary->barangay,
                    'municipality' => $beneficiary->municipality,
                    'province' => $beneficiary->province,
                ],
                'province' => $beneficiary->province,
                'municipality' => $beneficiary->municipality,
                'barangay' => $beneficiary->barangay,
                'birthday' => optional($beneficiary->birthday)->format('Y-m-d'),
                'gender' => $beneficiary->gender,
                'farmer' => $beneficiary->is_farmer,
                'farmworker' => $beneficiary->is_farmworker,
                'fisherfolk' => $beneficiary->is_fisherfolk,
                'ip' => $beneficiary->is_ip,
                'pwd' => $beneficiary->is_pwd,
                'four_ps' => $beneficiary->is_4ps,
                'agriyouth' => $beneficiary->is_agriyouth,
                'livelihood' => $beneficiary->livelihood,
                'category' => $beneficiary->category,
            ]);
    }

    public function exportRows(array $filters): Collection
    {
        return Beneficiary::query()
            ->applyDashboardFilters($filters)
            ->orderForDashboard($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')
            ->get()
            ->map(fn (Beneficiary $beneficiary) => [
                'RSBSA No' => $beneficiary->rsbsa_no,
                'First Name' => $beneficiary->first_name,
                'Last Name' => $beneficiary->last_name,
                'Extension Name' => $beneficiary->ext_name,
                'Province' => $beneficiary->province,
                'Municipality' => $beneficiary->municipality,
                'Barangay' => $beneficiary->barangay,
                'Gender' => $beneficiary->gender,
                'Birthday' => $beneficiary->birthday,
                'Livelihood' => $beneficiary->livelihood,
                'Category' => $beneficiary->category,
            ]);
    }

    private function groupChartData(Builder $query, string $column): array
    {
        $driver = $query->getConnection()->getDriverName();
        
        if ($driver === 'mysql') {
            $rows = $query
                ->toBase()
                ->selectRaw("UPPER(" . $column . ") as province_upper, " . $column . " as province_original, COUNT(*) as total")
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->groupByRaw("UPPER(" . $column . "), " . $column)
                ->orderByDesc('total')
                ->orderBy('province_original')
                ->limit(12)
                ->get();
                
            return [
                'labels' => $rows->pluck('province_original')->values()->all(),
                'data' => $rows->pluck('total')->map(fn ($value) => (int) $value)->values()->all(),
            ];
        }
        
        $rows = $query
            ->toBase()
            ->selectRaw($column . ', COUNT(*) as total')
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->groupBy($column)
            ->orderByDesc('total')
            ->orderBy($column)
            ->limit(12)
            ->get();

        return [
            'labels' => $rows->pluck($column)->values()->all(),
            'data' => $rows->pluck('total')->map(fn ($value) => (int) $value)->values()->all(),
        ];
    }

    private function summaryCounts(Builder $query): array
    {
        $summary = $query
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_farmer = 1 THEN 1 ELSE 0 END) as farmers')
            ->selectRaw('SUM(CASE WHEN is_fisherfolk = 1 THEN 1 ELSE 0 END) as fisherfolk')
            ->selectRaw('SUM(CASE WHEN is_farmworker = 1 THEN 1 ELSE 0 END) as farmworkers')
            ->selectRaw('SUM(CASE WHEN is_agriyouth = 1 THEN 1 ELSE 0 END) as agriyouth')
            ->selectRaw('SUM(CASE WHEN is_4ps = 1 THEN 1 ELSE 0 END) as four_ps')
            ->selectRaw('SUM(CASE WHEN is_ip = 1 THEN 1 ELSE 0 END) as ip')
            ->selectRaw('SUM(CASE WHEN is_pwd = 1 THEN 1 ELSE 0 END) as pwd')
            ->selectRaw("SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male")
            ->selectRaw("SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female")
            ->first();

        return [
            'total' => (int) ($summary->total ?? 0),
            'farmers' => (int) ($summary->farmers ?? 0),
            'fisherfolk' => (int) ($summary->fisherfolk ?? 0),
            'farmworkers' => (int) ($summary->farmworkers ?? 0),
            'agriyouth' => (int) ($summary->agriyouth ?? 0),
            'four_ps' => (int) ($summary->four_ps ?? 0),
            'ip' => (int) ($summary->ip ?? 0),
            'pwd' => (int) ($summary->pwd ?? 0),
            'male' => (int) ($summary->male ?? 0),
            'female' => (int) ($summary->female ?? 0),
        ];
    }

    private function sexByAgeChartData(Builder $query): array
    {
        $labels = ['18 Below', '18-25', '26-35', '36-45', '46-59', '60-90'];
        $maleData = array_fill(0, count($labels), 0);
        $femaleData = array_fill(0, count($labels), 0);

        $ageExpression = $this->databaseAgeExpression();
        $bracketExpression = <<<SQL
CASE
    WHEN {$ageExpression} < 0 THEN NULL
    WHEN {$ageExpression} < 18 THEN '18 Below'
    WHEN {$ageExpression} <= 25 THEN '18-25'
    WHEN {$ageExpression} <= 35 THEN '26-35'
    WHEN {$ageExpression} <= 45 THEN '36-45'
    WHEN {$ageExpression} <= 59 THEN '46-59'
    ELSE '60-90'
END
SQL;

        $rows = $query
            ->toBase()
            ->selectRaw("{$bracketExpression} as bracket, gender, COUNT(*) as total")
            ->whereNotNull('birthday')
            ->whereIn('gender', ['Male', 'Female'])
            ->groupByRaw("{$bracketExpression}, gender")
            ->get();

        $labelIndex = array_flip($labels);

        foreach ($rows as $row) {
            $bracket = $row->bracket ?? null;

            if (!isset($labelIndex[$bracket])) {
                continue;
            }

            $bracketIndex = $labelIndex[$bracket];
            $total = (int) ($row->total ?? 0);

            if (($row->gender ?? null) === 'Male') {
                $maleData[$bracketIndex] = $total;
                continue;
            }

            if (($row->gender ?? null) === 'Female') {
                $femaleData[$bracketIndex] = $total;
            }
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Male',
                    'data' => $maleData,
                ],
                [
                    'label' => 'Female',
                    'data' => $femaleData,
                ],
            ],
        ];
    }

    private function databaseAgeExpression(): string
    {
        return match (Beneficiary::query()->getConnection()->getDriverName()) {
            'sqlite' => "CAST((julianday('now') - julianday(birthday)) / 365.25 AS INTEGER)",
            default => 'TIMESTAMPDIFF(YEAR, birthday, CURDATE())',
        };
    }

    private function analyticsCacheKey(array $filters): string
    {
        ksort($filters);

        return 'rsbsa-dashboard:analytics:' . md5(json_encode($filters));
    }
}
