<div class="view-right-modern">
    {{-- v54: при отсутствии резолюции форма создания рендерится ВСЕГДА,
         но для fs с необязательной резолюцией — СКРЫТА (display:none);
         её раскрывает кнопка «Заполнить резолюцию» из блока подписи ниже.
         Ветвление @if/@else заменено на два независимых @if — для
         fs-optional рендерятся ОБА блока (форма создания + подпись). --}}
    @if(!$directorResolution)
        <div id="fsResFillWrap" @if(!empty($fsResolutionOptional)) style="display:none" @endif>
        @if($directorDocument->status > 0)
            <div class="execution-card-modern">
                <div class="card-header-modern">
                    <i data-lucide="clipboard-check" class="text-white"></i>
                    <h3>{{ __('title.execution') }}</h3>
                </div>
                <div class="performers-list-modern">
                    @if(count($edoCancelMessages))
                        <div class="ml-10 scrollable_div">
                            @foreach($edoCancelMessages as $edoCancelMessage)
                                <div class="profile-pic">
                                    <p>
                                        <strong>{{ __('status.exec_status') }}:</strong>
                                        <span class="badge {{ $edoCancelMessage->statusCancel->bg_class??'' }}">
                                    {{ __($edoCancelMessage->statusCancel->lang_code??'unk') }}
                                </span>
                                    </p>
                                    <p>
                                        <strong>{{ __('status.date_sent_for_execution') }}:</strong>
                                        {{ date('d.m.y, H:i', strtotime($edoCancelMessage->created_at)) }}
                                    </p>
                                    <p>
                                        <strong>{{ __('comment.comment') }}:</strong>
                                        {!! $edoCancelMessage->description??'' !!}
                                    </p>
                                    <hr>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="p-4 mt-15">
                        <div class="row text-center">
                            <div class="col-4 border-right">
                                <p>{{ __('status.exec_status') }}:</p>
                                <span class="badge {{ $journal->statusWork->badgeClass??'' }}">
                                {{ $journal->statusWork->lang($journal->statusWork->id)??'unk' }}
                            </span>
                            </div>
                            <div class="col-4 border-right">
                                <p>{{ __('field.created_date') }}:</p>
                                <i data-lucide="clock"></i>
                                {{ date('d.m.y, H:i', strtotime($directorDocument->updated_at)) }}
                            </div>
                            <div class="col-4">
                                <p>
                                    {{ $directorDocument->toUser->userPost->lang($directorDocument->toUser->userPost->id)??'' }}
                                    :
                                </p>
                                <h6 class="fw-700">
                                    {{ $directorDocument->toUser->personal->l_name??'' }}
                                    {{ $directorDocument->toUser->personal->f_name??'' }}
                                </h6>
                            </div>
                        </div>
                    </div>

                    @if($journal->status == 8)
                        <div class="row" hidden>
                            <div class="col-md-12 mb-10">
                                <button type="button" id="letterChip" class="btn-modern btn-primary" disabled>
                                    {{ __('action.create_resolution') }}
                                </button>
                            </div>
                        </div>

                        <div id="edoUsers">
                            <label>{{ __('action.select_performers') }} <span class="text-red">*</span></label>
                            <div class="input-group mb-2 mt-2">
                                <input type="text" class="form-control-modern mr-5" id="searchResPerformers"
                                       placeholder="{{ __('action.search') }}...">
                                <input type="text" id="doc_id" value="{{ $journal->doc_id }}" hidden>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 without-header">
                                    <tbody id="unSelectedUsers">
                                    </tbody>
                                </table>
                            </div>
                            <hr>
                        </div>

                        {{-- ИСПРАВЛЕНО: было name=testform.
                             На странице резолюции ТРИ формы с этим именем, а sign()
                             из e-imzo.blade.php читает document.testform — браузер
                             отдаёт ПЕРВУЮ, то есть эту (создание резолюции).
                             У неё нет ecp_doc_type -> подпись уходила в default
                             -> "document not found".
                             Эта форма отправляется обычным submit, testform ей не нужен. --}}
                        <form name="resolutionCreateForm" id="resForm" method="POST"
                              action="{{ route('document.create-resolution', $journal->id) }}">
                            @csrf
                            @method('POST')
                            <div id="resDocForm" class="mt-10">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>{{ __('field.selected_performers') }}</label>
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0 without-header">
                                                    <tbody id="selectedUsers" class="selected_users">
                                                    @foreach($execution_users as $key => $item)
                                                        <tr class="feed-item bg-light listItem{{$item->id??''}}">
                                                            <td>
                                                                <button value="{{$item->id??''}}" type="button"
                                                                        class="close removeItem">
                                                                    <span class="text-danger"
                                                                          aria-hidden="true">×</span>
                                                                </button>

                                                                <div class="d-inline-block align-middle">
                                                                    <div class="d-inline-block">
                                                                        <h6 class="mb-0">{{ $item->personal->fullName()??'' }}</h6>
                                                                        <p class="mb-0">
                                                                            {{ $item->userPost->lang($item->userPost->id)??'' }}
                                                                        </p>
                                                                    </div>
                                                                    <br><br>

                                                                    <small class="float-left removeItem">
                                                                        <select class="form-control-modern select2"
                                                                                name="user_role[]">
                                                                            @foreach($resolutionExecRoles as $r_key => $role)
                                                                                <option
                                                                                    value="{{ $role->id }}" {{ ($r_key == 1 ? "selected":"") }}>
                                                                                    {{ $role->lang($role->lang_id) }}
                                                                                </option>
                                                                            @endforeach
                                                                        </select>
                                                                    </small>

                                                                    <input value="{{ $item->id??'' }}" name="user_id[]"
                                                                           hidden/>
                                                                    <input value="{{ $item->dep_id }}" name="dep_id[]"
                                                                           hidden/>

                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <div class="form-group row">
                                            <div class="col-sm-6">
                                                <label>{{ __('field.resolution_type') }}</label>
                                                <select class="form-control-modern select2" style="width: 100%" name="r_type">
                                                    @foreach($resolutionTypes as $key => $task)
                                                        <option value="{{ $task->id }}">
                                                            {{ $task->lang($task->lang_id) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-sm-6">
                                                <label>{{ __('field.perf_term') }} <span
                                                        class="text-red">*</span></label>
                                                <input type="date" name="perf_term" class="form-control-modern" value=""
                                                       required/>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>{{ __('field.resolution_text') }}</label>
                                            <textarea name="ecp_r_text" id="div_editor1"></textarea>
                                        </div>

                                        <div class="col-sm-12 mt-5">
                                            <label hidden><i
                                                    data-lucide="key-round"></i> {{ __('action.to_sign_by_key') }}
                                            </label><br>
                                            <div class="row">
                                                <div class="col-md-5 mb-10">
                                                    <button type="submit"
                                                            class="btn-modern btn-primary confirmBtn modal-bg-class"
                                                            onclick="signLogin()" id="btnConfLogin">
                                                        <span
                                                            class="confirm_type">{{ __('action.create_resolution') }}</span>
                                                    </button>
                                                </div>

                                                <div class="col-md-6 mb-10">
                                                    <button type="button"
                                                            class="btn-modern btn-warning mr-2 openCancelReturnModal"
                                                            data-id="3">
                                                        {{ __('action.back_edit') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>

                    @endif
                </div>
            </div>
        @endif
        </div>{{-- /#fsResFillWrap --}}
    @endif
    {{-- v54: блок подписи — при резолюции ИЛИ при fs-optional (без неё) --}}
    @if($directorResolution || !empty($fsResolutionOptional))
        @if($directorDocument)
            <div class="execution-card-modern">
                <div class="card-header-modern">
                    <i data-lucide="clipboard-check" class="text-white"></i>
                    <h3>{{ __('title.execution') }}</h3>
                </div>
                <div class="performers-list-modern">
                    <div class="p-4 mt-15">
                        <div class="row text-center">
                            <div class="col-4 border-right">
                                <p>{{ __('status.exec_status') }}:</p>
                                <span class="badge {{ $journal->statusWork->badgeClass??'' }}">
                                {{ $journal->statusWork->lang($journal->statusWork->id)??'unk' }}
                            </span>
                            </div>
                            <div class="col-4 border-right">
                                <p>{{ __('field.created_date') }}:</p>
                                <i data-lucide="clock"></i>
                                {{ date('d.m.y, H:i', strtotime($directorDocument->updated_at)) }}
                            </div>
                            <div class="col-4">
                                <p>
                                    {{ $directorDocument->toUser->userPost->lang($directorDocument->toUser->userPost->id)??'' }}
                                    :
                                </p>
                                <h6 class="fw-700">
                                    {{ $directorDocument->toUser->personal->l_name??'' }}
                                    {{ $directorDocument->toUser->personal->f_name??'' }}
                                </h6>
                            </div>
                        </div>
                    </div>

                    {{--                    @if($journal->status == 8)--}}
                    {{--                        <div class="row">--}}
                    {{--                            <div class="col-md-12 mb-10">--}}
                    {{--                                <button type="button" class="btn btn-outline-danger mr-2 openCancelReturnModal"--}}
                    {{--                                        data-id="2">--}}
                    {{--                                    {{ __('action.cancel') }}--}}
                    {{--                                </button>--}}
                    {{--                                <button type="button" class="btn btn-outline-warning mr-2 openCancelReturnModal"--}}
                    {{--                                        data-id="3">--}}
                    {{--                                    {{ __('action.back_edit') }}--}}
                    {{--                                </button>--}}

                    {{--                                <br><br>--}}
                    {{--                            </div>--}}
                    {{--                        </div>--}}
                    {{--                    @endif--}}

                    <div class="scrollable_div">
                        <table class="table mb-5 without-header border-bottom currentResolution">
                            <tbody>
                            @foreach($selectedPerformers as $key => $item)
                                <tr>
                                    <td>
                                        <div class="d-inline-block align-middle">
                                            <div class="d-inline-block">
                                                <h6 class="mb-0">{{ $item->toUser->personal->fullName()??'' }}</h6>
                                                <p class="text-muted mb-0">
                                                    {{ $item->toDep->lang($item->toDep->id)??'' }},
                                                    {{ $item->toUser->userPost->lang($item->toUser->userPost->id)??'' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <h6 class="fw-500">
                                            <span class="badge badge-primary">
                                                {{ $item->resExecRole->lang($item->resExecRole->lang_id)??'' }}
                                            </span>
                                        </h6>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($directorResolution)
                    {{-- v52: guard — при необязательной резолюции fs этой
                         записи нет; resType->lang() на null уронил бы страницу --}}
                    <div class="profile-pic currentResolution">
                        <p>
                            <strong>{{ __('title.res_type') }}:</strong>
                            <span class="badge badge-aqua">
                            {{ $directorResolution->resType->lang($directorResolution->resType->lang_id)??'' }}
                        </span>
                        </p>
                        @if($directorResolution->res_term)
                            @include('templates.director-resolution-res-term')
                        @endif
                        <strong>{{ __('title.res_text') }}:</strong> {!! $directorResolution->res_text??'' !!}
                    </div>
                    @else
                    {{-- v54: резолюции нет и она НЕОБЯЗАТЕЛЬНА (fs) — даём выбор:
                         заполнить резолюцию (раскрывает форму создания выше)
                         или подписать сразу (форма подписи ниже). --}}
                    <div class="profile-pic currentResolution" id="fsResChoice">
                        <p style="color:#94a3b8; font-size:13px; margin:0 0 8px;">
                            <i data-lucide="info" style="width:14px;height:14px;"></i>
                            Резолюция для этого документа необязательна: заполните её
                            при необходимости или подпишите сразу — тогда документ
                            будет завершён без назначения исполнителей
                        </p>
                        <button type="button" class="btn-modern btn-primary" id="fsFillResBtn"
                                onclick="fsToggleResFill()">
                            <i data-lucide="clipboard-list"></i>
                            {{ __('action.create_resolution') }}
                        </button>
                    </div>
                    @endif


                    {{-- v55: блок выбора исполнителей нужен только когда
                         резолюция применима; для fs с необязательной
                         резолюцией (и без созданной) исполнителей не будет —
                         прячем, чтобы не путать «обязательной» звёздочкой. --}}
                    @if($directorResolution || empty($fsResolutionOptional))
                    <div id="edoUsers">
                        <label>{{ __('action.select_performers') }} <span class="text-red">*</span></label>
                        <div class="input-group mb-2 mt-2">
                            <input type="text" class="form-control-modern mr-5" id="searchResPerformers"
                                   placeholder="{{ __('action.search') }}...">
                            <input type="text" id="doc_id" value="{{ $journal->doc_id }}" hidden>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 without-header">
                                <tbody id="unSelectedUsers">
                                </tbody>
                            </table>
                        </div>
                        <hr>
                    </div>
                    @endif


                    @if($journal->status == 8)
                        <form name=testform class="loginSignForm" id="resForm" method="POST">
                            @csrf
                            @method('POST')
                            <div id="resDocForm" class="mt-10 actions-card">
                                <div class="row">
                                    <div class="col-md-12">
                                        {{-- v56: для fs с необязательной резолюцией (и без созданной)
                                             поле комментария тоже скрыто — подпись в один клик.
                                             ecp_r_text уйдёт пустым, флоу это переживает (??''). --}}
                                        @if(empty($fsResolutionOptional) || $directorResolution)
                                        <div class="form-group">
                                            <div class="form-group">
                                                <label>{{ __('title.resolution_text') }}</label>
                                                <textarea name="ecp_r_text" id="div_editor1"></textarea>
                                            </div>
                                        </div>
                                        @endif
                                        @if($signType->doc_sign_type === 1)
                                            <div class="form-group">
                                                <label><i data-lucide="key-round"></i> {{ __('action.select_ecp_key') }}
                                                </label><br>
                                                <label id="message"></label>
                                                <select name="key" class="form-control form-control-primary select2"
                                                        style="width: 100% !important;"
                                                        onchange="cbChanged(this)"></select>
                                            </div>
                                        @endif
                                        <div class="actions-body-modern">
                                            <label hidden>
                                                <i data-lucide="key-round"></i>
                                                {{ __('action.to_sign_by_key') }}
                                            </label>
                                            @if($signType->doc_sign_type === 2)
                                                <button type="submit"
                                                        class="btn-modern btn-success confirmBtn modal-bg-class"
                                                        id="btnConfLogin">
                                                    <i data-lucide="key-round"></i>
                                                    <span class="confirm_type size10">{{ __('action.to_sign') }}</span> (LOGIN)
                                                </button>
                                            @else
                                                <button type="button"
                                                        class="btn-modern btn-success confirmBtn modal-bg-class"
                                                        onclick="sign()" id="btnConfEri">
                                                    <i data-lucide="key-round"></i>
                                                    <span class="confirm_type size10">{{ __('action.to_sign') }}</span> (ERI)
                                                </button>
                                            @endif

                                            @if(isset($directorResolution) && $directorResolution)
                                                <button type="button"
                                                        class="btn-modern btn-info editResolution">
                                                    <i data-lucide="edit"></i>
                                                    <span class="size10">{{ __('action.edit_resolution') }}</span>
                                                </button>
                                            @endif

                                            <button type="button"
                                                    class="btn-modern btn-danger openCancelReturnModal"
                                                    data-id="2">
                                                <i data-lucide="ban"></i>
                                                <span class="size10">{{ __('action.cancel') }}</span>
                                            </button>
                                            <button type="button"
                                                    class="btn-modern btn-warning openCancelReturnModal"
                                                    data-id="3">
                                                <i data-lucide="edit"></i>
                                                <span class="size10">{{ __('action.back_edit') }}</span>
                                            </button>
                                        </div>
                                        <div class="col-sm-6 mt-5">
                                            <img src="{{ url('loading.gif') }}" style="display: none" width="60px"
                                                 class="loadingGif">
                                        </div>
                                        <div class="form-group">
                                            <select class="form-control" name="r_type" hidden></select>

                                            @if(!empty($isFreeSignDoc) && $isFreeSignDoc)
                                            {{-- Free-sign: единый тип, маршрут вычисляется на сервере --}}
                                            <input name="ecp_doc_type" value="free_sign_doc" hidden/>
                                        @else
                                            <input name="ecp_doc_type" value="sign_resolution" hidden/>
                                        @endif
                                            <input name="ecp_doc_id" value="{{ $document->id }}" hidden/>
                                            <input name="ecp_confirm_id" id="ecp_confirm_id" value="5" hidden>
                                        </div>
                                        <div class="form-group">
                                            <label id="keyId" hidden></label>
                                            <textarea name="pkcs7" hidden></textarea>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <div id="newResDocForm" class="mt-10">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>{{ __('title.selected_performers') }}</label>
                                            <div class="table-responsive">
                                                <table class="table table-hover mb-0 without-header">
                                                    <tbody id="selectedUsers" class="selected_users">
                                                    @foreach($selectedPerformers as $key => $item)
                                                        <tr class="feed-item bg-light listItem{{$item->toUser->id??''}}">
                                                            <td>
                                                                <button value="{{$item->toUser->id??''}}" type="button"
                                                                        class="close removeItem">
                                                                    <span class="text-danger"
                                                                          aria-hidden="true">×</span>
                                                                </button>

                                                                <div class="d-inline-block align-middle">
                                                                    <div class="d-inline-block">
                                                                        <h6 class="mb-0">{{ $item->toUser->personal->fullName()??'' }}</h6>
                                                                        <p class="mb-0">
                                                                            {{ $item->toUser->userPost->lang($item->toUser->userPost->id)??'' }}
                                                                        </p>
                                                                    </div>
                                                                    <br><br>

                                                                    <small class="float-left removeItem">
                                                                        <select class="form-control-modern select2" name="user_role[]">
                                                                            @foreach($resolutionExecRoles as $r_key => $role)
                                                                                <option
                                                                                    value="{{ $role->id }}" {{ ($r_key == 1 ? "selected":"") }}>
                                                                                    {{ $role->lang($role->lang_id) }}
                                                                                </option>
                                                                            @endforeach
                                                                        </select>
                                                                    </small>

                                                                    <input value="{{ $item->toUser->id??'' }}"
                                                                           name="user_id[]" hidden/>
                                                                    <input value="{{ $item->toUser->dep_id }}"
                                                                           name="dep_id[]" hidden/>

                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <div class="form-group row">
                                            <div class="col-sm-6">
                                                <label>{{ __('field.resolution_type') }}</label>
                                                <select class="form-control-primary select2" style="width: 100%" name="r_type">
                                                    @foreach($resolutionTypes as $key => $task)
                                                        <option value="{{ $task->id }}">
                                                            {{ $task->lang($task->lang_id) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-sm-6">
                                                <label>{{ __('field.perf_term') }}</label>
                                                {{-- v53: required только когда резолюция применима.
                                                     Поле сидит в СКРЫТОМ блоке «редактировать резолюцию»
                                                     ВНУТРИ формы подписи: нативный submit (LOGIN)
                                                     валидирует и невидимые поля -> пустая скрытая
                                                     обязательная дата блокировала подпись
                                                     («not focusable»). --}}
                                                <input type="date" name="perf_term" class="form-control-modern"
                                                       value="{{ $directorResolution->res_term??'' }}"
                                                       @if(empty($fsResolutionOptional)) required @endif/>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>{{ __('field.resolution_text') }}</label>
                                            <textarea name="ecp_r_text"
                                                      id="div_editor3">{{ $directorResolution->res_text??'' }}</textarea>
                                        </div>

                                        <div class="actions-body-modern">
                                            <button type="button" class="btn-modern btn-warning mr-2" id="closeEditRes">
                                                <i data-lucide="rotate-ccw"></i> {{ __('action.cancel') }}
                                            </button>

                                            <button type="submit"
                                                    class="btn-modern btn-primary confirmBtn">
                                                <i data-lucide="save"></i> {{ __('action.save') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            @if(count($replyDocuments) > 0)
                <div class="execution-card-modern">
                    <div class="card-header-modern">
                        <i data-lucide="mail" class="text-white"></i>
                        <h3>{{ __('title.answer_letters') }}</h3>
                    </div>
                    <div class="performers-list-modern scrollable_div">
                        @foreach($replyDocuments as $key => $doc)
                            <div class="sl-item" id="doc_{{ $doc->id }}">
                                <div class="sl-left fw-600 f-16">{{ $doc->fromUser->personal->shortName()??'' }}</div>
                                <div class="sl-right">
                                    <p class="text-muted">
                                        {{ $doc->fromUser->department->lang($doc->fromUser->department->id)??'' }}
                                    </p>
                                    <p class="mt-2">
                                        {!! $doc->res_text??'' !!}
                                    </p>

                                    @if(is_array($doc->replyFiles))
                                        <p><i class="ik ik-paperclip"></i> {{ __('document.doc_files') }}</p>
                                    @endif
                                    @foreach($doc->replyFiles as $key => $file)
                                        @switch(strtolower($file->file_ext))
                                            @case('jpg')
                                            @case('jpeg')
                                            @case('png')
                                                <div class="sl-item">
                                                    <div class="sl-right">
                                                        <div>
                                                            <a href="{{ route('r-file.pre-view',['id'=>$file->id]) }}"
                                                               target="_blank" class="link"
                                                               onclick="window.open('<?php echo('/file/r-pre-view/' . $file->id); ?>',
                                                       'modal',
                                                       'width=800,height=900,top=30,left=500');
                                                       return false;"><i
                                                                    class="fa fa-search-plus"></i> {{ $file->file_name }}
                                                            </a>
                                                            <div class="like-comm float-right">
                                                                <a href="{{ route('r-file.download', ['id'=>$file->id]) }}"
                                                                   class="link mr-10 text-warning"><i
                                                                        class="ik ik-download"></i>{{ __('action.download') }}
                                                                </a>
                                                                <i class="text-muted">({{ number_format($file->file_size/1024, 2) }}
                                                                    KB)</i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @break

                                            @case('pdf')
                                                <div class="sl-item">
                                                    <div class="sl-right">
                                                        <div>
                                                            <a href="{{ route('r-file.pre-view',['id'=>$file->id]) }}"
                                                               target="_blank" class="link"
                                                               onclick="window.open('<?php echo('/file/r-pre-view/' . $file->id); ?>',
                                                       'modal',
                                                       'width=800,height=900,top=30,left=500');
                                                       return false;">
                                                                <i class="fa fa-search-plus"></i> {{ $file->file_name }}
                                                            </a>
                                                            <div class="like-comm float-right">
                                                                <a href="{{ route('r-file.download', ['id'=>$file->id]) }}"
                                                                   class="link mr-10 text-warning"><i
                                                                        class="ik ik-download"></i>{{ __('action.download') }}
                                                                </a>
                                                                <i class="text-muted">({{ number_format($file->file_size/1024, 2) }}
                                                                    KB)</i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @break

                                            @default
                                                <div class="sl-item">
                                                    <div class="sl-right">
                                                        <div>
                                                            <a href="{{ route('r-file.download', ['id'=>$file->id]) }}"
                                                               class="link"><i
                                                                    class="fa fa-search-plus"></i> {{ $file->file_name }}
                                                            </a>
                                                            <div class="like-comm float-right">
                                                                <a href="{{ route('r-file.download', ['id'=>$file->id]) }}"
                                                                   class="link mr-10 text-warning"><i
                                                                        class="ik ik-download"></i>{{ __('action.download') }}
                                                                </a>
                                                                <i class="text-muted">({{ number_format($file->file_size/1024, 2) }}
                                                                    KB)</i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                @break

                                        @endswitch
                                    @endforeach
                                    <div class="like-comm mt-20">
                                        @if(isset($execution_step_ids) && !in_array($doc->doc_exec_step_id, $execution_step_ids))
                                            <div class="mt-10">
                                                <span class="badge badge-pill {{ $doc->statusReply->badgeClass??'' }}">
                                                    {{ __($doc->statusReply->lang($doc->statusReply->id)??'unk') }}
                                                </span>

                                                @if($doc && $doc->status == 5 && $journal->workEcpInfo($document->id, $doc->from_user)
                                                    && $journal->workEcpInfo($document->id, $doc->from_user)->docInfo)
                                                    <i data-lucide="feather" style="font-size: 18px; cursor: pointer"
                                                       onclick="showEspInfo({{ $doc->id }})"></i>

                                                    @include('templates.ecp.ecp-information')
                                                @endif
                                            </div>
                                        @endif
                                        <div class="mt-10">
                                            <i data-lucide="clock"></i> {{ date('d.m.y, H:i', strtotime($doc->created_at)) }}
                                        </div>
                                        @if($doc->from_user === $authUser->id && $journal->status !== (int)10 && !in_array($doc->status, [3,4]))
                                            <div class="mt-10">
                                                <button type="button"
                                                        class="btn btn-icon btn-outline-danger deleteItem"
                                                        data-id="{{ $doc->id }}">
                                                    <i class="ik ik-trash-2"></i>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <hr>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($selectedAddPerformers && $selectedAddPerformers->count())
                <div class="execution-card-modern">
                    <div class="card-header-modern">
                        <i data-lucide="users" class="text-white"></i>
                        <h3>{{ __('title.additional_performers') }}</h3>
                    </div>

                    <div class="card-block">
                        <div class="table-responsive">
                            <table class="table mb-0 without-header">
                                <tbody>
                                @foreach($selectedAddPerformers as $key => $item)
                                    <tr>
                                        <td>
                                            <div class="d-inline-block align-middle">
                                                <div class="d-inline-block">
                                                    <h6 class="mb-0">{{ $item->toUser->personal->fullName()??'' }}</h6>
                                                    <p class="text-muted mb-0">
                                                        {{ $item->toDep->lang($item->toDep->id)??'' }},
                                                        {{ $item->toUser->userPost->lang($item->toUser->userPost->id)??'' }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-right">
                                            <h6 class="fw-500">
                                        <span class="badge badge-primary">
                                             {{ $item->resExecRole->lang($item->resExecRole->lang_id)??'' }}
                                        </span>
                                            </h6>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if(!in_array($journal->journal->doc_code, ['BASE_INCOMING', 'BASE_OUTGOING']))
                <div class="execution-card-modern actions-card">
                    <div class="card-header-modern">
                        <i data-lucide="settings" class="text-white"></i>
                        <h3>{{ __('action.action') }}</h3>
                    </div>

                    <div class="actions-body-modern-print">
                        <button type="button" onclick="printContent()" class="btn-modern btn-secondary">
                            <i data-lucide="printer"></i> {{ __('action.print') }}
                        </button>

                        <button type="button" onclick="downloadAsPDF()" class="btn-modern btn-secondary">
                            <i data-lucide="download"></i> {{ __('action.download') }}
                        </button>
                        <input id="downloadName"
                               value="{{ $journal->journal->lang($journal->journal->lang_id)??'-' }} - {{ $journal->fromUser->personal->shortName()??'' }}"
                               hidden/>
                    </div>

                    <div class="actions-body-modern">
                        @if(count($replyDocuments) > 0 && $directorDocument->status == 6 && $journal->status != 10)
                            <button
                                class="btn-modern btn-success openConfirmForm">
                                <i data-lucide="archive"></i> {{ __('action.close_execution_document') }}
                            </button>
                            <button type="button" class="btn-modern btn-warning openCancelReturnModal"
                                    data-id="4">
                                <i data-lucide="edit"></i> {{ __('action.back_edit') }}
                            </button>
                        @endif
                    </div>

                    @if(in_array($journal->status, [9,10,11]))
                        @include('qr-code-doc.qr-code-view')
                        <input id="doc_id" value="{{ $document->id }}" hidden>
                        <input id="doc_type" value="work_doc" hidden>
                    @endif
                </div>
            @else
                <div class="execution-card-modern actions-card">
                    <div class="card-header-modern">
                        <i data-lucide="settings" class="text-white"></i>
                        <h3>{{ __('action.action') }}</h3>
                    </div>
                    <div class="actions-body-modern">
                        @if(count($replyDocuments) > 0 && $directorDocument->status == 6 && $journal->status != 10)
                            <button class="btn-modern btn-success m-sm-1 openConfirmForm">
                                <i data-lucide="archive"></i> {{ __('action.close_execution_document') }}
                            </button>
                            <button type="button" class="btn-modern btn-warning m-1 openCancelReturnModal"
                                    data-id="4">
                                <i data-lucide="edit"></i> {{ __('action.back_edit') }}
                            </button>
                        @endif

                        <button type="button" onclick="printContent()" class="btn-modern btn-secondary">
                            <i data-lucide="printer"></i> {{ __('action.print') }}
                        </button>

                        <button type="button" onclick="downloadAsPDF()" class="btn-modern btn-secondary">
                            <i data-lucide="download"></i> {{ __('action.download') }}
                        </button>
                        <input id="downloadName"
                               value="{{ $journal->journal->lang($journal->journal->lang_id)??'-' }} - {{ $journal->fromUser->personal->shortName()??'' }}"
                               hidden/>

                        @if(in_array($journal->status, [9,10,11]))
                            <br><br>
                            @include('qr-code-doc.qr-code-view')
                            <input id="doc_id" value="{{ $document->id }}" hidden>
                            <input id="doc_type" value="work_doc" hidden>
                        @endif
                    </div>
                </div>
            @endif

            @if($journal->status === 11)
                <div class="card table-card confirmForm" style="display: none; overflow: hidden">
                    <div class="card-body mt-5">
                        <div id="loading" class="loading-gif" style="display: none"></div>
                        <form name="testform" id="loginSignForm">
                            <div class="form-group row">
                                @if($signType->doc_sign_type === 1)
                                    <div class="col-sm-12">
                                        <label><i data-lucide="key-round"></i> {{ __('action.select_ecp_key') }}
                                        </label><br>
                                        <label id="message"></label>
                                        <select name="key" class="form-control form-control-primary select2"
                                                style="width: 100% !important;"
                                                onchange="cbChanged(this)"></select>
                                    </div>
                                @endif
                                <div class="col-sm-8 mt-5">
                                    <label hidden><i data-lucide="key-round"></i> {{ __('action.to_sign_by_key') }}
                                    </label><br>
                                    @if($signType->doc_sign_type === 2)
                                        <button type="submit" class="btn btn-success modal-bg-class">
                                            <span class="confirm_type">{{ __('action.to_sign') }}</span> (LOGIN)
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-success modal-bg-class"
                                                onclick="sign()">
                                            <span class="confirm_type">{{ __('action.to_sign') }}</span> (ERI)
                                        </button>
                                    @endif
                                </div>
                                <div class="col-sm-4 mt-5">
                                    <img src="{{ url('loading.gif') }}" style="display: none" width="60px"
                                         class="loadingGif">
                                </div>
                            </div>
                            <div class="form-group">
                                @if(!empty($isFreeSignDoc) && $isFreeSignDoc)
                                            {{-- Free-sign: единый тип, маршрут вычисляется на сервере --}}
                                            <input name="ecp_doc_type" value="free_sign_doc" hidden/>
                                        @else
                                            <input name="ecp_doc_type" value="close_exec_doc" hidden/>
                                        @endif
                                <input name="ecp_doc_id" value="{{ $document->id }}" hidden/>
                                <input name="ecp_confirm_id" id="ecp_confirm_id" value="" hidden>
                                <input name="ecp_r_text" id="ecp_r_text" hidden>
                                <input name="r_type" id="r_type" hidden>
                            </div>
                            <div class="form-group">
                                <label id="keyId" hidden></label>
                                <textarea name="pkcs7" hidden></textarea>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endif
    @endif

    @include('templates.comment_form')

    @include('office.templates.doc-steps')
</div>

@include('e-imzo.e-imzo')

@include('qr-code-doc.qr-code-view-js')
@include('templates.ecp.login-sign')
@include('templates.download')

<link rel="stylesheet" href="{{ asset('css/templates/office/journal/view-right.css') }}">
<link rel="stylesheet" href="{{ asset('css/templates/select2.css') }}">

<script src="{{ asset('/ajax/jquery.min.js') }}"></script>

<script type="text/javascript">
    $(document).ready(function () {
        $('.modal').each(function() {
            $(this).appendTo('body');
        });

        $('#newResDocForm').hide();
        let resolution = '{{ $directorResolution }}'
        if (resolution) {
            $('#edoUsers').hide();
        }

        $('#div_editor3').attr('name', 'r_text')

        $('#changeResForm').hide();

        $('.editResolution').on('click', function () {
            $('#resDocForm').hide();
            $('#readyResolution').hide();
            $('.editResolution').hide();
            $('.loginSignForm').off('submit').removeClass('loginSignForm').addClass('changeForm')
            $('.changeForm').attr('action', '{{ route('document.change-resolution', $journal->id) }}');

            $('#newResDocForm').show();
            $('#edoUsers').show();
            $('.currentResolution').hide();
            $('#div_editor3').attr('name', 'ecp_r_text')
            $('#div_editor1').attr('name', 'r_text')
        })

        $('#closeEditRes').on('click', function () {
            $('#newResDocForm').hide();
            $('#edoUsers').hide();

            $('#resDocForm').show();
            $('#readyResolution').show();
            $('.editResolution').show();
            $('.changeForm').off('submit').removeClass('changeForm').addClass('loginSignForm')
            $('.loginSignForm').attr('action', '');
            $('.currentResolution').show();
            $('#div_editor3').attr('name', 'r_text')
            $('#div_editor1').attr('name', 'ecp_r_text')
        })

        $('.loginSignForm').on('submit', function (e) {

            e.preventDefault();

            $.ajax({
                url: "{{ route('login.sign.doc') }}",
                method: 'POST',
                data: $(this).serialize(),
                beforeSend: function () {
                },
            }).done(function (response) {
                if (response.success === 200) {
                    $('#resModalTitle').text(response.title);
                    $('#resModalMessage').text(response.message);
                    $('#responseModal').modal('toggle');
                    $('.modal-content-class').removeClass(['bg-yellow']).addClass('bg-success');
                    setTimeout(function () {
                        location.reload();
                    }, 3000);
                } else if (response.success === 201) {
                    $('#resModalTitle').text(response.title);
                    $('#resModalMessage').text(response.message);
                    $('#responseModal').modal('toggle');
                    $('.modal-content-class').removeClass(['bg-success']).addClass('bg-yellow');
                } else {
                    $('#resModalTitle').text(response.title);
                    $('#resModalMessage').text(response.message);
                    $('#responseModal').modal('toggle');
                    $('.modal-content-class').removeClass(['bg-success']).addClass('bg-yellow');
                    setTimeout(function () {
                        window.location.reload();
                    }, 2000);
                }

            }).error(function (err) {
                console.log(err)
            })

        });
    });
</script>

<script>
    /* v53: страховка от «An invalid form control is not focusable».
       Формы подписи (loginSignForm) отправляются НАТИВНЫМ submit'ом, а
       браузер валидирует ВСЕ required-поля формы, включая невидимые
       (скрытый блок «редактировать резолюцию» с датой perf_term).
       Перед отправкой снимаем required с полей, которые сейчас не
       видны (offsetParent === null) — видимые валидируются как обычно.
       capture-фаза: успеваем ДО нативной валидации. */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.classList || !form.classList.contains('loginSignForm')) return;
        form.querySelectorAll('[required]').forEach(function (el) {
            if (el.offsetParent === null) el.removeAttribute('required');
        });
    }, true);
</script>

<script>
    /* v54: переключатель «Заполнить резолюцию» <-> «Подписать».
       Форма создания (#fsResFillWrap) отрендерена, но скрыта для
       fs-документов с необязательной резолюцией. Кнопка раскрывает её
       и скроллит; повторный клик прячет обратно. После штатного POST
       создания резолюции страница перезагрузится и ветвление станет
       обычным (резолюция есть -> показ + подпись). */
    function fsToggleResFill() {
        var wrap = document.getElementById('fsResFillWrap');
        var btn  = document.getElementById('fsFillResBtn');
        if (!wrap || !btn) return;
        var opening = wrap.style.display === 'none';
        wrap.style.display = opening ? '' : 'none';
        btn.innerHTML = opening
            ? '<i data-lucide="x"></i> Скрыть форму резолюции'
            : '<i data-lucide="clipboard-list"></i> {{ __('action.create_resolution') }}';
        if (typeof lucide !== 'undefined') lucide.createIcons();
        if (opening) wrap.scrollIntoView({behavior: 'smooth', block: 'start'});
    }
</script>
