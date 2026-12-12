<?php

namespace App\Http\Controllers;

use App\Models\Admin\RoleMenu;
use App\Models\Admin\UserPersonalInfo;
use App\Models\Document\DocumentJournals;
use App\Models\Journal\JournalTypes;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    //
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        //
        $authRoleName = $this->authActiveUserRoleNames();

        /* ═══ Карточки главной — по разделам меню пользователя ═══
         | Раньше было четыре жёстких карточки (подтверждение, подпись,
         | согласование, «мои документы»). У сотрудника, которому
         | приходят документы на исполнение или контроль, все они
         | показывали 0, а реальные числа были только в бейджах меню.
         |
         | Теперь карточка есть у каждого документного раздела, который
         | есть в меню пользователя. Название, ссылка и число берутся из
         | того же пункта меню и той же RoleMenu::menuCount, что и бейдж,
         | поэтому карточка всегда совпадает с меню.
         */
        $cardCodes = [
            'DOC_CONF'    => ['icon' => 'file-check',   'class' => 'gradient-red'],
            'DOC_SIGN'    => ['icon' => 'pen-tool',     'class' => 'gradient-orange'],
            'DOC_APPROVE' => ['icon' => 'users',        'class' => 'gradient-blue'],
            'DOC_EXEC'    => ['icon' => 'list-checks',  'class' => 'gradient-green'],
            'DOC_CONTROL' => ['icon' => 'shield-check', 'class' => 'gradient-teal'],
        ];
        // Черновики и возвращённые на доработку — одна карточка на три раздела
        $myDocCodes = ['OF_W_DOC', 'OF_IN_DOC', 'OF_OUT_DOC'];

        $menuCodes = [];
        $cardsByCode = [];
        $myDocsCount = 0;
        $myDocsUrl = null;

        $menuItems = [];   // [пункт меню, родительский раздел]
        foreach (Auth::user()->sidebarMenus() ?? [] as $menu) {
            $menuItems[] = [$menu, null];
            foreach ($menu->child ?? [] as $child) {
                $menuItems[] = [$child, $menu];
            }
        }

        foreach ($menuItems as [$item, $parent]) {
            $code = $item->menuList->code ?? null;
            if (!$code || in_array($code, $menuCodes)) {
                continue;
            }
            $menuCodes[] = $code;

            if (isset($cardCodes[$code])) {
                $title = \App\Models\Admin\MenuList::lang($item->menuList->id);
                // Пункт контроля называется «Рабочие документы» — на карточке
                // это непонятно, берём название раздела («Контроль исполнения»).
                if ($code === 'DOC_CONTROL' && $parent?->menuList) {
                    $title = rtrim(\App\Models\Admin\MenuList::lang($parent->menuList->id), " #");
                }
                $cardsByCode[$code] = $cardCodes[$code] + [
                    'title' => $title,
                    'url'   => $item->menuList->url_path,
                    'count' => $item->menuCount($item->id),
                ];
            } elseif (in_array($code, $myDocCodes)) {
                $myDocsCount += $item->menuCount($item->id);
                if ($code === 'OF_W_DOC' || !$myDocsUrl) {
                    $myDocsUrl = $item->menuList->url_path;
                }
            }
        }

        // Порядок карточек фиксированный, независимо от порядка меню
        $cards = [];
        foreach (array_keys($cardCodes) as $code) {
            if (isset($cardsByCode[$code])) {
                $cards[] = $cardsByCode[$code];
            }
        }
        if ($myDocsUrl) {
            $cards[] = [
                'icon'  => 'folder',
                'class' => 'gradient-indigo',
                'title' => __('menu.my_docs'),
                'hint'  => ['uz' => 'Qoralama va qaytarilganlar', 'kr' => 'Қоралама ва қайтарилганлар', 'ru' => 'Черновики и возвраты', 'en' => 'Drafts and returned'][app()->getLocale()] ?? null,
                'url'   => $myDocsUrl,
                'count' => $myDocsCount,
            ];
        }

        $overdue = $this->overdueCard($menuCodes);

        if ($this->isSuperUser()) {
            $users = User::all();
            $totalEmpCount = $users->count();
            $activeEmpCount = $users->where('status', 1)->count();
            $deletedEmpCount = $users->where('status', 3)->count();
        } else {
            $users = User::inOrganization($this->organizationId());
            $totalEmpCount = $users->count();
            $activeEmpCount = $users->where('status', 1)->count();
            $deletedEmpCount = $users->where('status', 3)->count();
        }

        $employees = [
            'totalEmpCount' => $totalEmpCount,
            'activeEmpCount' => $activeEmpCount,
            'deletedEmpCount' => $deletedEmpCount
        ];

        $isOwner = $this->isOwner();

        $app_temps = JournalTypes::where('doc_code', 'ILIKE', 'APP_%')->where('parent_id', '<>', 0)->where('level_number', 2)->where('status', 1)->get();
        $pendingSubscription = Auth::user()->organization?->pendingSubscription;

        // ── Дашборд руководителя: только для роли Director (или владельца организации) ──
        $isDirector = in_array('Director', $authRoleName) || $isOwner;
        $directorStats = null;
        if ($isDirector) {
            $directorStats = $this->buildDirectorStats($this->organizationId());
        }

        return view('home', compact('authRoleName', 'cards', 'employees', 'app_temps', 'isOwner', 'pendingSubscription', 'isDirector', 'directorStats', 'overdue'));
    }

    /**
     * Карточка «Просроченные» на главной — для всех пользователей.
     *
     * Считает просроченные документы по ВСЕМ разделам меню пользователя
     * вместе (раньше — только по одному, первому по приоритету, и у
     * сотрудника с резолюцией и контролем выходил 0):
     *   ALL_DOCS    -> все документы организации (контроль документов);
     *   DOC_CONF    -> документы на резолюции у пользователя;
     *   DOC_CONTROL -> документы на контроле исполнения;
     *   DOC_EXEC    -> документы, где пользователь исполнитель;
     *   OF_W_DOC    -> созданные пользователем рабочие документы.
     * Документ, попавший в несколько разделов, считается один раз.
     * Ссылка — в контроль документов, если он есть, иначе в раздел
     * с наибольшим числом просроченных, с фильтром «Просрочено». Правила просрочки — скоуп DocumentJournals::overdue().
     */
    private function overdueCard(array $menuCodes): ?array
    {
        $today = Carbon::now()->format('Y-m-d');
        $orgId = $this->organizationId();
        $workIds = $this->authActiveUserIds();

        $scopes = [];   // маршрут списка => условие раздела

        if (in_array('ALL_DOCS', $menuCodes)) {
            $isSuper = $this->isSuperUser();
            $scopes['doc-controller.work-docs'] = function ($q) use ($isSuper, $orgId) {
                if (!$isSuper) {
                    $q->where('org_unit_id', $orgId);
                }
                $q->whereNotIn('status', [1, 4, 13]);
            };
        }
        if (in_array('DOC_CONF', $menuCodes)) {
            $scopes['documents.for-confirm.index'] = function ($q) use ($orgId, $workIds) {
                $q->where('org_unit_id', $orgId)
                    ->whereHas('executionSteps', function ($s) use ($workIds) {
                        $s->whereIn('to_user', $workIds)->whereHas('role', fn ($r) => $r->where('doc_code', 'RESOL'));
                    })->whereNotIn('status', [1, 4, 5, 6, 7, 13]);
            };
        }
        if (in_array('DOC_CONTROL', $menuCodes)) {
            $controls = \App\Models\Journal\JournalTypeControls::where('status', 1)->pluck('journal_type_id')->toArray();
            $scopes['documents.for-control.index'] = function ($q) use ($orgId, $controls) {
                $fsControlOn  = \App\Models\FreeSignJournalControl::query()->select('j_id')->where('enabled', true);
                $fsControlOff = \App\Models\FreeSignJournalControl::query()->select('j_id')->where('enabled', false);
                $q->where('org_unit_id', $orgId)
                    ->whereNotIn('status', [1, 13])
                    ->where(function ($c) use ($controls, $fsControlOn, $fsControlOff) {
                        $c->whereIn('id', $fsControlOn)
                            ->orWhere(function ($c2) use ($controls, $fsControlOff) {
                                $c2->whereIn('j_type', $controls)->whereNotIn('id', $fsControlOff);
                            });
                    });
            };
        }
        if (in_array('DOC_EXEC', $menuCodes)) {
            $scopes['documents.for-execution.index'] = function ($q) use ($orgId, $workIds) {
                $q->where('org_unit_id', $orgId)
                    ->whereHas('executionSteps', function ($s) use ($workIds) {
                        $s->whereIn('to_user', $workIds)->where('status', '>', 1)
                            ->whereHas('role', fn ($r) => $r->where('doc_code', 'EXEC'));
                    })->where('status', '>', 7)->where('status', '!=', 13);
            };
        }
        if (in_array('OF_W_DOC', $menuCodes)) {
            $scopes['office.work-docs'] = function ($q) use ($workIds) {
                $q->whereHas('journal', fn ($j) => $j->whereNotIn('doc_code', ['BASE_INCOMING', 'BASE_OUTGOING']))
                    ->whereIn('created_user', $workIds)->where('status', '!=', 13);
            };
        }

        if (!$scopes) {
            return null;
        }

        $count = DocumentJournals::where(function ($q) use ($scopes) {
            foreach ($scopes as $scope) {
                $q->orWhere(fn ($sub) => $scope($sub));
            }
        })->overdue($today)->count();

        /* Куда вести по клику. Контроль документов охватывает всю
           организацию — он и есть полный список. Иначе — раздел, где
           просроченных больше всего (по клику не должен открыться
           пустой список, когда число на карточке не ноль). */
        if (isset($scopes['doc-controller.work-docs'])) {
            $route = 'doc-controller.work-docs';
        } else {
            $route = array_key_first($scopes);
            $best = -1;
            foreach ($scopes as $key => $scope) {
                $n = DocumentJournals::where(fn ($q) => $scope($q))->overdue($today)->count();
                if ($n > $best) {
                    $best = $n;
                    $route = $key;
                }
            }
        }

        return [
            'count' => $count,
            'url'   => route($route, ['status' => 12]),
        ];
    }

    public function lang($locale)
    {
        App::setLocale($locale);

        session()->put('locale', $locale);

        $updateUserLocale = UserPersonalInfo::where('user_id', Auth::user()->id)->first();

        if ($updateUserLocale) {
            $updateUserLocale->update(['lang_code' => $locale]);
        }

        return redirect()->back();
    }

    public function chartDocuments()
    {
        $process = DocumentJournals::where('status', 9)->count();

        $now = Carbon::now()->format('Y-m-d');

        $ensured = DocumentJournals::where('status', 11)->count();

        $process_end = DocumentJournals::where('status', 10)->count();

        // Просрочка — по тем же правилам, что фильтр «Просрочено» (скоуп overdue).
        $expired = DocumentJournals::whereNotIn('status', [1, 4, 13])->overdue($now)->count();

        $all = DocumentJournals::whereNotIn('status', [1, 4])->count();

        $all_documents = $all;

        return response()->json([
            'process' => $process,
            'ensured' => $ensured,
            'process_end' => $process_end,
            'expired' => $expired,
            'all_documents' => $all_documents
        ]);
    }

    /**
     * Сводная аналитика по документообороту организации для дашборда руководителя.
     * Все счётчики считаются по всей организации (org_unit_id), а не по одному пользователю,
     * чтобы Ген. директор видел полную картину, а не только свои документы.
     */
    private function buildDirectorStats($orgId)
    {
        $today = Carbon::now()->format('Y-m-d');

        // ── 1. Документы по стадиям процесса (в разрезе роли исполнения) ──
        // На исполнении (EXEC)
        $stageExec = DocumentJournals::where('org_unit_id', $orgId)
            ->whereHas('executionSteps', function ($q) {
                $q->whereIn('status', [2, 4])->whereHas('role', function ($r) {
                    $r->where('doc_code', 'EXEC');
                });
            })->where('status', '>', 1)->count();

        // На согласовании (AGREE)
        $stageAgree = DocumentJournals::where('org_unit_id', $orgId)
            ->whereHas('executionSteps', function ($q) {
                $q->where('status', 2)->whereHas('role', function ($r) {
                    $r->where('doc_code', 'AGREE');
                });
            })->where('status', '>', 1)->count();

        // На подписи (SIGN)
        $stageSign = DocumentJournals::where('org_unit_id', $orgId)
            ->whereHas('executionSteps', function ($q) {
                $q->where('status', 2)->whereHas('role', function ($r) {
                    $r->where('doc_code', 'SIGN');
                });
            })->where('status', '>', 1)->count();

        // На резолюции (RESOL)
        $stageResol = DocumentJournals::where('org_unit_id', $orgId)
            ->whereHas('executionSteps', function ($q) {
                $q->whereHas('role', function ($r) {
                    $r->where('doc_code', 'RESOL');
                });
            })->whereIn('status', [8, 11])->count();

        // ── 2. Документы по статусам (жизненный цикл) ──
        $statusDraft   = DocumentJournals::where('org_unit_id', $orgId)->where('status', 1)->count();
        $statusProcess = DocumentJournals::where('org_unit_id', $orgId)->where('status', 9)->count();
        $statusDone    = DocumentJournals::where('org_unit_id', $orgId)->where('status', 10)->count();
        $statusEnsured = DocumentJournals::where('org_unit_id', $orgId)->where('status', 11)->count();

        // Просроченные: истёк срок документа ИЛИ срок исполнения резолюции.
        // Раньше учитывался только срок документа, и документы «В процессе»
        // с просроченной резолюцией на дашборд не попадали.
        $statusExpired = DocumentJournals::where('org_unit_id', $orgId)
            ->whereNotIn('status', [1, 4, 13])
            ->overdue($today)
            ->count();

        $totalDocs = DocumentJournals::where('org_unit_id', $orgId)->whereNotIn('status', [1, 4])->count();

        // ── 3. Разбивка по типам документов (топ-8) ──
        $typeRows = DocumentJournals::where('org_unit_id', $orgId)
            ->whereNotIn('status', [1, 4])
            ->select('j_type', DB::raw('count(*) as cnt'))
            ->groupBy('j_type')
            ->orderByDesc('cnt')
            ->limit(8)
            ->get();

        $types = [];
        foreach ($typeRows as $row) {
            $jt = JournalTypes::find($row->j_type);
            $name = null;
            if ($jt) {
                $langName = $jt->lang($jt->lang_id);
                $name = ($langName && $langName !== 'Lang') ? $langName : ($jt->title ?: ('#' . $row->j_type));
            }
            $types[] = [
                'name'  => $name ?: ('#' . $row->j_type),
                'count' => (int) $row->cnt,
            ];
        }

        // ── 4. Динамика регистрации документов за последние 6 месяцев ──
        $monthsUz = ['', 'Yan', 'Fev', 'Mar', 'Apr', 'May', 'Iyn', 'Iyl', 'Avg', 'Sen', 'Okt', 'Noy', 'Dek'];
        $monthsRu = ['', 'Янв', 'Фев', 'Мар', 'Апр', 'Май', 'Июн', 'Июл', 'Авг', 'Сен', 'Окт', 'Ноя', 'Дек'];
        $monthsEn = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $locale = app()->getLocale();
        $mMap = $locale === 'ru' ? $monthsRu : ($locale === 'en' ? $monthsEn : $monthsUz);

        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = Carbon::now()->subMonths($i);
            $cnt = DocumentJournals::where('org_unit_id', $orgId)
                ->whereNotIn('status', [1, 4])
                ->whereYear('j_date', $m->year)
                ->whereMonth('j_date', $m->month)
                ->count();
            $monthly[] = [
                'label' => $mMap[(int) $m->format('n')] . ' ' . $m->format('y'),
                'count' => $cnt,
            ];
        }

        return [
            'stages' => [
                'exec'  => $stageExec,
                'agree' => $stageAgree,
                'sign'  => $stageSign,
                'resol' => $stageResol,
            ],
            'statuses' => [
                'draft'   => $statusDraft,
                'process' => $statusProcess,
                'done'    => $statusDone,
                'ensured' => $statusEnsured,
                'expired' => $statusExpired,
            ],
            'types'   => $types,
            'monthly' => $monthly,
            'totals'  => [
                'documents' => $totalDocs,
                'expired'   => $statusExpired,
                'active'    => $statusProcess + $stageExec,
            ],
        ];
    }

    public function getMenuCount(Request $request)
    {
        $id = $request->id;

        $menu = RoleMenu::find($id);
        $count = 0;

        if ($menu) {
            if ($menu->child && $menu->child->count() > 0) {
                foreach ($menu->child as $child) {
                    $count += $child->menuCount($child->id);
                }
            } else {
                // Лист-меню (без дочерних) — считаем его собственный счётчик,
                // напр. DIDOX. Иначе JS обнуляет бейдж после загрузки.
                $count = $menu->menuCount($menu->id);
            }
        }

        return response()->json(['count' => $count, 'success' => $count ? 200 : 201]);
    }

    private function recursiveMenuCount($element, $method)
    {
        $count = 0;

        foreach ($element->child as $child) {
            $count += $child->$method($child->id);

            if ($child->child) {
                $count += $this->recursiveMenuCount($child, $method);
            }
        }

        return $count;
    }

}
