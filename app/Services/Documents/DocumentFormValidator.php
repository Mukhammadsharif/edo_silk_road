<?php

namespace App\Services\Documents;

use App\Models\Document\DocumentJournals;
use App\Models\Document\Documents;
use App\Models\FreeSignJournalType;
use App\Models\JournalExecutionStepTarget;
use App\Models\Journal\JournalTypes;
use Illuminate\Http\Request;

/**
 * Проверка обязательных полей формы документа ДО перехода в OnlyOffice.
 *
 * Раньше форма сразу уходила в редактор, а проверка была только в store():
 * при ошибке пользователь возвращался на страницу редактора и терял текст.
 * Теперь те же правила вызываются заранее (AJAX + серверная защита в
 * OnlyOfficeController) и повторяются в store()/update().
 *
 * Поля, которых нет в конкретной форме (например, doc_name у заявлений),
 * не требуются — проверяем только присланные.
 */
class DocumentFormValidator
{
    public function __construct(private DocNumberService $numbers)
    {
    }

    /** Ошибки формы создания: ['поле' => 'сообщение']. */
    public function createErrors(Request $request, ?int $orgId, ?int $depId): array
    {
        $errors = [];
        $typeId = (int) $request->journal_type;

        if (!$typeId) {
            return ['journal_type' => $this->t('journal_type')];
        }

        $hasSubtypes = JournalTypes::where('parent_id', $typeId)->where('status', 1)->exists();
        if ($hasSubtypes && !$request->journal_type2) {
            $errors['journal_type2'] = $this->t('journal_type');
        }

        if (FreeSignJournalType::isType($typeId)) {
            $this->requireFilled($request, ['doc_name', 'doc_date'], $errors, true);
            if (!$this->hasPdf($request)) {
                $errors['doc_files'] = $this->t('pdf');
            }
        } else {
            $this->requireFilled($request, ['doc_name', 'doc_date', 'from_date', 'to_date'], $errors);

            if (!JournalExecutionStepTarget::typeHasTargets($typeId) && blank($request->resolution_user)) {
                $errors['resolution_user'] = __('field.resolution_user_required');
            }
        }

        $effectiveType = (int) ($request->journal_type2 ?: $typeId);
        if (!$this->numbers->findTemplate($orgId, $effectiveType, $depId) && blank(trim((string) $request->doc_number))) {
            $errors['doc_number'] = $this->t('doc_number');
        }

        return $errors;
    }

    /** Ошибки формы редактирования. */
    public function updateErrors(Request $request, DocumentJournals $journal, Documents $document, ?int $orgId): array
    {
        $errors = [];
        $this->requireFilled($request, ['doc_date', 'from_date', 'to_date'], $errors);

        $auto = $this->numbers->findTemplate($orgId, (int) $journal->j_type, (int) $journal->created_dep ?: null);
        // Ручной номер: поле в форме очистили — ошибка; поля нет — номер должен быть у документа.
        $manualEmpty = $request->has('doc_number')
            ? blank(trim((string) $request->doc_number))
            : blank($document->doc_number);
        if (!$auto && $manualEmpty) {
            $errors['doc_number'] = $this->t('doc_number');
        }

        return $errors;
    }

    /** Проверяет только поля, которые форма прислала (или все — при $always). */
    private function requireFilled(Request $request, array $fields, array &$errors, bool $always = false): void
    {
        foreach ($fields as $field) {
            if (($always || $request->has($field)) && blank(trim((string) $request->input($field)))) {
                $errors[$field] = $this->t($field);
            }
        }
    }

    /** PDF среди приложенных файлов (или их имён — при AJAX-проверке файлы не шлём). */
    private function hasPdf(Request $request): bool
    {
        $names = collect($request->file('doc_files') ?? [])
            ->filter(fn ($f) => $f && $f->isValid())
            ->map(fn ($f) => $f->getClientOriginalName())
            ->merge((array) $request->input('doc_files_names', []));

        return $names->contains(fn ($n) => str_ends_with(strtolower((string) $n), '.pdf'));
    }

    private function t(string $key): string
    {
        $loc = session()->get('locale', app()->getLocale());
        $m = [
            'journal_type' => ['uz' => 'Hujjat turini tanlang', 'ru' => 'Выберите тип документа', 'en' => 'Select the document type'],
            'doc_name'     => ['uz' => 'Hujjat nomini kiriting', 'ru' => 'Укажите название документа', 'en' => 'Enter the document title'],
            'doc_date'     => ['uz' => 'Hujjat sanasini tanlang', 'ru' => 'Укажите дату документа', 'en' => 'Select the document date'],
            'from_date'    => ['uz' => 'Boshlanish sanasini tanlang', 'ru' => 'Укажите дату начала', 'en' => 'Select the start date'],
            'to_date'      => ['uz' => 'Tugash sanasini tanlang', 'ru' => 'Укажите дату окончания', 'en' => 'Select the end date'],
            'doc_number'   => ['uz' => 'Hujjat raqamini kiriting', 'ru' => 'Укажите номер документа', 'en' => 'Document number is required'],
            'pdf'          => ['uz' => 'PDF faylni biriktiring', 'ru' => 'Приложите PDF-файл', 'en' => 'Attach a PDF file'],
        ];

        return $m[$key][$loc] ?? $m[$key]['uz'];
    }
}
