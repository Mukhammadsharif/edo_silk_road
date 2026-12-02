<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Department;
use App\Models\Admin\OrganizationUnits;
use App\Models\Admin\RequestForOrgs;
use App\Models\Admin\Role;
use App\Models\Admin\StatusList;
use App\Models\Admin\UserPersonalInfo;
use App\Models\Admin\UserPosition;
use App\Models\Admin\UserRole;
use App\Models\Admin\UserWorkHistory;
use App\Models\User;
use App\Services\UserLogService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    //
    public function __construct(protected UserLogService $userLogService)
    {
        /*$this->middleware('permission:role-list', ['only' => ['index']]);
        $this->middleware('permission:role-create', ['only' => ['create','store','addPermissionToRole','givePermissionToRole']]);
        $this->middleware('permission:role-edit', ['only' => ['update','edit']]);
        $this->middleware('permission:role-delete', ['only' => ['destroy']]);*/
    }

    public function index(Request $request)
    {
        //
        $s_text = $request->input('s_text');

        $s_status = $request->input('s_status');

        $s_role = $request->input('s_role');

        $s_org = $request->input('s_org');

        $isSuperUser = $this->isSuperUser();

        if ($isSuperUser) {
            $search = User::orderBy('id', 'DESC');
        } else {
            $search = User::inOrganization($this->organizationId())->orderBy('id', 'DESC');
        }

        if (!in_array($this->admin, $this->authActiveUserRoleNames())) {
            $search->where('username', '!=', 'muksid');
        }

        if ($s_org){
            $search->where('org_unit_id', $s_org);
        }

        if (trim(''.$s_text.'')) {
            /*$s_text1 = $s_text;
            if (preg_match('/^[\p{Latin}\s0-9]+$/u', $s_text)) {
                $s_text1 = $this->latinToCyrillic($s_text);
            }*/
            $search->whereHas('userPersonal', function ($query) use ($s_text) {
                $query->where(DB::raw("CONCAT_WS(' ', l_name, f_name, m_name)"), 'ILIKE', '%'.$s_text.'%');
            });
        }

        if ($s_status){
            $search->where('status', $s_status);
        } else {
            /* По умолчанию (фильтр «Holat barchasi» не выбран) показываем
             | ТОЛЬКО активных (1) и неактивных (2) — удалённых (3, O'chirilgan)
             | скрываем. Явный выбор статуса в фильтре имеет приоритет:
             | выбрав «O'chirilgan», админ по-прежнему увидит удалённых. */
            $search->whereIn('status', [1, 2]);
        }

        if ($s_role){
            $user_role_ids = UserRole::where('role_id', $s_role)->pluck('model_id')->unique()->toArray();

            $search->whereIn('id', $user_role_ids);
        }

        $models = $search->paginate(25);

        $models->appends([
            's_text' => $s_text,
            's_status' => $s_status,
            's_role' => $s_role,
            's_org' => $s_org,
        ]);

        $statusList = StatusList::where('type', 'user_status')->get();

        $userRoles = Role::where('status', 1)->get();

        $organizations = OrganizationUnits::orderBy('id', 'ASC')->get();

        $pendingRequests = RequestForOrgs::where('org_unit_id', $this->organizationId())
            ->where('status', 1)
            ->orderBy('id', 'DESC')
            ->get();

        $departments = Department::where('org_unit_id', $this->organizationId())->where('status', 1)->get();

        return view('admin.users.index', compact('models', 's_text', 's_status',
            's_role', 'statusList', 'userRoles', 'organizations', 's_org', 'isSuperUser', 'pendingRequests', 'departments'));
    }

//    public function acceptRequest(Request $request, $id)
//    {
//        $request->validate([
//            'dep_id' => 'required|exists:departments,id',
//            'post_id' => 'nullable|exists:user_positions,id'
//        ]);
//
//        $requestOrg = RequestForOrgs::findOrFail($id);
//
//        if ($requestOrg->org_unit_id !== $this->organizationId()) {
//            return redirect()->back()->with('error', __('field.unauthorized_action'));
//        }
//
//        if ($requestOrg->status !== 1) {
//            return redirect()->back()->with('error', 'field.subscription_request_already_reviewed');
//        }
//
//        $user = User::findOrFail($requestOrg->user_id);
//
//        $user->org_unit_id = $requestOrg->org_unit_id;
//        $user->save();
//
//        $nextYear = Carbon::now()->addYear()->format('Y-m-d');
//
//        $oldUserWorkHistory = UserWorkHistory::where('user_id', $user->id)->first();
//
//        if ($oldUserWorkHistory) $oldUserWorkHistory->update(['status' => 2]);
//
//        UserWorkHistory::create([
//            'user_id' => $user->id,
//            'org_id' => $this->organizationId(),
//            'dep_id' => $request->dep_id,
//            'post_id' => $request->post_id ?? 3,
//            'from_date' => Carbon::now()->format('Y-m-d'),
//            'to_date' => $nextYear,
//            'status' => 1
//        ]);
//
//        $requestOrg->status = 2;
//        $requestOrg->save();
//
//
//        return redirect()->route('users.index')->with('success', __('field.user_accepted_and_assigned'));
//    }

    public function acceptRequest(Request $request, $id)
    {
        $request->validate([
            'dep_id' => 'required|exists:departments,id',
            'post_id' => 'nullable|exists:user_positions,id'
        ]);

        $requestOrg = RequestForOrgs::findOrFail($id);

        if ($requestOrg->org_unit_id !== $this->organizationId()) {
            return redirect()->back()->with('error', __('field.unauthorized_action'));
        }

        if ($requestOrg->status !== 1) {
            return redirect()->back()->with('error', 'field.subscription_request_already_reviewed');
        }

        $organization = OrganizationUnits::find($this->organizationId());

        if (!$organization->currentSubscription) {
            return redirect()->back()->with('error', __('field.no_active_subscription'));
        }

        if (!$organization->canAddUser()) {
            return redirect()->back()->with('error', __('field.user_limit_reached'));
        }

        $user  = User::findOrFail($requestOrg->user_id);
        $orgId = $this->organizationId();

        /* Организация-заглушка. При первом входе через ЭЦП
           SignDocImzoController::createUserWorkHistory кладёт туда
           каждого нового пользователя: org_id = 1, dep_id = 2, post_id = 3. */
        $demoOrgId = 1;

        $attributes = [
            'org_id'    => $orgId,
            'dep_id'    => $request->dep_id,
            'post_id'   => $request->post_id ?? 3,
            'from_date' => Carbon::now()->format('Y-m-d'),
            'to_date'   => Carbon::now()->addYear()->format('Y-m-d'),
            'status'    => 1,
        ];

        DB::transaction(function () use ($user, $orgId, $demoOrgId, $attributes, $requestOrg) {

            // Меняем активную организацию пользователя на ту, в которую его принимают.
            // Старые членства в ДРУГИХ настоящих организациях не трогаем —
            // пользователь переключается между ними через дропдаун в сайдбаре.
            $user->org_unit_id = $orgId;
            $user->save();

            /* ═══════════ КАКУЮ ЗАПИСЬ ИСПОЛЬЗОВАТЬ ═══════════
             | Раньше здесь всегда создавалась НОВАЯ запись, а заглушка
             | DEMO лишь закрывалась (status = 2). У каждого принятого
             | оставалось две строки, и первая показывала отдел и должность
             | DEMO, которых в организации нет, — отсюда «-» в карточке.
             |
             | Теперь по порядку:
             |  1. в этой организации запись уже была (работал, отключили,
             |     снова подал заявку) — реактивируем её;
             |  2. иначе есть заглушка DEMO — ПЕРЕНОСИМ её в организацию:
             |     она для этого и создавалась, второй строки не будет;
             |  3. иначе пользователь уже состоит в другой настоящей
             |     организации — создаём новую запись, как и раньше.
             */
            $existing = UserWorkHistory::where('user_id', $user->id)
                ->where('org_id', $orgId)
                ->orderByDesc('id')
                ->first();

            $demo = $orgId === $demoOrgId
                ? null
                : UserWorkHistory::where('user_id', $user->id)
                    ->where('org_id', $demoOrgId)
                    ->orderByDesc('id')
                    ->first();

            if ($existing) {
                $existing->update($attributes);

                // Заглушка больше не нужна, но запись могла оказаться
                // в шагах документов, поэтому закрываем, а не удаляем.
                if ($demo && (int) $demo->status === 1) {
                    $demo->update(['status' => 2]);
                }
            } elseif ($demo) {
                // id записи сохраняется: если пользователь успел что-то
                // сделать в DEMO, шаги документов не осиротеют.
                $demo->update($attributes);
            } else {
                UserWorkHistory::create($attributes + ['user_id' => $user->id]);
            }

            $requestOrg->status = 2;
            $requestOrg->save();
        });

        return redirect()->route('users.index')->with('success', __('field.user_accepted_and_assigned'));
    }

    public function rejectRequest($id)
    {
        $requestOrg = RequestForOrgs::findOrFail($id);

        if ($requestOrg->org_unit_id !== $this->organizationId()) {
            return redirect()->back()->with('error',  __('field.unauthorized_action'));
        }

        $requestOrg->status = 3; // Rejected
        $requestOrg->save();

        return redirect()->route('users.index')->with('success', __('field.request_rejected_successfully'));
    }

    /**
     * GET /admin/users/create — форма ручного создания пользователя.
     *
     * Супер-админ выбирает организацию сам (и видит все); остальным
     * организация подставляется своя и не редактируется. Отделы грузятся
     * AJAX'ом по выбранной организации, должности — по отделу.
     */
    public function create()
    {
        $isSuperUser = $this->isSuperUser();

        if ($isSuperUser) {
            $organizations = OrganizationUnits::whereIn('status', [1, 2])
                ->orderBy('name_uz')
                ->get();
            $currentOrgId = null;
            $departments  = collect();
        } else {
            $currentOrgId  = $this->organizationId();
            $organizations = OrganizationUnits::where('id', $currentOrgId)->get();
            $departments   = Department::where('org_unit_id', $currentOrgId)
                ->where('status', 1)
                ->get();
        }

        $roles = Role::where('status', 1)->get();

        return view('admin.users.create',
            compact('organizations', 'departments', 'roles', 'isSuperUser', 'currentOrgId'));
    }

    /**
     * POST /admin/users — создание пользователя вручную.
     *
     * Отличия от прежней версии: организация выбирается явно, логин и пароль
     * задаются руками (раньше был случайный логин и пароль 123456 у всех),
     * можно сразу выдать роли, и проверяется лимит пользователей по подписке
     * организации — тот же, что действует при приёме заявок.
     */
    public function store(Request $request)
    {
        $isSuperUser = $this->isSuperUser();

        $request->validate([
            'org_id'    => 'required|integer',
            'dep_id'    => 'required|integer',
            'post_id'   => 'required|integer',
            'l_name'    => 'required|max:50',
            'f_name'    => 'required|max:50',
            'm_name'    => 'nullable|max:50',
            'email'     => 'required|email|unique:users,email',
            'username'  => 'required|string|max:50|unique:users,username',
            'password'  => 'required|string|min:6|confirmed',
            'address'   => 'nullable|max:500',
            'phone'     => 'nullable|max:50',
            'role_ids'  => 'nullable|array',
            'role_ids.*'=> 'integer',
        ]);

        // Не супер-админ создаёт только в своей организации, что бы ни пришло в форме.
        $orgId = $isSuperUser ? (int) $request->org_id : $this->organizationId();

        $organization = OrganizationUnits::find($orgId);
        if (!$organization) {
            return back()->withInput()->with('error', __('field.not_found'));
        }

        // Отдел должен принадлежать выбранной организации — иначе сотрудник
        // окажется в чужой структуре (частый источник расхождений org/dep).
        $department = Department::where('id', $request->dep_id)
            ->where('org_unit_id', $orgId)
            ->first();

        if (!$department) {
            return back()->withInput()
                ->with('error', "Tanlangan bo'lim ushbu tashkilotga tegishli emas.");
        }

        // Лимит по подписке: тот же расчёт, что и при приёме заявок в организацию.
        if (!$organization->canAddUser()) {
            return back()->withInput()
                ->with('error', __('field.user_limit_reached')
                    ?? "Foydalanuvchi limiti to'lgan yoki faol obuna mavjud emas.");
        }

        $createUser = new User();
        $createUser->username  = $request->username;
        $createUser->email     = $request->email;
        $createUser->user_hash = $this->uniqueId();
        $createUser->password  = Hash::make($request->password);
        $createUser->status    = 1;
        $createUser->save();

        $createPersonal = new UserPersonalInfo();
        $createPersonal->user_id = $createUser->id;
        $createPersonal->l_name  = $request->l_name;
        $createPersonal->f_name  = $request->f_name;
        $createPersonal->m_name  = $request->m_name;
        $createPersonal->address = $request->address;
        $createPersonal->phone   = $request->phone;
        $createPersonal->save();

        $nextYear = Carbon::now()->addYear()->format('Y-m-d');

        $createWork = new UserWorkHistory();
        $createWork->user_id   = $createUser->id;
        $createWork->org_id    = $orgId;
        $createWork->dep_id    = $department->id;
        $createWork->post_id   = $request->post_id;
        $createWork->from_date = Carbon::now();
        $createWork->to_date   = $nextYear;
        $createWork->status    = 1;
        $createWork->save();

        if ($request->role_ids) {
            $roles = Role::whereIn('id', $request->role_ids)->get();
            foreach ($roles as $role) {
                $createUser->assignRole([$role->id]);
            }
        }

        $this->userLogService->createUserLog($createUser->id, [
            'comment' => 'Created user manually',
            'org_id'  => $orgId,
            'roles'   => $request->role_ids,
        ]);

        return Redirect::route('users.index')->with('success', __('field.user_created_successfully'));
    }

    public function show($hash)
    {
        //
        $user = User::where('user_hash', $hash)->firstOrFail();

        $userWorking = UserWorkHistory::where('user_id', $user->id)->get();

        $userRoles = UserRole::where('model_id', $user->id)->get();

        $userWorkingHistories = UserWorkHistory::where('user_id', $user->id)->get();

        $statusList = StatusList::where('type', 'user_status')->get();

        return view('admin.users.show',
            compact('user', 'userWorking', 'userRoles', 'userWorkingHistories', 'statusList'));
    }

    public function edit($hash)
    {
        $user = User::where('user_hash', $hash)->firstOrFail();

        $personal = UserPersonalInfo::where('user_id', $user->id)->first();

        $departments = Department::where('status', 1)->where('parent_id', 0)->get();

        $roleIf = Role::where('status', 1);

        if (!in_array($this->admin, $this->authActiveUserRoleNames())) {
            $roleIf->where('name', '!=', 'Super_Admin');
        }

        $roles = $roleIf->orderBy('name')->get();

        $userRoles = UserRole::where('model_id', $user->id)->pluck('role_id')->toArray();

        return view('admin.users.edit',
            compact('user', 'personal', 'departments', 'roles', 'userRoles'));
    }

    public function editPersonalInfo(Request $request, $id, $hash)
    {
        //
        $request->validate([
            'l_name' => 'required|max:50',
            'f_name' => 'required|max:50',
            'm_name' => 'max:50',
            'doc_pin' => 'max:14',
            'doc_number' => 'max:9',
            'phone' => 'max:9',
        ]);

        $user = User::where('id', $id)->where('user_hash', $hash)->first();
        if ($user) {
            $userPersonalInfo = UserPersonalInfo::where('user_id', $id)->first();
            if ($userPersonalInfo) {
                $userPersonalInfo->update([
                    'l_name' => $request->l_name,
                    'f_name' => $request->f_name,
                    'm_name' => $request->m_name,
                    'doc_pin' => $request->doc_pin,
                    'doc_number' => $request->doc_number,
                    'doc_type' => $request->doc_type,
                    'birthday' => $request->birthday,
                    'gender' => $request->gender,
                    'phone' => $request->phone,
                    'address' => $request->address
                ]);
            }

            $this->userLogService->editUserLog($id, ['comment' => 'Updated personal info']);
        }

        return back()->with('success', 'User personal info successfully updated');
    }

    public function editUserRoles(Request $request, $id, $hash)
    {
        //
        $user = User::where('id', $id)->where('user_hash', $hash)->first();
        if ($user) {

            // ════════════════════════════════════════════════════════════════
            // ЗАЩИТА ОТ ADMIN LOCKOUT:
            // В каждой организации должен оставаться хотя бы один активный
            // IT_Admin. Если эта операция оставит организацию без IT_Admin —
            // блокируем сохранение и просим сначала назначить роль другому
            // сотруднику.
            // ════════════════════════════════════════════════════════════════
            $itAdminRole = Role::where('name', 'IT_Admin')->first();
            $newRoleIds  = array_map('intval', $request->role_ids ?? []);

            if ($itAdminRole) {
                $wasItAdmin    = UserRole::where('model_id', $id)
                    ->where('role_id', $itAdminRole->id)
                    ->exists();
                $willBeItAdmin = in_array($itAdminRole->id, $newRoleIds, true);

                // Снимают IT_Admin (был, теперь не будет)
                if ($wasItAdmin && !$willBeItAdmin) {
                    $userOrgId = $user->org_unit_id;

                    // Считаем других активных юзеров с IT_Admin в этой же org
                    $orgUserIds = User::inOrganization($userOrgId)
                        ->where('status', 1)
                        ->where('id', '!=', $user->id)
                        ->pluck('id')
                        ->toArray();

                    $otherItAdminsExist = !empty($orgUserIds) && UserRole::where('role_id', $itAdminRole->id)
                            ->whereIn('model_id', $orgUserIds)
                            ->exists();

                    if (!$otherItAdminsExist) {
                        return back()->with(
                            'error',
                            __('field.cannot_remove_last_it_admin')
                            ?? 'Нельзя снять роль IT_Admin: в организации должен остаться хотя бы один сотрудник с этой ролью. Сначала назначьте её другому пользователю.'
                        );
                    }
                }
            }

            UserRole::where('model_id', $id)->delete();

            if ($request->role_ids) {

                $roles = Role::whereIn('id', $request->role_ids)->get();

                if (count($roles) > 0) {

                    foreach ($roles as $role) {
                        $user->assignRole([$role->id]);
                    }
                }
            }

            $this->userLogService->editUserLog($id, ['comment' => 'Updated user roles', 'roles' => $request->role_ids]);

            Cache::forget("user_{$user->id}_menus");
        }

        return back()->with('success', 'User role assign successfully');
    }

    public function editUserDepartmentPosition(Request $request, $id, $hash)
    {
        //
        $request->validate([
            'dep_id' => 'required',
            'post_id' => 'required',
            'user_position_from_date' => 'required'
        ]);

        $user = User::where('id', $id)->where('user_hash', $hash)->first();
        if ($user) {

            // Организация, в рамках которой меняется должность.
            // Берём из отдела (надёжный источник, не зависит от организации админа),
            // иначе — из текущей активной записи, иначе — из самого пользователя.
            $orgId = $this->orgIdForDepartment($request->dep_id)
                ?? UserWorkHistory::where('user_id', $id)->where('status', 1)
                ->orderBy('id', 'DESC')->value('org_id')
                ?? $user->org_unit_id;

            // Закрываем активные записи ТОЛЬКО в этой организации,
            // чтобы не сбросить должности пользователя в других организациях.
            UserWorkHistory::where('user_id', $id)
                ->where('status', 1)
                ->where('org_id', $orgId)
                ->update(['status' => 2]);

            UserWorkHistory::where('user_id', $id)
                ->where('org_id', $orgId)
                ->orderBy('id', 'DESC')->take(1)
                ->update(['to_date' => date('Y-m-d', strtotime(now()))]);

            $nextYear = Carbon::now()->addYear()->format('Y-m-d');

            $createWork = new UserWorkHistory();
            $createWork->user_id = $id;
            $createWork->org_id = $orgId;   // без org_id запись не находится по текущей организации
            $createWork->dep_id = $request->dep_id;
            $createWork->post_id = $request->post_id;
            $createWork->from_date = $request->user_position_from_date;
            $createWork->to_date = $nextYear;
            $createWork->status = 1;
            $createWork->save();

            $this->userLogService->editUserLog($id, [
                'comment' => 'Updated user position',
                'dep_id' => $request->dep_id,
                'post_id' => $request->post_id
            ]);
        }

        return back()->with('success', 'User role assign successfully');
    }

    public function editUserLoginPassword(Request $request, $id, $hash)
    {
        //
        $this->validate($request, [
            'username' => 'min:3|unique:users,username,'.$id,
            'email' => ['required', 'email', Rule::unique('users')->ignore($id)]
        ],[
            'email.unique' => __('validate.unique_email'),
        ]);

        $user = User::where('id', $id)->where('user_hash', $hash)->first();

        if ($user) {
            if (trim(''.$request->password.'')) {
                $this->validate($request, [
                    'password' => 'required|confirmed|min:6',
                ]);
                $user->update([
                    'password' => Hash::make($request->password)
                ]);
            }
            $user->update([
                'username' => $request->username,
                'email' => $request->email
            ]);

            $this->userLogService->editUserLog($id, ['comment' => 'Updated user login password', 'username' => $request->username]);
        }

        return back()->with('success', 'User password successfully updated');
    }

    public function editUserStatus(Request $request, $id, $hash)
    {
        //
        $user = User::where('id', $id)->where('user_hash', $hash)->first();

        if ($user) {
            $user->update([
                'status' => $request->user_status
            ]);

            $this->userLogService->editUserLog($id, ['comment' => 'Updated user status', 'status' => $request->user_status]);
        }

        $personal = UserPersonalInfo::where('user_id', $id)->first();

        if ($personal) {
            $personal->update([
                'sort' => $request->user_sort
            ]);
        }

        return back()->with('success', 'User status successfully updated');
    }

    public function editEcpStatus(Request $request, $id, $hash): RedirectResponse
    {
        //

        $user = User::where('id', $id)->where('user_hash', $hash)->first();

        $personal = UserPersonalInfo::where('user_id', $user->id)->first();

        $status = $request->status ? 1 : 2;

        if ($personal) {
            $personal->update([
                'doc_sign_type' => $status
            ]);
        }

        return back()->with('success', 'User status successfully updated');
    }

    public function getDepPos($id)
    {
        //
        $current_dep = Department::find($id);

        $lang = session()->get('locale');

        $dep_name = 'name_uz as name';
        if ($lang == 'ru') {
            $dep_name = 'name_ru as name';
        } elseif ($lang == 'en') {
            $dep_name = 'name_en as name';
        }

        $departments = Department::select('id', $dep_name)->where('parent_id', $id)->where('status', 1)->orderBy('order_number')->get();

        $last_level = Department::orderBy('level_number', 'DESC')->first();

        $positions = UserPosition::select('id', $dep_name)->where('org_id', $this->organizationId())->where('status', 1)->orderBy('order_number')->get();

        return response()->json([
            'current_dep' => $current_dep,
            'departments' => $departments,
            'last_level' => $last_level->level_number??0,
            'positions' => $positions,
        ]);
    }

    public function checkEmail($str)
    {
        //
        $message = false;
        $user = User::where('email', $str)->first();

        if ($user) {
            $message = true;
        }

        return response()->json([
            'message' => $message,
        ]);
    }

    public function getPositions($depId)
    {
        $lang = session()->get('locale', 'uz');

        $department = Department::find($depId);

        $nameColumn = $lang === 'ru' ? 'name_ru' : ($lang === 'en' ? 'name_en' : 'name_uz');

        if ($department && $department->org_unit_id) {
            $positions = UserPosition::select('id', DB::raw("COALESCE($nameColumn, name_uz) as name"))
                ->where('status', 1)
                ->where('org_id', $department->org_unit_id)
                ->orderBy('order_number')
                ->get();
        } else {
            $positions = UserPosition::select('id', DB::raw("COALESCE($nameColumn, name_uz) as name"))
                ->where('status', 1)
                ->orderBy('order_number')
                ->get();
        }

        return response()->json([
            'positions' => $positions
        ]);
    }

}
