<?php

namespace App\Services;

use App\Models\Beneficiary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class LivestockStatisticsService
{
    private const CACHE_SECONDS = 30;

    private const REGION_LABEL = 'RFO X';

    private ?bool $livestockMetricsColumnExists = null;

    public function __construct(
        private readonly PsgcLocationService $locationService,
    ) {
    }

    public function defaultFilters(): array
    {
        return [
            'region' => self::REGION_LABEL,
            'province' => '',
            'municipality' => '',
            'commodities' => collect($this->catalog())->pluck('key')->take(7)->all(),
        ];
    }

    public function catalog(): array
    {
        return collect(config('livestock_catalog', []))
            ->map(fn (array $commodity) => [
                'key' => $commodity['key'],
                'label' => $commodity['label'],
            ])
            ->values()
            ->all();
    }

    public function payload(array $filters): array
    {
        $filters['region'] = self::REGION_LABEL;
        $selectedCommodityKeys = $this->selectedCommodityKeys($filters);

        $cacheKey = 'rsbsa-livestock:' . md5(json_encode([
            'filters' => $filters,
            'selected' => $selectedCommodityKeys,
            'has_column' => $this->hasLivestockMetricsColumn(),
        ]));

        return Cache::remember($cacheKey, now()->addSeconds(self::CACHE_SECONDS), function () use ($filters, $selectedCommodityKeys) {
            $catalog = collect($this->catalog())->keyBy('key');
            $baseQuery = $this->filteredBeneficiaries($filters);
            $summary = $this->summary(clone $baseQuery, $selectedCommodityKeys);
            $hasCommodityData = $summary['commodity_tagged_records'] > 0;
            $commodityTotals = $hasCommodityData
                ? (array) ($this->aggregateCommodityValues(clone $baseQuery, $selectedCommodityKeys)->first() ?? [])
                : array_fill_keys($selectedCommodityKeys, 0);
            $rows = $hasCommodityData
                ? $this->hierarchyRows($filters, $selectedCommodityKeys)
                : $this->hierarchyRowsWithoutCommodityData($filters, $selectedCommodityKeys);

            $topCommodities = collect($selectedCommodityKeys)
                ->map(function (string $key) use ($catalog, $commodityTotals) {
                    return [
                        'key' => $key,
                        'label' => $catalog[$key]['label'] ?? $key,
                        'value' => (float) ($commodityTotals[$key] ?? 0),
                    ];
                })
                ->sortByDesc('value')
                ->values();

            $topLocations = collect($rows)
                ->filter(fn (array $row) => $row['level'] !== 'region')
                ->sortByDesc('total')
                ->take(8)
                ->values();

            return [
                'filters' => [
                    'region_options' => [
                        ['name' => self::REGION_LABEL, 'code' => self::REGION_LABEL],
                    ],
                    'province_options' => $this->locationService->provinces(),
                    'municipality_options' => $this->locationService->municipalities($filters['province'] ?? null),
                ],
                'summary' => $summary,
                'catalog' => array_values($catalog->all()),
                'selected_commodities' => collect($selectedCommodityKeys)
                    ->map(fn (string $key) => $catalog[$key] ?? ['key' => $key, 'label' => $key])
                    ->values()
                    ->all(),
                'table' => [
                    'columns' => collect($selectedCommodityKeys)
                        ->map(fn (string $key) => $catalog[$key] ?? ['key' => $key, 'label' => $key])
                        ->values()
                        ->all(),
                    'rows' => $rows,
                ],
                'charts' => [
                    'top_commodities' => [
                        'labels' => $topCommodities->pluck('label')->all(),
                        'data' => $topCommodities->pluck('value')->map(fn (float $value) => round($value, 2))->all(),
                    ],
                    'top_locations' => [
                        'labels' => $topLocations->pluck('location_label')->all(),
                        'data' => $topLocations->pluck('total')->map(fn (float $value) => round($value, 2))->all(),
                    ],
                ],
                'meta' => [
                    'has_commodity_metrics_column' => $this->hasLivestockMetricsColumn(),
                    'has_commodity_data' => $hasCommodityData,
                    'empty_message' => $hasCommodityData
                        ? null
                        : 'No livestock values have been imported yet. The page is fully ready, but the current registry still needs livestock columns in the upload source.',
                ],
            ];
        });
    }

    public function exportRows(array $filters): array
    {
        $payload = $this->payload($filters);
        $columns = collect($payload['table']['columns']);

        return collect($payload['table']['rows'])
            ->map(function (array $row) use ($columns) {
                $exportRow = [
                    'Level' => ucfirst($row['level']),
                    'Location' => $row['location_label'],
                    'Province' => $row['province'] ?: '',
                    'Municipality' => $row['municipality'] ?: '',
                ];

                foreach ($columns as $column) {
                    $exportRow[$column['label']] = $row['values'][$column['key']] ?? 0;
                }

                $exportRow['Selected Livestock Total'] = $row['total'];

                return $exportRow;
            })
            ->all();
    }

    private function filteredBeneficiaries(array $filters): Builder
    {
        return Beneficiary::query()
            ->when(filled($filters['province'] ?? null), fn (Builder $query) => $query->where('province', $filters['province']))
            ->when(filled($filters['municipality'] ?? null), fn (Builder $query) => $query->where('municipality', $filters['municipality']));
    }

    private function selectedCommodityKeys(array $filters): array
    {
        $availableKeys = collect($this->catalog())->pluck('key');

        $selected = collect($filters['commodities'] ?? [])
            ->filter(fn ($value) => is_string($value) && $value !== '')
            ->intersect($availableKeys)
            ->values();

        if ($selected->isEmpty()) {
            return $availableKeys->take(7)->all();
        }

        return $selected->all();
    }

    private function summary(Builder $query, array $selectedCommodityKeys): array
    {
        $driver = $query->getConnection()->getDriverName();
        $summary = $query
            ->toBase()
            ->selectRaw('COUNT(*) as total_registry')
            ->selectRaw('COUNT(DISTINCT municipality) as active_municipalities')
            ->selectRaw('COUNT(DISTINCT province) as active_provinces');

        if ($this->hasLivestockMetricsColumn()) {
            $summary->selectRaw($driver === 'sqlite'
                ? "SUM(CASE WHEN livestock_metrics IS NOT NULL AND livestock_metrics != '{}' THEN 1 ELSE 0 END) as commodity_tagged_records"
                : "SUM(CASE WHEN livestock_metrics IS NOT NULL AND JSON_LENGTH(livestock_metrics) > 0 THEN 1 ELSE 0 END) as commodity_tagged_records");
        } else {
            $summary->selectRaw('0 as commodity_tagged_records');
        }

        $row = $summary->first();
        $taggedRecords = (int) ($row->commodity_tagged_records ?? 0);
        $trackedCommodities = 0;

        if ($taggedRecords > 0) {
            $commodityTotals = (array) ($this->aggregateCommodityValues(clone $query, $selectedCommodityKeys)->first() ?? []);
            $trackedCommodities = collect($selectedCommodityKeys)
                ->filter(fn (string $key) => (float) ($commodityTotals[$key] ?? 0) > 0)
                ->count();
        }

        return [
            'total_registry' => (int) ($row->total_registry ?? 0),
            'commodity_tagged_records' => $taggedRecords,
            'active_municipalities' => (int) ($row->active_municipalities ?? 0),
            'active_provinces' => (int) ($row->active_provinces ?? 0),
            'tracked_commodities' => $trackedCommodities,
        ];
    }

    private function hierarchyRows(array $filters, array $selectedCommodityKeys): array
    {
        $rows = [];
        $baseQuery = $this->filteredBeneficiaries($filters);
        $regionAggregate = $this->aggregateCommodityValues(clone $baseQuery, $selectedCommodityKeys)->first();

        $rows[] = $this->formatRow(
            'region:rfo-x',
            null,
            'region',
            self::REGION_LABEL,
            null,
            null,
            $regionAggregate,
            $selectedCommodityKeys
        );

        $provinceAggregates = $this->aggregateCommodityValues(clone $baseQuery, $selectedCommodityKeys, ['province'])
            ->sortBy('province', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        foreach ($provinceAggregates as $provinceAggregate) {
            $province = (string) ($provinceAggregate->province ?? 'Unknown');
            $provinceId = 'province:' . md5($province);

            $rows[] = $this->formatRow(
                $provinceId,
                'region:rfo-x',
                'province',
                $province,
                $province,
                null,
                $provinceAggregate,
                $selectedCommodityKeys
            );

            $municipalityAggregates = $this->aggregateCommodityValues(
                clone $baseQuery,
                $selectedCommodityKeys,
                ['province', 'municipality']
            )
                ->filter(fn ($row) => (string) ($row->province ?? '') === $province)
                ->sortBy('municipality', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            foreach ($municipalityAggregates as $municipalityAggregate) {
                $municipality = (string) ($municipalityAggregate->municipality ?? 'Unknown');

                $rows[] = $this->formatRow(
                    'municipality:' . md5($province . '|' . $municipality),
                    $provinceId,
                    'municipality',
                    $municipality,
                    $province,
                    $municipality,
                    $municipalityAggregate,
                    $selectedCommodityKeys
                );
            }
        }

        return $rows;
    }

    private function hierarchyRowsWithoutCommodityData(array $filters, array $selectedCommodityKeys): array
    {
        $rows = [];
        $baseQuery = $this->filteredBeneficiaries($filters);

        $rows[] = $this->formatRow(
            'region:rfo-x',
            null,
            'region',
            self::REGION_LABEL,
            null,
            null,
            $this->zeroAggregate($selectedCommodityKeys),
            $selectedCommodityKeys
        );

        $provinceRows = $baseQuery
            ->toBase()
            ->selectRaw('province, COUNT(*) as total_records')
            ->whereNotNull('province')
            ->where('province', '!=', '')
            ->groupBy('province')
            ->orderBy('province')
            ->get();

        foreach ($provinceRows as $provinceRow) {
            $province = (string) ($provinceRow->province ?? 'Unknown');
            $provinceId = 'province:' . md5($province);

            $rows[] = $this->formatRow(
                $provinceId,
                'region:rfo-x',
                'province',
                $province,
                $province,
                null,
                $this->zeroAggregate($selectedCommodityKeys, ['province' => $province]),
                $selectedCommodityKeys
            );

            $municipalityRows = $this->filteredBeneficiaries($filters)
                ->where('province', $province)
                ->toBase()
                ->selectRaw('province, municipality, COUNT(*) as total_records')
                ->whereNotNull('municipality')
                ->where('municipality', '!=', '')
                ->groupBy('province', 'municipality')
                ->orderBy('municipality')
                ->get();

            foreach ($municipalityRows as $municipalityRow) {
                $municipality = (string) ($municipalityRow->municipality ?? 'Unknown');

                $rows[] = $this->formatRow(
                    'municipality:' . md5($province . '|' . $municipality),
                    $provinceId,
                    'municipality',
                    $municipality,
                    $province,
                    $municipality,
                    $this->zeroAggregate($selectedCommodityKeys, [
                        'province' => $province,
                        'municipality' => $municipality,
                    ]),
                    $selectedCommodityKeys
                );
            }
        }

        return $rows;
    }

    private function aggregateCommodityValues(Builder $query, array $selectedCommodityKeys, array $groupBy = []): Collection
    {
        $builder = $query->toBase();

        foreach ($groupBy as $groupColumn) {
            $builder->addSelect($groupColumn);
        }

        foreach ($selectedCommodityKeys as $commodityKey) {
            $builder->selectRaw($this->commoditySumExpression($commodityKey) . ' as ' . $commodityKey);
        }

        if ($groupBy !== []) {
            foreach ($groupBy as $groupColumn) {
                $builder->groupBy($groupColumn);
            }
        }

        return $builder->get();
    }

    private function commoditySumExpression(string $commodityKey): string
    {
        if (!$this->hasLivestockMetricsColumn()) {
            return '0';
        }

        $path = '$."' . $commodityKey . '"';
        $driver = Beneficiary::query()->getConnection()->getDriverName();

        return match ($driver) {
            'sqlite' => "COALESCE(SUM(CAST(COALESCE(json_extract(livestock_metrics, '{$path}'), 0) AS REAL)), 0)",
            default => "COALESCE(SUM(CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(livestock_metrics, '{$path}')), 0) AS DECIMAL(14,2))), 0)",
        };
    }

    private function formatRow(
        string $id,
        ?string $parentId,
        string $level,
        string $locationLabel,
        ?string $province,
        ?string $municipality,
        mixed $aggregate,
        array $selectedCommodityKeys,
    ): array {
        $values = [];

        foreach ($selectedCommodityKeys as $commodityKey) {
            $values[$commodityKey] = round((float) ($aggregate->{$commodityKey} ?? 0), 2);
        }

        return [
            'id' => $id,
            'parent_id' => $parentId,
            'level' => $level,
            'location_label' => $locationLabel,
            'province' => $province,
            'municipality' => $municipality,
            'values' => $values,
            'total' => round(array_sum($values), 2),
        ];
    }

    private function zeroAggregate(array $selectedCommodityKeys, array $extra = []): object
    {
        return (object) array_merge($extra, array_fill_keys($selectedCommodityKeys, 0));
    }

    private function hasLivestockMetricsColumn(): bool
    {
        if ($this->livestockMetricsColumnExists !== null) {
            return $this->livestockMetricsColumnExists;
        }

        return $this->livestockMetricsColumnExists = Schema::hasColumn('beneficiaries', 'livestock_metrics');
    }
}
