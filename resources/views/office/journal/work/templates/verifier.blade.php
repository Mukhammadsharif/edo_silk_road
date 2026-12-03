{{-- ИСПРАВЛЕНО: блок строится на $directorDocument (шаг RESOL).
     Без проверки падал на signQrCode() / ->toUser, если роли RESOL нет. --}}
@if(!empty($directorDocument))
<div class="verifier-section-modern">
    <table class="signature-table">
        <tr>
            <td class="position-cell">
                <span class="position-label">{{ ['uz' => 'Lavozim', 'kr' => 'Лавозим', 'ru' => 'Должность', 'en' => 'Position'][$document->doc_lang ?? ''] ?? 'Lavozim' }}:</span>
                <span class="position-value">{{ optional(optional($directorDocument->toUser)->userPost)->docLang(optional(optional($directorDocument->toUser)->userPost)->id, $document->doc_lang) ?? '' }}</span>
            </td>
            <td class="qr-cell">
                <div class="qr-wrapper">
                    {!! $directorDocument->signQrCode($document->id, $directorDocument->to_user, $directorDocument->id) !!}
                </div>
                @if($directorDocument->status > 1)
                    <div class="sign-date">{{ date('d.m.Y', strtotime($directorDocument->updated_at)) }}</div>
                @endif
            </td>
            <td class="name-cell">
                <span class="name-value">{{ $directorDocument->toUser->personal->shortNameLang($document->doc_lang)??''}}</span>
            </td>
        </tr>
    </table>
</div>

@endif

<link rel="stylesheet" href="{{ asset('css/templates/office/journal/work/templates/verifier.css') }}">
