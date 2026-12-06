<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu kompetensi kini dapat memiliki beberapa butir soal.
        Schema::table('assessment_scores', function (Blueprint $t) {
            $t->dropUnique(['assessment_id', 'competency_id']);
        });
        Schema::table('assessment_scores', function (Blueprint $t) {
            $t->unsignedBigInteger('pertanyaan_id')->nullable();
            $t->index(['assessment_id', 'pertanyaan_id']);
        });
    }

    public function down(): void
    {
        Schema::table('assessment_scores', function (Blueprint $t) {
            $t->dropIndex(['assessment_id', 'pertanyaan_id']);
            $t->dropColumn('pertanyaan_id');
        });
        Schema::table('assessment_scores', function (Blueprint $t) {
            $t->unique(['assessment_id', 'competency_id']);
        });
    }
};
