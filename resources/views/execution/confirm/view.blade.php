@extends('layouts.app')

<link rel="stylesheet" href="{{ asset('css/templates/universal-document-view.css') }}">
<link rel="stylesheet" href="{{ asset('css/templates/file-viewer.css') }}">

@section('content')
    <div class="work-view-page-modern">
        @include('office.journal.work.templates.header')

        <div class="document-view-layout">

            <div class="view-sidebar view-sidebar-left">
                <div class="sidebar-card-modern">
                    @include('office.journal.view-left')
                </div>
            </div>

            <div class="document-content-section" id="pdf1">
                {{-- Free-sign: PDF-viewer вместо HTML-текста (последняя версия со штампами) --}}
                @if(!empty($isFreeSignDoc) && $isFreeSignDoc)
                    @include('execution.confirm.templates.free-sign-page')
                @elseif(str_contains($journal->journal->doc_code, 'APP'))
                    @include('execution.confirm.templates.app-page')
                @elseif(str_contains($journal->journal->doc_code, 'COMMAND'))
                    @include('execution.confirm.templates.order-page')
                @elseif(str_contains($journal->journal->doc_code, 'BASE_INCOMING'))
                    @include('execution.confirm.templates.inbox-doc-page')
                @elseif(str_contains($journal->journal->doc_code, 'BASE_OUTGOING'))
                    @include('execution.confirm.templates.sent-doc-page')
                @elseif(str_contains($journal->journal->doc_code, 'HR_ORD'))
                    @include('execution.confirm.templates.hr-order-page')
                @elseif(str_contains($journal->journal->doc_code, 'REPORT_FORM'))
                    @include('execution.confirm.templates.report-form')
                @else
                    @include('execution.confirm.templates.work-doc-page')
                @endif
            </div>

            @include('templates.mini_editor_js')

            <div class="view-sidebar view-sidebar-right">
                <div class="sidebar-card-modern">
                    @if(str_contains($journal->journal->doc_code, 'BASE_OUTGOING'))
                        @include('execution.confirm.templates.view-sent-right')
                    @else
                        @include('execution.confirm.templates.view-right')
                    @endif
                </div>
            </div>
        </div>

    </div>

    @if(!str_contains($journal->journal->doc_code, 'BASE_OUTGOING'))
        @include('execution.confirm.templates.view-js')
    @endif

    @include('modals.delete-document')

{{--    @include('office.journal.view-js')--}}

    @include('print.print')

    @include('qr-code-doc.qr-code-view-js')

    @include('print.iframe-print')

    @include('e-imzo.e-imzo')

    <script type="text/javascript">
        $('.modal').each(function () {
            $(this).appendTo('body');
        });

        $('.modal').each(function () {
            $(this).appendTo('body');
        });

        $(document).ready(function () {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $('.openConfirmForm').on('click', function () {
                $('.confirmForm').show();
                let btn_id = $(this).data('id');
                let confirm_type = $(this).html();
                let modal_bg_class = "btn-success";
                if (btn_id === 2) {
                    confirm_type = "{{ __('cancel') }}";
                    modal_bg_class = "btn-warning";
                } else if (btn_id === 3) {
                    confirm_type = "{{ __('re-editing') }}";
                    modal_bg_class = "btn-warning";
                }
                $('.modal-bg-class').removeClass().addClass(`btn-modern modal-bg-class ${modal_bg_class}`);
                $('.confirm_type').html(confirm_type);
                $('#ecp_confirm_id').val(btn_id);
            });
        });
    </script>

    {{-- Просмотр вложений (PDF, Word…) во входящих: без этого карточка
         была без стилей и PDF показывался в окошке 300×150. --}}
    @include('templates.file-viewer-js')
@endsection
