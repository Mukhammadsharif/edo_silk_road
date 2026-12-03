{{--
 | Поле «Номер документа» (обязательное).
 | Если для выбранного типа документа настроена автонумерация
 | (Админ → Нумерация документов), поле только для чтения и показывает
 | номер, который будет присвоен при сохранении. Иначе номер вводится вручную.
 | Тип берётся из #journal_type2 (подтип) или #journal_type.
--}}
@php
    $dnLoc = session()->get('locale', app()->getLocale());
    $dnT = [
        'uz' => ['auto' => 'Raqam saqlashda avtomatik beriladi', 'manual' => 'Ushbu hujjat turi uchun raqamni qo\'lda kiriting'],
        'ru' => ['auto' => 'Номер будет присвоен автоматически при сохранении', 'manual' => 'Для этого типа документа номер вводится вручную'],
        'en' => ['auto' => 'The number will be assigned automatically on save', 'manual' => 'Enter the number manually for this document type'],
    ];
    $dnL = $dnT[$dnLoc] ?? $dnT['uz'];
@endphp

<div class="form-group-modern doc-number-field">
    <label>
        <i data-lucide="hash"></i>
        {{ __('document.doc_number') }}
        <span class="required">*</span>
    </label>
    <input type="text" name="doc_number"
           class="form-control-modern doc-number-input {{ $errors->has('doc_number') ? 'is-invalid' : '' }}"
           value="{{ old('doc_number') }}"
           placeholder="{{ __('field.number') }}"
           maxlength="100"
           required>
    <small class="doc-number-hint" style="display:none; color:#6b7280;"></small>
    {!! $errors->first('doc_number', '<p class="error-text">:message</p>') !!}
</div>

<script>
    (function initDocNumberField() {
        if (!window.jQuery) {
            return document.addEventListener('DOMContentLoaded', initDocNumberField);
        }
        var $ = window.jQuery;
        var texts = @json($dnL);

        window.refreshDocNumberField = function () {
            var typeId = $('#journal_type2').val() || $('#journal_type').val();
            var $fields = $('.doc-number-field');
            if (!typeId || !$fields.length) return;

            $.getJSON('/office/get-doc-number/' + typeId, function (res) {
                $fields.each(function () {
                    var $input = $(this).find('.doc-number-input');
                    var $hint = $(this).find('.doc-number-hint');
                    if (res && res.auto) {
                        $input.val(res.preview).prop('readonly', true).data('auto', 1);
                        $hint.text(texts.auto).show();
                    } else {
                        if ($input.data('auto')) $input.val('');
                        $input.prop('readonly', false).data('auto', 0);
                        $hint.text(texts.manual).show();
                    }
                });
            });
        };

        // Не через $(fn): на страницах со старым jQuery чужой ready-обработчик
        // (theme.min.js / PerfectScrollbar) падает, и очередь ready больше не вызывается.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', window.refreshDocNumberField);
        } else {
            window.refreshDocNumberField();
        }
    })();
</script>
