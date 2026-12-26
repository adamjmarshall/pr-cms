<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cms_documents', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');
        });

        foreach (DB::table('cms_documents')->orderBy('id')->get(['id', 'title']) as $document) {
            $base = Str::substr(Str::slug($document->title), 0, 240) ?: 'document';
            $slug = $base;

            for ($number = 2; DB::table('cms_documents')->where('slug', $slug)->exists(); $number++) {
                $slug = "{$base}-{$number}";
            }

            DB::table('cms_documents')->where('id', $document->id)->update(['slug' => $slug]);
        }

        Schema::table('cms_documents', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cms_documents', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
