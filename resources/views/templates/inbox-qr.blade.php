{{-- QR-код входящего документа привязан к руководителю, утвердившему
     резолюцию (шаг RESOL). Пока резолюция не подписана, signQrCode()
     отдаёт заглушку; после подписи (статус шага 5/6) — QR на /d/{doc_code}.
     Разметка как у блока подписанта рабочих документов. --}}
@php
    $resolutionStep = \App\Models\Document\DocumentExecutionSteps::where('j_id', $journal->id)
        ->whereHas('role', fn ($r) => $r->where('doc_code', 'RESOL'))
        ->first();
@endphp
@if($resolutionStep)
    <div class="inbox-qr-section">
        <table class="signature-table">
            <tr>
                <td class="position-cell">
                    <span class="position-label">{{ ['uz' => 'Lavozim', 'kr' => 'Лавозим', 'ru' => 'Должность', 'en' => 'Position'][$document->doc_lang ?? ''] ?? 'Lavozim' }}:</span>
                    <span class="position-value">{{ $resolutionStep->toSign?->userPost?->docLang($resolutionStep->toSign->userPost->id, $document->doc_lang) ?? '' }}</span>
                </td>
                <td class="qr-cell">
                    <div class="qr-wrapper">
                        {!! $resolutionStep->signQrCode($document->id, $resolutionStep->to_user, $resolutionStep->id) !!}
                    </div>
                </td>
                <td class="name-cell">
                    <span class="name-value">{{ $resolutionStep->toSign?->personal?->shortNamelang($document->doc_lang) ?? '' }}</span>
                    <span class="status-badge-print {{ $resolutionStep->statusSign->badgeClass ?? '' }}">
                        {{ $resolutionStep->statusSign?->lang($resolutionStep->statusSign->id) ?? '' }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <link rel="stylesheet" href="{{ asset('css/templates/office/journal/work/templates/signer.css') }}">
@endif
