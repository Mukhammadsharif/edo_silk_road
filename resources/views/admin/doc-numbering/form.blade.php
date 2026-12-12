@extends('layouts.app')

@php
    $loc = session()->get('locale', app()->getLocale());
    $t = [
        'uz' => ['title'=>'Hujjatlarni raqamlash','create'=>'Sozlama qo\'shish','edit'=>'Sozlamani tahrirlash','type'=>'Hujjat turi','dep'=>'Bo\'lim','all'=>'Barcha bo\'limlar (umumiy)','prefix'=>'Prefiks','suffix'=>'Suffiks','padding'=>'Raqam uzunligi (0 — nolsiz)','start'=>'Boshlang\'ich raqam','yearly'=>'Har yili raqamlashni 1 dan boshlash','org'=>'Tashkilot','preview'=>'Namuna','hint'=>'Prefiks/suffiksda ishlatish mumkin: {YYYY} — yil, {YY} — yilning 2 raqami, {MM} — oy, {DEP} — bo\'lim kodi.','save'=>'Saqlash','next'=>'Keyingi raqam','next_hint'=>'Keyingi hujjat oladigan raqam. Raqamlashni boshqa raqamdan davom ettirish uchun o\'zgartiring; band raqamlar o\'tkazib yuboriladi.','back'=>'Orqaga'],
        'ru' => ['title'=>'Нумерация документов','create'=>'Добавить настройку','edit'=>'Редактировать настройку','type'=>'Тип документа','dep'=>'Отдел','all'=>'Все отделы (общая)','prefix'=>'Префикс','suffix'=>'Суффикс','padding'=>'Длина номера (0 — без ведущих нулей)','start'=>'Начальный номер','yearly'=>'Начинать нумерацию с 1 каждый год','org'=>'Организация','preview'=>'Пример','hint'=>'В префиксе/суффиксе можно использовать: {YYYY} — год, {YY} — две цифры года, {MM} — месяц, {DEP} — код отдела.','save'=>'Сохранить','next'=>'Следующий номер','next_hint'=>'Номер, который получит следующий документ. Измените, чтобы продолжить нумерацию с другого номера; занятые номера пропускаются.','back'=>'Назад'],
        'en' => ['title'=>'Document numbering','create'=>'Add setting','edit'=>'Edit setting','type'=>'Document type','dep'=>'Department','all'=>'All departments (common)','prefix'=>'Prefix','suffix'=>'Suffix','padding'=>'Number length (0 — no leading zeros)','start'=>'Start number','yearly'=>'Restart numbering from 1 every year','org'=>'Organization','preview'=>'Preview','hint'=>'Prefix/suffix may contain: {YYYY} — year, {YY} — 2-digit year, {MM} — month, {DEP} — department code.','save'=>'Save','next'=>'Next number','next_hint'=>'The number the next document will get. Change it to continue numbering from another number; numbers already in use are skipped.','back'=>'Back'],
    ];
    $L = $t[$loc] ?? $t['uz'];
    $isEdit = $template !== null;
    $pageTitle = $isEdit ? $L['edit'] : $L['create'];
@endphp

@section('content')
    <link href="{{ asset('css/templates/common-document-styles.css') }}" rel="stylesheet">
    <link href="{{ asset('css/templates/select2.css') }}" rel="stylesheet">

    <div class="document-page-modern">
        <div class="page-header-modern">
            <div class="header-content">
                <div class="header-left">
                    <div class="header-icon"><i data-lucide="hash"></i></div>
                    <div class="header-text"><h1>{{ $pageTitle }}</h1></div>
                </div>
                <div class="header-center">@include('templates.alert')</div>
                <nav class="breadcrumb-modern" style="margin-top: 1.5rem;">
                    <a href="{{ route('home') }}" class="breadcrumb-item"><i data-lucide="home"></i></a>
                    <i data-lucide="chevron-right" class="breadcrumb-separator"></i>
                    <a href="{{ route('doc-numbering.index', ['org' => $orgId]) }}" class="breadcrumb-item"><span>{{ $L['title'] }}</span></a>
                    <i data-lucide="chevron-right" class="breadcrumb-separator"></i>
                    <span class="breadcrumb-item active">{{ $pageTitle }}</span>
                </nav>
            </div>
        </div>

        <div class="content-wrapper-modern">
            <div class="table-card-modern">
                <div class="content-card-body" style="padding: 1.5rem;">
                    <form method="POST" action="{{ $isEdit ? route('doc-numbering.update', $template->id) : route('doc-numbering.store') }}">
                        @csrf
                        @if($isEdit) @method('PUT') @endif

                        <div class="row">
                            @if($canPickOrg && !$isEdit)
                                <div class="col-md-12">
                                    <div class="form-group-modern">
                                        <label class="form-label-modern"><i data-lucide="building"></i> {{ $L['org'] }} <span class="text-danger">*</span></label>
                                        <select name="org" class="form-control-modern select2"
                                                onchange="window.location.href='{{ route('doc-numbering.create') }}?org='+this.value">
                                            @foreach($organizations as $org)
                                                <option value="{{ $org->id }}" {{ (int)$orgId === (int)$org->id ? 'selected':'' }}>
                                                    {{ \App\Models\Admin\OrganizationUnits::lang($org->id) }}
                                                </option>
                                            @endforeach
                                        </select>
                                        {!! $errors->first('org', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                    </div>
                                </div>
                            @else
                                <input type="hidden" name="org" value="{{ $orgId }}">
                            @endif

                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern"><i data-lucide="file-type"></i> {{ $L['type'] }} <span class="text-danger">*</span></label>
                                    <select name="journal_type_id" class="form-control-modern select2" required>
                                        <option value="">{{ __('action.choose') }}</option>
                                        @foreach($journalTypes as $jt)
                                            <option value="{{ $jt['id'] }}" {{ (int) old('journal_type_id', $template->journal_type_id ?? 0) === $jt['id'] ? 'selected' : '' }}>
                                                {{ $jt['name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    {!! $errors->first('journal_type_id', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern"><i data-lucide="network"></i> {{ $L['dep'] }}</label>
                                    <select name="department_id" class="form-control-modern select2">
                                        <option value="">{{ $L['all'] }}</option>
                                        @foreach($departments as $dep)
                                            <option value="{{ $dep->id }}" data-code="{{ $dep->code }}"
                                                {{ (int) old('department_id', $template->department_id ?? 0) === $dep->id ? 'selected' : '' }}>
                                                {{ \App\Models\Admin\Department::lang($dep->id) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    {!! $errors->first('department_id', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern"><i data-lucide="chevrons-left"></i> {{ $L['prefix'] }}</label>
                                    <input type="text" name="prefix" id="dnPrefix" maxlength="50" class="form-control-modern"
                                           value="{{ old('prefix', $template->prefix ?? '') }}" placeholder="ТД-">
                                    {!! $errors->first('prefix', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern"><i data-lucide="chevrons-right"></i> {{ $L['suffix'] }}</label>
                                    <input type="text" name="suffix" id="dnSuffix" maxlength="50" class="form-control-modern"
                                           value="{{ old('suffix', $template->suffix ?? '') }}" placeholder="/{YYYY}">
                                    {!! $errors->first('suffix', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern"><i data-lucide="ruler"></i> {{ $L['padding'] }}</label>
                                    <input type="number" name="padding" id="dnPadding" min="0" max="10" class="form-control-modern"
                                           value="{{ old('padding', $template->padding ?? 0) }}">
                                    {!! $errors->first('padding', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern"><i data-lucide="play"></i> {{ $L['start'] }}</label>
                                    <input type="number" name="start_number" id="dnStart" min="1" class="form-control-modern"
                                           value="{{ old('start_number', $template->start_number ?? 1) }}">
                                    {!! $errors->first('start_number', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                </div>
                            </div>

                            @if($isEdit)
                                <div class="col-md-6">
                                    <div class="form-group-modern">
                                        <label class="form-label-modern"><i data-lucide="skip-forward"></i> {{ $L['next'] }}</label>
                                        <input type="number" name="next_number" id="dnNext" min="1" class="form-control-modern"
                                               value="{{ old('next_number', $nextNumber ?? '') }}">
                                        <small class="text-muted d-block mt-1">{{ $L['next_hint'] }}</small>
                                        {!! $errors->first('next_number', '<p class="text-danger mt-1 mb-0">:message</p>') !!}
                                    </div>
                                </div>
                            @endif

                            <div class="col-md-12">
                                <label class="dn-check">
                                    <input type="checkbox" name="reset_yearly" value="1"
                                        {{ old('reset_yearly', $isEdit ? $template->reset_yearly : true) ? 'checked' : '' }}>
                                    <span>{{ $L['yearly'] }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="dn-preview">
                            <div><i data-lucide="eye"></i> {{ $L['preview'] }}: <strong id="dnPreview"></strong></div>
                            <small>{{ $L['hint'] }}</small>
                        </div>

                        <div style="display:flex; gap:10px; margin-top:1.25rem;">
                            <button type="submit" class="btn-modern btn-primary" style="width:auto;"><i data-lucide="save"></i> {{ $L['save'] }}</button>
                            <a href="{{ route('doc-numbering.index', ['org' => $orgId]) }}" class="btn-modern btn-secondary" style="width:auto;"><i data-lucide="arrow-left"></i> {{ $L['back'] }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <style>
        .form-label-modern { display:flex; align-items:center; gap:6px; font-weight:600; font-size:.85rem; color:#6b7280; margin:0 0 .4rem; }
        .form-label-modern i { width:15px; height:15px; color:#794DFD; }
        .dn-check { display:flex; align-items:center; gap:8px; font-weight:500; margin:.5rem 0 0; cursor:pointer; }
        .dn-preview { margin-top:1.25rem; padding:12px 14px; background:#f7f4ff; border:1px solid #e6ddff; border-radius:12px; }
        .dn-preview > div { display:flex; align-items:center; gap:8px; color:#5b34d6; }
        .dn-preview i { width:16px; height:16px; }
        .dn-preview small { display:block; margin-top:6px; color:#6b7280; }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) lucide.createIcons();
            if (window.jQuery && $.fn.select2) $('.select2').select2({ width: '100%' });

            const now = new Date();
            function expand(s) {
                const dep = $('select[name="department_id"] option:selected').data('code') || '';
                return (s || '')
                    .replaceAll('{YYYY}', String(now.getFullYear()))
                    .replaceAll('{YY}', String(now.getFullYear()).slice(-2))
                    .replaceAll('{MM}', String(now.getMonth() + 1).padStart(2, '0'))
                    .replaceAll('{DEP}', dep);
            }
            function render() {
                const pad = parseInt($('#dnPadding').val()) || 0;
                // При редактировании пример — это следующий номер, при создании — начальный
                const src = $('#dnNext').length ? $('#dnNext') : $('#dnStart');
                const start = Math.max(parseInt(src.val()) || 1, 1);
                $('#dnPreview').text(expand($('#dnPrefix').val()) + String(start).padStart(pad, '0') + expand($('#dnSuffix').val()));
            }
            $('#dnPrefix, #dnSuffix, #dnPadding, #dnStart, #dnNext').on('input', render);
            $('select[name="department_id"]').on('change', render);
            render();
        });
    </script>
@endsection
