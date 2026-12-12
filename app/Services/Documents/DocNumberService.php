<?php

namespace App\Services\Documents;

use App\Models\Admin\Department;
use App\Models\Admin\DocNumberCounter;
use App\Models\Admin\DocNumberTemplate;
use App\Models\Journal\JournalTypes;
use Illuminate\Support\Facades\DB;

/**
 * Автонумерация документов по типу документа.
 *
 * Номер = ПРЕФИКС + порядковый номер + СУФФИКС.
 * Счётчик ведётся отдельно для каждого шаблона, поэтому у разных типов
 * (например, «Трудовой договор» и «Приказ») может быть один и тот же
 * порядковый номер, но с разными префиксами/суффиксами.
 *
 * Поиск шаблона: сначала для самого типа, затем для его родителя;
 * на каждом уровне шаблон отдела приоритетнее общего.
 */
class DocNumberService
{
    public const PLACEHOLDERS = ['{YYYY}', '{YY}', '{MM}', '{DEP}'];

    public function findTemplate(?int $orgId, ?int $journalTypeId, ?int $depId = null): ?DocNumberTemplate
    {
        if (!$orgId || !$journalTypeId) {
            return null;
        }

        $typeIds = [$journalTypeId];
        $parentId = (int) JournalTypes::where('id', $journalTypeId)->value('parent_id');
        if ($parentId > 0) {
            $typeIds[] = $parentId;
        }

        foreach ($typeIds as $typeId) {
            $templates = DocNumberTemplate::where('org_unit_id', $orgId)
                ->where('journal_type_id', $typeId)
                ->where('status', 1)
                ->get();

            $template = ($depId ? $templates->firstWhere('department_id', $depId) : null)
                ?? $templates->first(fn ($t) => $t->department_id === null);

            if ($template) {
                return $template;
            }
        }

        return null;
    }

    /** Номер, который получит следующий документ (счётчик не меняется). */
    public function preview(DocNumberTemplate $template, ?int $depId = null): string
    {
        return $this->format($template, $this->peekNumber($template, $depId), $depId);
    }

    /**
     * Порядковый номер, который получит следующий документ — с тем же
     * пропуском занятых номеров, что и generate(), чтобы предпросмотр
     * совпадал с тем, что реально выдаётся при сохранении.
     */
    public function peekNumber(DocNumberTemplate $template, ?int $depId = null): int
    {
        $year = $this->counterYear($template);
        $last = (int) DocNumberCounter::where('template_id', $template->id)
            ->where('year', $year)
            ->value('last_number');

        $number = $this->nextNumber($template, $last);
        for ($guard = 0; $guard < 1000 && $this->isTaken($template, $this->format($template, $number, $depId)); $guard++) {
            $number++;
        }

        return $number;
    }

    /**
     * Задать номер, который получит следующий документ (правка в админке).
     * Счётчик текущего периода ставится на (номер − 1). Номера, уже занятые
     * документами, generate() всё равно пропустит — дубликатов не будет.
     */
    public function setNextNumber(DocNumberTemplate $template, int $next): void
    {
        $next = max($next, 1);

        DocNumberCounter::updateOrCreate(
            ['template_id' => $template->id, 'year' => $this->counterYear($template)],
            ['last_number' => $next - 1]
        );

        // Начальный номер больше следующего перекрыл бы правку (max в nextNumber)
        if ((int) $template->start_number > $next) {
            $template->update(['start_number' => $next]);
        }
    }

    /**
     * Выдать следующий номер (атомарно: строка счётчика блокируется).
     * Номер, уже занятый документом этого типа в организации
     * (например, введённый вручную до настройки), пропускается.
     */
    public function generate(DocNumberTemplate $template, ?int $depId = null): string
    {
        return DB::transaction(function () use ($template, $depId) {
            $year = $this->counterYear($template);

            DocNumberCounter::insertOrIgnore([
                'template_id' => $template->id,
                'year'        => $year,
                'last_number' => 0,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $counter = DocNumberCounter::where('template_id', $template->id)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $number = $this->nextNumber($template, (int) $counter->last_number);
            $docNumber = $this->format($template, $number, $depId);

            for ($guard = 0; $guard < 1000 && $this->isTaken($template, $docNumber); $guard++) {
                $number++;
                $docNumber = $this->format($template, $number, $depId);
            }

            $counter->last_number = $number;
            $counter->save();

            return $docNumber;
        });
    }

    /**
     * Занят ли номер документом того же типа (или его подтипов) в организации.
     * Удалённые документы (статусы 4 и 13) номер не держат — его можно
     * выдать заново.
     */
    public function isTaken(DocNumberTemplate $template, string $docNumber, ?int $exceptDocId = null): bool
    {
        $typeIds = JournalTypes::where('parent_id', $template->journal_type_id)
            ->pluck('id')
            ->push($template->journal_type_id)
            ->all();

        return DB::table('documents')
            ->join('document_journals', 'document_journals.doc_id', '=', 'documents.id')
            ->where('document_journals.org_unit_id', $template->org_unit_id)
            ->whereIn('document_journals.j_type', $typeIds)
            ->whereNotIn('document_journals.status', [4, 13])
            ->where('documents.doc_number', $docNumber)
            ->when($exceptDocId, fn ($q) => $q->where('documents.id', '!=', $exceptDocId))
            ->exists();
    }

    public function format(DocNumberTemplate $template, int $number, ?int $depId = null): string
    {
        $digits = $template->padding > 0
            ? str_pad((string) $number, $template->padding, '0', STR_PAD_LEFT)
            : (string) $number;

        return $this->expand($template->prefix, $depId) . $digits . $this->expand($template->suffix, $depId);
    }

    private function expand(?string $part, ?int $depId): string
    {
        if ($part === null || $part === '') {
            return '';
        }

        $depCode = '';
        if (str_contains($part, '{DEP}') && $depId) {
            $depCode = (string) (Department::where('id', $depId)->value('code') ?? '');
        }

        return strtr($part, [
            '{YYYY}' => now()->format('Y'),
            '{YY}'   => now()->format('y'),
            '{MM}'   => now()->format('m'),
            '{DEP}'  => $depCode,
        ]);
    }

    private function nextNumber(DocNumberTemplate $template, int $last): int
    {
        return max($last + 1, (int) $template->start_number, 1);
    }

    private function counterYear(DocNumberTemplate $template): int
    {
        return $template->reset_yearly ? (int) now()->format('Y') : 0;
    }
}
