<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Section;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Class lists, sections and groups are maintained by the administrator (paper: Scope). */
class SectionController extends Controller
{
    public function index()
    {
        return Section::with('instructor:user_id,full_name')->withCount(['students', 'groups'])->orderBy('section_code')->get();
    }

    public function show(Section $section)
    {
        return $section->load(['instructor:user_id,full_name', 'students:user_id,id_number,full_name', 'groups.students:user_id,id_number,full_name']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'instructor_id' => ['required', 'integer', 'exists:users,user_id'],
            'section_code' => ['required', 'string', 'max:50'],
            'subject_title' => ['required', 'string', 'max:255'],
            'term' => ['required', 'string', 'max:50'],
        ]);
        $this->mustBe(User::INSTRUCTOR, $data['instructor_id'], 'instructor_id');

        $section = Section::create($data);
        AuditLogger::log($request->user(), 'section.created', 'section', $section->section_id);

        return response()->json($section, 201);
    }

    public function update(Request $request, Section $section)
    {
        $data = $request->validate([
            'instructor_id' => ['sometimes', 'integer', 'exists:users,user_id'],
            'section_code' => ['sometimes', 'string', 'max:50'],
            'subject_title' => ['sometimes', 'string', 'max:255'],
            'term' => ['sometimes', 'string', 'max:50'],
        ]);
        if (isset($data['instructor_id'])) {
            $this->mustBe(User::INSTRUCTOR, $data['instructor_id'], 'instructor_id');
        }
        $section->update($data);
        AuditLogger::log($request->user(), 'section.updated', 'section', $section->section_id);

        return $section;
    }

    public function addMembers(Request $request, Section $section)
    {
        $ids = $this->studentIds($request);
        $section->students()->syncWithoutDetaching($ids);
        AuditLogger::log($request->user(), 'section.members_added', 'section', $section->section_id, ['count' => count($ids)]);

        return $section->students()->count();
    }

    public function removeMember(Request $request, Section $section, User $student)
    {
        $section->students()->detach($student->user_id);
        // Also drop them from this section's groups.
        $student->groups()->detach($section->groups()->pluck('group_id')->all());
        AuditLogger::log($request->user(), 'section.member_removed', 'section', $section->section_id, ['student' => $student->user_id]);

        return response()->noContent();
    }

    public function storeGroup(Request $request, Section $section)
    {
        $data = $request->validate(['group_name' => ['required', 'string', 'max:100']]);
        if ($section->groups()->where('group_name', $data['group_name'])->exists()) {
            throw ValidationException::withMessages(['group_name' => 'A group with that name already exists in this section.']);
        }
        $group = $section->groups()->create($data);
        AuditLogger::log($request->user(), 'group.created', 'group', $group->group_id);

        return response()->json($group, 201);
    }

    public function addGroupMembers(Request $request, Section $section, Group $group)
    {
        abort_unless($group->section_id === $section->section_id, 404);
        $ids = $this->studentIds($request);

        // Group members must already belong to the section.
        $notInSection = collect($ids)->diff($section->students()->pluck('users.user_id'));
        if ($notInSection->isNotEmpty()) {
            throw ValidationException::withMessages(['student_ids' => 'Some students are not members of this section.']);
        }
        $group->students()->syncWithoutDetaching($ids);
        AuditLogger::log($request->user(), 'group.members_added', 'group', $group->group_id, ['count' => count($ids)]);

        return $group->students()->count();
    }

    public function removeGroupMember(Request $request, Section $section, Group $group, User $student)
    {
        abort_unless($group->section_id === $section->section_id, 404);
        $group->students()->detach($student->user_id);

        return response()->noContent();
    }

    private function studentIds(Request $request): array
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:users,user_id'],
        ]);
        $valid = User::whereIn('user_id', $data['student_ids'])
            ->whereIn('role', [User::STUDENT, User::CLASS_REP])->pluck('user_id')->all();
        if (count($valid) !== count(array_unique($data['student_ids']))) {
            throw ValidationException::withMessages(['student_ids' => 'Only student or class representative accounts can be members.']);
        }

        return $valid;
    }

    private function mustBe(string $role, int $userId, string $field): void
    {
        if (User::where('user_id', $userId)->value('role') !== $role) {
            throw ValidationException::withMessages([$field => "That user is not an $role."]);
        }
    }
}
