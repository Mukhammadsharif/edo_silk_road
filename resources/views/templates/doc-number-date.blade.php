{{--
 | Шапка документа: регистрационный номер слева, дата справа.
 | Ожидает $document (doc_number, doc_date). Без номера — только дата, как раньше.
 | Таблица, а не flex: шаблон подключается и в pdf/*, которые рендерит dompdf.
 | Класс sent-doc-date-number оставлен у даты — прежние стили даты сохраняются.
--}}
<table class="doc-number-date-row" style="width:100%; border-collapse:collapse; border:none; margin:0;">
    <tr>
        <td class="doc-reg-number" style="text-align:left; vertical-align:top; padding:0; border:none; font-weight:600; white-space:nowrap;">
            @if(filled($document->doc_number ?? null))
                № {{ $document->doc_number }}
            @endif
        </td>
        <td style="text-align:right; vertical-align:top; padding:0; border:none;">
            <div class="sent-doc-date-number" style="float:none;">
                {{ date('d.m.Y', strtotime($document->doc_date)) }}
            </div>
        </td>
    </tr>
</table>
