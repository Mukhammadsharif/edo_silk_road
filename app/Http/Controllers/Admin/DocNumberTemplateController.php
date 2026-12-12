<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Department;
use App\Models\Admin\DocNumberTemplate;
use App\Models\Admin\OrganizationUnits;
use App\Models\Journal\JournalTypes;
use App\Services\Documents\DocNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Настройка автонумерации документов (префиксы / суффиксы по типу документа).
 * Доступ: Super_Admin (любая организация, с выбором) и IT_Admin (только своя).
 */
class DocNumberTemplateController extends Controller
{
    public function __construct(private DocNumberService $numbers)
    {
        $this->middleware('auth');
    }

    private function ensureAccess(): void
    {
        $roles = $this->authActiveUserRoleNames();
        if (!in_array('Super_Admin', $roles) && !in_array('IT_Admin', $roles)) {
            abort(403);
        }
    }

    private function canPickOrg(): bool
    {
        return in_array('Super_Admin', $this->authActiveUserRoleNames());
    }

    private function resolveOrgId(Request $request): ?int
    {
        if ($this->canPickOrg()) {
            $org = $request->input('org');
            return $org ? (int) $org : (int) $this->organizationId();
        }
        return (int) $this->organizationId();
    }

    private function ensureOrg(DocNumberTemplate $template): void
    {
        if (!$this->canPickOrg() && (int) $template->org_unit_id !== (int) $this->organizationId()) {
            abort(403);
        }
    }

    /** Типы документов организации: «Родитель → Подтип». */
    private function journalTypes(?int $orgId)
    {
        if (!$orgId) return collect();

        $types = JournalTypes::where('org_id', $orgId)->where('status', 1)
            ->orderBy('parent_id')->orderBy('order_number')->get();
        $byId = $types->keyBy('id');

        return $types->map(function ($t) use ($byId) {
            $name = JournalTypes::lang($t->lang_id);
            if ($name === 'Lang') $name = $t->title;
            $parent = $t->parent_id ? $byId->get($t->parent_id) : null;
            if ($parent) {
                $pName = JournalTypes::lang($parent->lang_id);
                $name = ($pName === 'Lang' ? $parent->title : $pName) . ' → ' . $name;
            }
            return ['id' => $t->id, 'name' => $name];
        })->sortBy('name')->values();
    }

    private function departments(?int $orgId)
    {
        if (!$orgId) return collect();

        return Department::where('org_unit_id', $orgId)->where('status', 1)
            ->whereNot('parent_id', 0)->orderBy('order_number')->get();
    }

    private function formData(?int $orgId): array
    {
        return [
            'orgId'         => $orgId,
            'journalTypes'  => $this->journalTypes($orgId),
            'departments'   => $this->departments($orgId),
            'organizations' => $this->canPickOrg() ? OrganizationUnits::where('status', 1)->get() : collect(),
            'canPickOrg'    => $this->canPickOrg(),
        ];
    }

    public function index(Request $request)
    {
        $this->ensureAccess();

        $orgId = $this->resolveOrgId($request);

        $models = DocNumberTemplate::with(['department'])
            ->where('status', 1)
            ->where('org_unit_id', $orgId)
            ->orderBy('journal_type_id')
            ->orderBy('department_id')
            ->get();

        $typeNames = $this->journalTypes($orgId)->pluck('name', 'id');

        $previews = $models->mapWithKeys(fn ($m) => [$m->id => $this->numbers->preview($m, $m->department_id)]);

        return view('admin.doc-numbering.index', array_merge($this->formData($orgId), compact('models', 'typeNames', 'previews')));
    }

    public function create(Request $request)
    {
        $this->ensureAccess();

        return view('admin.doc-numbering.form', array_merge($this->formData($this->resolveOrgId($request)), [
            'template' => null,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAccess();

        $orgId = $this->resolveOrgId($request);
        if (!$orgId) {
            return back()->withInput()->withErrors(['org' => 'Укажите организацию']);
        }

        $data = $this->validated($request, $orgId);

        DocNumberTemplate::create($data + [
            'org_unit_id' => $orgId,
            'status'      => 1,
            'created_by'  => optional($this->authActiveUser())->id,
        ]);

        return redirect()->route('doc-numbering.index', ['org' => $orgId])
            ->with('success', __('message.saved_successfully'));
    }

    public function edit($id)
    {
        $this->ensureAccess();

        $template = DocNumberTemplate::where('status', 1)->findOrFail($id);
        $this->ensureOrg($template);

        return view('admin.doc-numbering.form', array_merge($this->formData((int) $template->org_unit_id), [
            'template'   => $template,
            'nextNumber' => $this->numbers->peekNumber($template, $template->department_id),
        ]));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $this->ensureAccess();

        $template = DocNumberTemplate::where('status', 1)->findOrFail($id);
        $this->ensureOrg($template);

        $orgId = (int) $template->org_unit_id;
        $nextBefore = $this->numbers->peekNumber($template, $template->department_id);

        $template->update($this->validated($request, $orgId, $template->id));

        // «Следующий номер» правят, когда нумерацию надо продолжить с другого
        // номера: начальный номер только поднимает нумерацию, но не опускает.
        $request->validate(['next_number' => 'nullable|integer|min:1']);
        $next = (int) $request->input('next_number');
        if ($next > 0 && $next !== $nextBefore) {
            $this->numbers->setNextNumber($template->fresh(), $next);
        }

        return redirect()->route('doc-numbering.index', ['org' => $orgId])
            ->with('success', __('message.saved_successfully'));
    }

    public function destroy($id)
    {
        $this->ensureAccess();

        $template = DocNumberTemplate::where('status', 1)->find($id);
        if (!$template) {
            return response()->json(['status' => self::RESPONSE_ERROR]);
        }
        $this->ensureOrg($template);

        $template->update(['status' => 3]);

        return response()->json([
            'status'  => self::RESPONSE_SUCCESS,
            'success' => __('message.deleted_successfully'),
        ]);
    }

    private function validated(Request $request, int $orgId, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'journal_type_id' => [
                'required', 'integer',
                Rule::exists('journal_types', 'id')->where('org_id', $orgId),
            ],
            'department_id' => [
                'nullable', 'integer',
                Rule::exists('departments', 'id')->where('org_unit_id', $orgId),
            ],
            'prefix'       => 'nullable|string|max:50',
            'suffix'       => 'nullable|string|max:50',
            'padding'      => 'nullable|integer|min:0|max:10',
            'start_number' => 'nullable|integer|min:1',
        ], [
            'journal_type_id.required' => 'Выберите тип документа',
        ]);

        $data['department_id'] = $data['department_id'] ?? null;
        $data['padding']       = (int) ($data['padding'] ?? 0);
        $data['start_number']  = (int) ($data['start_number'] ?? 1);
        $data['reset_yearly']  = $request->boolean('reset_yearly');

        // Один активный шаблон на пару «тип + отдел» в организации.
        $duplicate = DocNumberTemplate::where('status', 1)
            ->where('org_unit_id', $orgId)
            ->where('journal_type_id', $data['journal_type_id'])
            ->when(
                $data['department_id'],
                fn ($q) => $q->where('department_id', $data['department_id']),
                fn ($q) => $q->whereNull('department_id')
            )
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'journal_type_id' => 'Для этого типа документа (и отдела) настройка уже существует',
            ]);
        }

        return $data;
    }
}
