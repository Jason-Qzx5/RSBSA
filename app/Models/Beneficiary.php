<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Beneficiary extends Model
{
    protected $fillable = [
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
        'commodity_metrics',
        'livestock_metrics',
    ];

    protected $casts = [
        'birthday' => 'date',
        'is_farmer' => 'boolean',
        'is_farmworker' => 'boolean',
        'is_fisherfolk' => 'boolean',
        'is_ip' => 'boolean',
        'is_pwd' => 'boolean',
        'is_4ps' => 'boolean',
        'is_agriyouth' => 'boolean',
        'commodity_metrics' => 'array',
        'livestock_metrics' => 'array',
    ];

    public function getNameAttribute()
    {
        return trim($this->first_name . ' ' . $this->last_name . ($this->ext_name ? ', ' . $this->ext_name : ''));
    }

    public function getLivelihoodAttribute()
    {
        if ($this->is_farmer) return 'Farmer';
        if ($this->is_farmworker) return 'Farm Worker';
        if ($this->is_fisherfolk) return 'Fisherfolk';
        if ($this->is_agriyouth) return 'AGRIYOUTH';
        return 'Unknown';
    }

    public function getCategoryAttribute()
    {
        $categories = [];
        if ($this->is_4ps) $categories[] = '4Ps';
        if ($this->is_ip) $categories[] = 'IPs';
        if ($this->is_pwd) $categories[] = 'PWD';
        if ($this->is_agriyouth) $categories[] = 'AGRIYOUTH';
        return implode(', ', $categories) ?: null;
    }

    public function scopeApplyDashboardFilters(Builder $query, array $filters): Builder
    {
        if (!empty($filters['province'])) {
            $query->where('province', $filters['province']);
        }

        if (!empty($filters['municipality'])) {
            $query->where('municipality', $filters['municipality']);
        }

        if (!empty($filters['barangay'])) {
            $query->where('barangay', $filters['barangay']);
        }

        if (!empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (!empty($filters['livelihood'])) {
            match ($filters['livelihood']) {
                'Farmer' => $query->where('is_farmer', true),
                'Farm Worker' => $query->where('is_farmworker', true),
                'Fisherfolk' => $query->where('is_fisherfolk', true),
                'AGRIYOUTH' => $query->where('is_agriyouth', true),
                default => null,
            };
        }

        if (!empty($filters['category'])) {
            match ($filters['category']) {
                '4Ps' => $query->where('is_4ps', true),
                'IPs' => $query->where('is_ip', true),
                'PWD' => $query->where('is_pwd', true),
                'AGRIYOUTH' => $query->where('is_agriyouth', true),
                default => null,
            };
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('ext_name', 'like', "%{$search}%")
                    ->orWhere('rsbsa_no', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%")
                    ->orWhere('municipality', 'like', "%{$search}%")
                    ->orWhere('barangay', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['registry_rsbsa_no'])) {
            $rsbsaNo = trim($filters['registry_rsbsa_no']);
            $query->where('rsbsa_no', 'like', "%{$rsbsaNo}%");
        }

        return $query;
    }

    public function scopeOrderForDashboard(Builder $query, string $sort = 'name', string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return match ($sort) {
            'province' => $query->orderBy('province', $direction)->orderBy('municipality'),
            'municipality' => $query->orderBy('municipality', $direction)->orderBy('barangay'),
            'barangay' => $query->orderBy('barangay', $direction),
            'gender' => $query->orderBy('gender', $direction)->orderBy('last_name'),
            'livelihood' => $query
                ->orderBy('is_farmer', $direction)
                ->orderBy('is_fisherfolk', $direction)
                ->orderBy('is_farmworker', $direction)
                ->orderBy('is_agriyouth', $direction),
            'created_at' => $query->orderBy('created_at', $direction),
            default => $query
                ->orderBy('first_name', $direction)
                ->orderBy('last_name', $direction)
                ->orderBy('ext_name', $direction),
        };
    }

    public function scopeHasDuplicateRsbsaNo(Builder $query): Builder
    {
        return $query->whereNotNull('rsbsa_no')
            ->where('rsbsa_no', '!=', '')
            ->whereIn('rsbsa_no', function ($q) {
                $q->select('rsbsa_no')
                    ->from('beneficiaries as b2')
                    ->whereColumn('b2.rsbsa_no', 'beneficiaries.rsbsa_no')
                    ->whereNotNull('b2.rsbsa_no')
                    ->where('b2.rsbsa_no', '!=', '')
                    ->groupBy('b2.rsbsa_no')
                    ->havingRaw('COUNT(*) > 1');
            });
    }

    public function scopeSearchByName(Builder $query, string $name): Builder
    {
        $name = trim($name);
        return $query->where(function ($q) use ($name) {
            $q->where('first_name', 'like', "%{$name}%")
              ->orWhere('last_name', 'like', "%{$name}%")
              ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$name}%"]);
        });
    }
}
