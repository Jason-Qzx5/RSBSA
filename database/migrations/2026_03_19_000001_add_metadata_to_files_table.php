<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            if (!Schema::hasColumn('files', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable()->after('file_path');
            }

            if (!Schema::hasColumn('files', 'mime_type')) {
                $table->string('mime_type')->nullable()->after('file_size');
            }

            if (!Schema::hasColumn('files', 'description')) {
                $table->text('description')->nullable()->after('mime_type');
            }

            if (!Schema::hasColumn('files', 'status')) {
                $table->string('status')->default('uploaded')->after('description');
            }

            if (!Schema::hasColumn('files', 'imported_records')) {
                $table->unsignedInteger('imported_records')->default(0)->after('status');
            }

            if (!Schema::hasColumn('files', 'upload_error')) {
                $table->text('upload_error')->nullable()->after('imported_records');
            }
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $columns = ['file_size', 'mime_type', 'description', 'status', 'imported_records', 'upload_error'];

            foreach ($columns as $column) {
                if (Schema::hasColumn('files', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
