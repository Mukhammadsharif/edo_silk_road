<?php

namespace App\Services\Documents;

use App\Models\Document\DocToDeps;
use App\Models\Journal\JournalAttachedOrgs;
use App\Models\Messages\OnlyOfficeDoc;
use App\Services\OnlyOfficeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DefaultDocumentHandler implements DocumentHandlerInterface
{
    protected OnlyOfficeService $onlyOfficeService;

    public function __construct(OnlyOfficeService $onlyOffice)
    {
        $this->onlyOfficeService = $onlyOffice;
    }

    public function handle($document, $journal, $request)
    {
        //
        $today = Carbon::today();
        $year = $today->year;
        $month = $today->month;
        $day = $today->day;
        $ood_path = 'ood/' . $year . '/' . $month . '/' . $day . '/';

        if ($request->has('document_key')) {
            $documentKey = $request->document_key;
        } else {
            $documentKey = $this->generateDocumentKey();
            $filename = $documentKey . '.docx';
            $file = $request->file('main_file');
            if ($file && $file->isValid()) {
                Storage::disk('ftp')->putFileAs($ood_path, $file, $filename);
            }
        }

        if (!empty($documentKey)) {

            /* ═══════════ ЗАЩИТА ОТ ПОВТОРНОЙ ОТПРАВКИ ФОРМЫ ═══════════
             | document_key выдаётся ОДИН раз — когда открывается редактор,
             | и дальше едет в форме скрытым полем. Если пользователь
             | вернулся назад и отправил форму второй раз, создаётся новый
             | документ, но ключ приходит прежний. На only_office_docs.doc_key
             | висит уникальный индекс, и вставка падала с
             | UniqueConstraintViolationException прямо в лицо пользователю.
             |
             | Выдаём новый ключ и копируем под него docx. Просто переиспользовать
             | чужой ключ нельзя: два документа делили бы один файл, и правка
             | одного молча меняла бы второй.
             |
             | Путь источника берём из найденной записи, а не из $ood_path:
             | редактор мог быть открыт вчера, и файл лежит под вчерашней датой.
             */
            $keyOwner = OnlyOfficeDoc::where('doc_key', $documentKey)->first();

            if ($keyOwner) {
                $newKey = $this->generateDocumentKey();
                $source = $keyOwner->doc_path . $documentKey . '.docx';
                $target = $ood_path . $newKey . '.docx';

                try {
                    if (Storage::disk('ftp')->exists($source)) {
                        Storage::disk('ftp')->put($target, Storage::disk('ftp')->get($source));
                    } else {
                        // Исходника нет — документ создастся из пустого шаблона.
                        // Это лучше, чем падение: пользователь увидит документ
                        // и сможет вложить файл заново.
                        Log::warning('[document] исходный docx не найден при повторной отправке', [
                            'doc_id' => $document->id,
                            'source' => $source,
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::error('[document] не удалось скопировать docx под новый ключ', [
                        'doc_id' => $document->id,
                        'source' => $source,
                        'target' => $target,
                        'error'  => $e->getMessage(),
                    ]);
                }

                $documentKey = $newKey;
            }

            $onlyOfficeDoc = new OnlyOfficeDoc();
            $onlyOfficeDoc->doc_type = "DOC";
            $onlyOfficeDoc->doc_id = $document->id;
            $onlyOfficeDoc->doc_key = $documentKey;
            $onlyOfficeDoc->doc_path = $ood_path;
            $onlyOfficeDoc->save();

            $this->onlyOfficeService->createWordToHtmlConverted($documentKey);
        }

        if ($request->doc_org){
            $journalAttachedOrg = new JournalAttachedOrgs();
            $journalAttachedOrg->j_id = $journal->id;
            $journalAttachedOrg->doc_org_id = $request->doc_org;
            $journalAttachedOrg->save();
        }

        if ($journal->journal->doc_code === 'ORDER_F' && $request->to_dep) {
            $doc_to_dep = new DocToDeps();
            $doc_to_dep->j_id = $journal->id;
            $doc_to_dep->dep_id = $request->to_dep;
            $doc_to_dep->save();
        }
    }

    public static function generateDocumentKey(): string
    {
        $randomString = bin2hex(random_bytes(6)); // 12 characters + 1 extra for odd length
        $randomString = substr($randomString, 0, 13); // Ensure exactly 13 characters

        $timestamp = time();

        return "{$randomString}_{$timestamp}";
    }

}
