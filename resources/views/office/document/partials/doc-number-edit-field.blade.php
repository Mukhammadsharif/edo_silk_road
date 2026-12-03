{{-- Поле «Номер документа» в форме редактирования (обязательное).
     При автонумерации номер выдан счётчиком и не редактируется. --}}
@php
    $dnAuto = $autoNumber ?? false;
    $dnLoc = session()->get('locale', app()->getLocale());
    $dnHint = ['uz' => 'Raqam avtomatik berilgan', 'ru' => 'Номер присвоен автоматически', 'en' => 'Number assigned automatically'][$dnLoc] ?? 'Raqam avtomatik berilgan';
@endphp
<div class="form-group-modern">
    <label>
        <i data-lucide="hash"></i>
        {{ __('document.doc_number') }}
        <span class="required">*</span>
    </label>
    <input type="text" name="doc_number" maxlength="100"
           class="form-control-modern {{ $errors->has('doc_number') ? 'is-invalid' : '' }}"
           value="{{ old('doc_number', $document->doc_number ?? '') }}"
           placeholder="{{ __('field.number') }}"
           {{ $dnAuto && $document->doc_number ? 'readonly' : '' }}
           {{ $dnAuto ? '' : 'required' }}>
    @if($dnAuto)
        <small style="color:#6b7280;">{{ $dnHint }}</small>
    @endif
    {!! $errors->first('doc_number', '<p class="error-text">:message</p>') !!}
</div>
