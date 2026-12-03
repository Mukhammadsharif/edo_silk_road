<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Автонумерация документов по типу документа.
 *
 * doc_number_templates — шаблон номера для типа документа (journal_types.id)
 *   внутри организации: ПРЕФИКС + порядковый номер + СУФФИКС.
 *   department_id = NULL  — общий шаблон типа (для всех отделов);
 *   department_id = N     — отдельный шаблон и СВОЙ счётчик для отдела N.
 *   В префиксе/суффиксе допустимы плейсхолдеры: {YYYY} {YY} {MM} {DEP}.
 *
 * doc_number_counters — счётчик по шаблону (и году, если сброс ежегодный).
 *   У каждого шаблона свой счётчик, поэтому «Трудовой договор» и «Приказ»
 *   могут иметь один и тот же порядковый номер с разными префиксами.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('doc_number_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_unit_id');
            $table->unsignedBigInteger('journal_type_id');
            $table->unsignedBigInteger('department_id')->nullable();
            $table->string('prefix', 50)->nullable();
            $table->string('suffix', 50)->nullable();
            $table->smallInteger('padding')->default(0);        // мин. кол-во цифр (0 — без нулей)
            $table->unsignedInteger('start_number')->default(1);
            $table->boolean('reset_yearly')->default(true);      // начинать заново каждый год
            $table->smallInteger('status')->default(1);          // 1 - активен, 3 - удалён
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['org_unit_id', 'journal_type_id', 'status'], 'dnt_org_type_status_idx');
        });

        Schema::create('doc_number_counters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->unsignedSmallInteger('year')->default(0);   // 0 — без ежегодного сброса
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['template_id', 'year'], 'dnc_template_year_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_number_counters');
        Schema::dropIfExists('doc_number_templates');
    }
};
