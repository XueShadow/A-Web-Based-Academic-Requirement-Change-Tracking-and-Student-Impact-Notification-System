<?php

namespace App\Http\Controllers;

use App\Models\AffectedUser;
use App\Models\Requirement;
use App\Models\User;
use App\Services\AffectedStudentService;
use App\Services\ComparisonService;
use App\Services\RequirementService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RequirementController extends Controller
{
    public function __construct(
        private RequirementService $service,
        private ComparisonService $comparison,
        private AffectedStudentService $affected,
    ) {}

    private const TARGET_RULES = [
        'targets.*.section_id' => ['required', 'integer', 'min:1'],
        'targets.*.group_id' => ['nullable', 'integer', 'min:1'],
        'targets.*.student_ids' => ['sometimes', 'array', 'min:1'],
        'targets.*.student_ids.*' => ['required', 'string', 'max:30', 'distinct:ignore_case'],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $reqs = Requirement::visibleTo($user)
            ->with(['section:section_id,section_code,subject_title', 'latestVersion'])
            ->orderByDesc('requirement_id')->get();
        $status = $this->statusMap($user, $reqs);

        return $reqs->map(fn ($r) => $this->present($r, $status[$r->requirement_id] ?? null))->values();
    }

    public function show(Request $request, Requirement $requirement)
    {
        $this->authorizeView($request, $requirement);
        $requirement->load(['section:section_id,section_code,subject_title', 'latestVersion']);
        $status = $this->statusMap($request->user(), collect([$requirement]));

        return $this->present($requirement, $status[$requirement->requirement_id] ?? null)
            + ['version_count' => $requirement->versions()->count()];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,section_id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instructions' => ['required', 'string'],
            'deadline' => ['required', 'date'],
            'submission_format' => ['required', 'string', 'max:100'],
            'submission_method' => ['nullable', 'string', 'max:255'],
            'targets' => ['sometimes', 'array', 'min:1'],
        ] + self::TARGET_RULES);

        $version = $this->service->create($request->user(), $data);

        return response()->json([
            'requirement' => $version->requirement,
            'version' => $version,
            'affected_total' => $version->affectedUsers()->count(),
        ], 201);
    }

    /** Modify = add a new version. Reason and explicit targets are mandatory. */
    public function update(Request $request, Requirement $requirement)
    {
        $data = $request->validate([
            'description' => ['sometimes', 'nullable', 'string'],
            'instructions' => ['sometimes', 'required', 'string'],
            'deadline' => ['sometimes', 'required', 'date'],
            'submission_format' => ['sometimes', 'required', 'string', 'max:100'],
            'submission_method' => ['sometimes', 'nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
            'targets' => ['required', 'array', 'min:1'],
        ] + self::TARGET_RULES);

        $version = $this->service->modify($request->user(), $requirement, $data);

        return response()->json([
            'version' => $version->load('changes'),
            'affected_total' => $version->affectedUsers()->count(),
        ], 201);
    }

    public function archive(Request $request, Requirement $requirement)
    {
        return $this->service->archive($request->user(), $requirement);
    }

    /** Screen 7 preview: who WOULD be notified, before the instructor confirms. */
    public function affectedPreview(Request $request)
    {
        $data = $request->validate([
            'section_id' => ['required', 'integer', 'exists:sections,section_id'],
            'targets' => ['required', 'array', 'min:1'],
        ] + self::TARGET_RULES);
        $students = $this->affected->resolve($request->user(), $data['targets'], $data['section_id']);

        return ['total' => $students->count(), 'students' => $students];
    }

    public function versions(Request $request, Requirement $requirement)
    {
        $this->authorizeView($request, $requirement);

        return $requirement->versions()->with(['editor:user_id,full_name', 'changes'])->get();
    }

    public function version(Request $request, Requirement $requirement, int $versionNo)
    {
        $this->authorizeView($request, $requirement);

        return $requirement->versions()->where('version_no', $versionNo)
            ->with(['editor:user_id,full_name', 'changes'])->firstOrFail();
    }

    /** ?from=1&to=3 ; defaults to previous vs latest. */
    public function compare(Request $request, Requirement $requirement)
    {
        $this->authorizeView($request, $requirement);
        $data = $request->validate([
            'from' => ['sometimes', 'integer', 'min:1'],
            'to' => ['sometimes', 'integer', 'min:1'],
        ]);
        $latest = (int) $requirement->versions()->max('version_no');
        $from = (int) ($data['from'] ?? max($latest - 1, 1));
        $to = (int) ($data['to'] ?? $latest);

        $a = $requirement->versions()->where('version_no', $from)->firstOrFail();
        $b = $requirement->versions()->where('version_no', $to)->firstOrFail();

        return $this->comparison->compare($request->user(), $a, $b);
    }

    private function authorizeView(Request $request, Requirement $requirement): void
    {
        abort_unless($requirement->isVisibleTo($request->user()), 403, 'Not allowed.');
    }

    /** For students: does the CURRENT version concern me, and have I acknowledged it? */
    private function statusMap(User $user, Collection $reqs): array
    {
        if (! $user->isStudentLike()) {
            return [];
        }
        $versionIds = $reqs->pluck('latestVersion.version_id')->filter()->values();
        $rows = AffectedUser::where('student_id', $user->user_id)
            ->whereIn('version_id', $versionIds)->with('acknowledgment')->get()->keyBy('version_id');

        $map = [];
        foreach ($reqs as $r) {
            if (! $r->latestVersion) {
                continue;
            }
            $au = $rows->get($r->latestVersion->version_id);
            $map[$r->requirement_id] = ! $au ? 'not_affected' : ($au->acknowledgment ? 'acknowledged' : 'needs_acknowledgment');
        }

        return $map;
    }

    private function present(Requirement $r, ?string $myStatus): array
    {
        return [
            'requirement_id' => $r->requirement_id,
            'title' => $r->title,
            'status' => $r->status,
            'section' => $r->section,
            'current_version' => $r->latestVersion,
            'my_status' => $myStatus,
        ];
    }
}
