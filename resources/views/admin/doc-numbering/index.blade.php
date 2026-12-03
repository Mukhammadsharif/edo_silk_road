@extends('layouts.app')

@php
    $loc = session()->get('locale', app()->getLocale());
    $t = [
        'uz' => ['title'=>'Hujjatlarni raqamlash','sub'=>'Prefiks va suffikslar','type'=>'Hujjat turi','dep'=>'Bo\'lim','all'=>'Barcha bo\'limlar','prefix'=>'Prefiks','suffix'=>'Suffiks','next'=>'Keyingi raqam','yearly'=>'Har yili qaytadan','org'=>'Tashkilot','create'=>'Sozlama qo\'shish','empty'=>'Sozlamalar yo\'q. Sozlamasi yo\'q turdagi hujjatlar uchun raqam qo\'lda kiritiladi.','confirm'=>'Tanlangan sozlama o\'chiriladi!','edit'=>'Tahrirlash','delete'=>'O\'chirish','yes'=>'Ha','no'=>'Yo\'q'],
        'ru' => ['title'=>'Нумерация документов','sub'=>'Префиксы и суффиксы','type'=>'Тип документа','dep'=>'Отдел','all'=>'Все отделы','prefix'=>'Префикс','suffix'=>'Суффикс','next'=>'Следующий номер','yearly'=>'Сброс каждый год','org'=>'Организация','create'=>'Добавить настройку','empty'=>'Настроек нет. Для типов без настройки номер вводится вручную.','confirm'=>'Выбранная настройка будет удалена!','edit'=>'Редактировать','delete'=>'Удалить','yes'=>'Да','no'=>'Нет'],
        'en' => ['title'=>'Document numbering','sub'=>'Prefixes and suffixes','type'=>'Document type','dep'=>'Department','all'=>'All departments','prefix'=>'Prefix','suffix'=>'Suffix','next'=>'Next number','yearly'=>'Reset yearly','org'=>'Organization','create'=>'Add setting','empty'=>'No settings. Numbers for types without a setting are entered manually.','confirm'=>'The selected setting will be deleted!','edit'=>'Edit','delete'=>'Delete','yes'=>'Yes','no'=>'No'],
    ];
    $L = $t[$loc] ?? $t['uz'];
@endphp

@section('content')
    <link href="{{ asset('css/templates/common-document-styles.css') }}" rel="stylesheet">
    <link href="{{ asset('css/templates/permissions/permissions-modern.css') }}" rel="stylesheet">
    <link href="{{ asset('css/templates/select2.css') }}" rel="stylesheet">

    <div class="document-page-modern">
        <div class="page-header-modern">
            <div class="header-content">
                <div class="header-left">
                    <div class="header-icon"><i data-lucide="hash"></i></div>
                    <div class="header-text">
                        <h1>{{ $L['title'] }}</h1>
                        <p>{{ $L['title'] }} / {{ $L['sub'] }}</p>
                    </div>
                </div>
                <div class="header-center">@include('templates.alert')</div>
                <nav class="breadcrumb-modern" style="margin-top: 1.5rem;">
                    <a href="{{ route('home') }}" class="breadcrumb-item">
                        <i data-lucide="home"></i><span>{{ __('menu.home') }}</span>
                    </a>
                    <i data-lucide="chevron-right" class="breadcrumb-separator"></i>
                    <span class="breadcrumb-item active">{{ $L['title'] }}</span>
                </nav>
            </div>
        </div>

        <div class="content-wrapper-modern">
            @if($canPickOrg)
                <div class="table-card-modern" style="margin-bottom: 1.25rem;">
                    <form action="{{ route('doc-numbering.index') }}" method="get" class="dn-filter-form">
                        <div class="dn-filter-field">
                            <label class="form-label-modern"><i data-lucide="building"></i> {{ $L['org'] }}</label>
                            <select name="org" class="form-control-modern select2" onchange="this.form.submit()">
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ (int)$orgId === (int)$org->id ? 'selected':'' }}>
                                        {{ \App\Models\Admin\OrganizationUnits::lang($org->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
            @endif

            <div class="table-card-modern">
                <div class="filters-header">
                    <div class="filters-title">
                        <i data-lucide="list"></i>
                        <span>{{ $L['sub'] }}</span>
                    </div>
                    <a href="{{ route('doc-numbering.create', ['org' => $orgId]) }}" class="btn-modern btn-primary" style="width: auto;">
                        <i data-lucide="circle-plus"></i> {{ $L['create'] }}
                    </a>
                </div>

                <div class="table-wrapper-modern">
                    <table class="modern-table">
                        <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th style="text-align:left;">{{ $L['type'] }}</th>
                            <th style="text-align:left;">{{ $L['dep'] }}</th>
                            <th>{{ $L['prefix'] }}</th>
                            <th>{{ $L['suffix'] }}</th>
                            <th>{{ $L['yearly'] }}</th>
                            <th>{{ $L['next'] }}</th>
                            <th style="width: 120px;">{{ __('field.actions') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($models as $key => $model)
                            <tr id="rowID{{ $model->id }}" class="table-row-modern">
                                <td class="td-number">{{ $key + 1 }}</td>
                                <td style="text-align:left;"><strong>{{ $typeNames[$model->journal_type_id] ?? ('#'.$model->journal_type_id) }}</strong></td>
                                <td style="text-align:left;">
                                    {{ $model->department ? \App\Models\Admin\Department::lang($model->department->id) : $L['all'] }}
                                </td>
                                <td style="text-align:center;"><code>{{ $model->prefix ?: '—' }}</code></td>
                                <td style="text-align:center;"><code>{{ $model->suffix ?: '—' }}</code></td>
                                <td style="text-align:center;">{{ $model->reset_yearly ? $L['yes'] : $L['no'] }}</td>
                                <td style="text-align:center;"><span class="count-badge">{{ $previews[$model->id] ?? '' }}</span></td>
                                <td class="td-action">
                                    <div class="action-buttons-group">
                                        <a href="{{ route('doc-numbering.edit', $model->id) }}" class="action-btn edit-btn" title="{{ $L['edit'] }}">
                                            <i data-lucide="square-pen"></i>
                                        </a>
                                        <button value="{{ $model->id }}" class="action-btn delete-btn delete_btn" title="{{ $L['delete'] }}">
                                            <i data-lucide="trash-2"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center; padding:2rem; color:#9ca3af;">{{ $L['empty'] }}</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="DeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content modern-modal">
                <div class="modal-header modern-modal-header">
                    <div class="modal-icon-wrapper danger"><i data-lucide="alert-triangle"></i></div>
                    <h4>{{ $L['delete'] }}</h4>
                    <button type="button" class="close-modal" data-dismiss="modal" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="modal-body modern-modal-body">
                    <p><i data-lucide="message-circle"></i> {{ $L['confirm'] }}</p>
                    <input type="hidden" id="deleteing_id">
                </div>
                <div class="modal-footer modern-modal-footer">
                    <button type="button" class="btn-modern btn-secondary" data-dismiss="modal"><i data-lucide="x"></i> {{ __('action.close') }}</button>
                    <button type="button" class="btn-modern btn-danger yes_delete_btn"><i data-lucide="trash-2"></i> {{ __('action.yes_delete') }}</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .dn-filter-form { display:flex; gap:14px; align-items:flex-end; padding: 1rem 1.25rem 1.25rem; }
        .dn-filter-field { display:flex; flex-direction:column; gap:.4rem; min-width:280px; }
        .form-label-modern { display:flex; align-items:center; gap:6px; font-weight:600; font-size:.85rem; color:#6b7280; margin:0; }
        .form-label-modern i { width:15px; height:15px; color:#794DFD; }
        @media (max-width: 640px) { .dn-filter-field { width:100%; min-width:0; } }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) lucide.createIcons();
            if (window.jQuery && $.fn.select2) $('.select2').select2({ width: '100%' });
        });

        $(document).on('click', '.delete_btn', function () {
            $('#deleteing_id').val($(this).val());
            $('#DeleteModal').modal('show');
        });

        $(document).on('click', '.yes_delete_btn', function () {
            let id = $('#deleteing_id').val();
            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
            $.ajax({
                type: "DELETE",
                url: "/admin/doc-numbering/" + id,
                dataType: "json",
                success: function (response) {
                    $('#DeleteModal').modal('hide');
                    if (response.status === 200) {
                        $("#rowID" + id).fadeOut(400, function () { $(this).remove(); });
                        if (typeof showSuccessMessageInTopCenter === 'function') showSuccessMessageInTopCenter('top-center');
                    } else if (typeof showErrorMessageInTopCenter === 'function') {
                        showErrorMessageInTopCenter('top-center');
                    }
                },
                error: function () {
                    $('#DeleteModal').modal('hide');
                    if (typeof showErrorMessageInTopCenter === 'function') showErrorMessageInTopCenter('top-center');
                }
            });
        });
    </script>
@endsection
