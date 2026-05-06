<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            if (!$this->indexExists('beneficiaries', 'beneficiaries_rsbsa_no_lookup_idx')) {
                $table->index('rsbsa_no', 'beneficiaries_rsbsa_no_lookup_idx');
            }

            if (!$this->indexExists('beneficiaries', 'beneficiaries_name_lookup_idx')) {
                $table->index(['first_name', 'last_name'], 'beneficiaries_name_lookup_idx');
            }

            if (!$this->indexExists('beneficiaries', 'beneficiaries_location_lookup_idx')) {
                $table->index(['province', 'municipality'], 'beneficiaries_location_lookup_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            if ($this->indexExists('beneficiaries', 'beneficiaries_rsbsa_no_lookup_idx')) {
                $table->dropIndex('beneficiaries_rsbsa_no_lookup_idx');
            }

            if ($this->indexExists('beneficiaries', 'beneficiaries_name_lookup_idx')) {
                $table->dropIndex('beneficiaries_name_lookup_idx');
            }

            if ($this->indexExists('beneficiaries', 'beneficiaries_location_lookup_idx')) {
                $table->dropIndex('beneficiaries_location_lookup_idx');
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list('{$table}')");

            foreach ($indexes as $index) {
                if (($index->name ?? null) === $indexName) {
                    return true;
                }
            }

            return false;
        }

        $database = DB::getDatabaseName();

        return DB::table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', $table)
            ->where('index_name', $indexName)
            ->exists();
    }
};
