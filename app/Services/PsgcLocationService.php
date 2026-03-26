<?php

namespace App\Services;

use App\Models\Beneficiary;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PsgcLocationService
{
    private const CACHE_TTL = 86400;

    private const BASE_URL = 'https://psgc.gitlab.io/api';

    private const REGION_10_PROVINCES = [
        'Bukidnon',
        'Camiguin',
        'Lanao del Norte',
        'Misamis Occidental',
        'Misamis Oriental',
    ];

    private const REGION_10_PROVINCES_NORMALIZED = [
        'BUKIDNON',
        'CAMIGUIN',
        'LANAO DEL NORTE',
        'MISAMIS OCCIDENTAL',
        'MISAMIS ORIENTAL',
    ];

    public function provinces(): array
    {
        $fallback = $this->fallbackProvinces();

        if (!empty($fallback)) {
            return $fallback;
        }

        return Cache::remember('psgc.provinces.v2', self::CACHE_TTL, function () use ($fallback) {
            try {
                $response = Http::timeout(4)->retry(1, 250)->get(self::BASE_URL . '/provinces/');

                if (!$response->successful()) {
                    return $fallback;
                }

                return collect($response->json())
                    ->map(fn (array $province) => [
                        'code' => $province['code'] ?? null,
                        'name' => $province['name'] ?? null,
                    ])
                    ->filter(fn (array $province) => filled($province['name']))
                    ->filter(fn (array $province) => in_array($province['name'], self::REGION_10_PROVINCES, true))
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all();
            } catch (\Throwable) {
                return $fallback;
            }
        });
    }

    public function municipalities(?string $provinceName): array
    {
        $fallback = $this->fallbackMunicipalities($provinceName);

        if (!empty($fallback) || blank($provinceName)) {
            return $fallback;
        }

        if (blank($provinceName)) {
            return [];
        }

        $province = collect($this->provinces())->firstWhere('name', $provinceName);

        if (!$province || empty($province['code'])) {
            return $fallback;
        }

        return Cache::remember('psgc.municipalities.' . $province['code'] . '.v2', self::CACHE_TTL, function () use ($province, $fallback) {
            try {
                $response = Http::timeout(4)->retry(1, 250)->get(self::BASE_URL . '/provinces/' . $province['code'] . '/cities-municipalities/');

                if (!$response->successful()) {
                    return $fallback;
                }

                return collect($response->json())
                    ->map(fn (array $municipality) => [
                        'code' => $municipality['code'] ?? null,
                        'name' => $municipality['name'] ?? null,
                    ])
                    ->filter(fn (array $municipality) => filled($municipality['name']))
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all();
            } catch (\Throwable) {
                return $fallback;
            }
        });
    }

    public function barangays(?string $provinceName, ?string $municipalityName): array
    {
        $fallback = $this->fallbackBarangays($provinceName, $municipalityName);

        if (!empty($fallback) || blank($municipalityName)) {
            return $fallback;
        }

        if (blank($municipalityName)) {
            return [];
        }

        $municipality = collect($this->municipalities($provinceName))->firstWhere('name', $municipalityName);

        if (!$municipality || empty($municipality['code'])) {
            return $fallback;
        }

        return Cache::remember('psgc.barangays.' . $municipality['code'] . '.v2', self::CACHE_TTL, function () use ($municipality, $fallback) {
            try {
                $response = Http::timeout(4)->retry(1, 250)->get(self::BASE_URL . '/cities-municipalities/' . $municipality['code'] . '/barangays/');

                if (!$response->successful()) {
                    return $fallback;
                }

                return collect($response->json())
                    ->map(fn (array $barangay) => [
                        'code' => $barangay['code'] ?? null,
                        'name' => $barangay['name'] ?? null,
                    ])
                    ->filter(fn (array $barangay) => filled($barangay['name']))
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all();
            } catch (\Throwable) {
                return $fallback;
            }
        });
    }

    private function fallbackProvinces(): array
    {
        return Beneficiary::query()
            ->select('province')
            ->whereNotNull('province')
            ->where('province', '!=', '')
            ->distinct()
            ->orderBy('province')
            ->pluck('province')
            ->filter(fn (string $name) => $this->isRegionTenProvince($name))
            ->map(fn (string $name) => ['code' => null, 'name' => $name])
            ->values()
            ->whenEmpty(fn ($collection) => collect(self::REGION_10_PROVINCES)->map(fn (string $name) => ['code' => null, 'name' => $name]))
            ->all();
    }

    private function fallbackMunicipalities(?string $provinceName): array
    {
        return Beneficiary::query()
            ->select('municipality')
            ->when(filled($provinceName), fn ($query) => $query->where('province', $provinceName))
            ->whereNotNull('municipality')
            ->where('municipality', '!=', '')
            ->distinct()
            ->orderBy('municipality')
            ->pluck('municipality')
            ->map(fn (string $name) => ['code' => null, 'name' => $name])
            ->values()
            ->all();
    }

    private function fallbackBarangays(?string $provinceName, ?string $municipalityName): array
    {
        return Beneficiary::query()
            ->select('barangay')
            ->when(filled($provinceName), fn ($query) => $query->where('province', $provinceName))
            ->when(filled($municipalityName), fn ($query) => $query->where('municipality', $municipalityName))
            ->whereNotNull('barangay')
            ->where('barangay', '!=', '')
            ->distinct()
            ->orderBy('barangay')
            ->pluck('barangay')
            ->map(fn (string $name) => ['code' => null, 'name' => $name])
            ->values()
            ->all();
    }

    private function isRegionTenProvince(string $name): bool
    {
        return in_array($this->normalizeLocation($name), self::REGION_10_PROVINCES_NORMALIZED, true);
    }

    private function normalizeLocation(?string $value): string
    {
        return preg_replace('/\s+/', ' ', mb_strtoupper(trim((string) $value))) ?? '';
    }
}
