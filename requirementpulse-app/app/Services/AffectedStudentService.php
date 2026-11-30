<?php

namespace App\Services;

use App\Models\AffectedTarget;
use App\Models\AffectedUser;
use App\Models\Group;
use App\Models\RequirementVersion;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Algorithm E: expand chosen sections/groups into individual students. */
class AffectedStudentService
{
    /** @param array<int, array{section_id:int, group_id?:int|null, student_ids?:array<int,string>}> $targets
     * @return Collection<int, User> unique, active students
     */
    public function resolve(User $instructor, array $targets, int $requirementSectionId): Collection
    {
        $ids = collect();
        $targets = $this->deduplicateTargets($targets);

        foreach ($targets as $i => $t) {
            if ($t['section_id'] !== $requirementSectionId) {
                throw ValidationException::withMessages(["targets.$i.section_id" => 'Targets must be in the requirement\'s own section.']);
            }

            $section = Section::find($t['section_id'] ?? null);
            if (! $section || $section->instructor_id !== $instructor->user_id) {
                throw ValidationException::withMessages(["targets.$i.section_id" => 'Section not found or not yours.']);
            }

            $studentIds = array_values(array_unique(array_map(
                fn ($id) => mb_strtolower(trim((string) $id)),
                $t['student_ids'] ?? [],
            )));
            if (! empty($t['group_id']) && $studentIds) {
                throw ValidationException::withMessages(["targets.$i" => 'Choose a group or individual students, not both.']);
            }

            if ($studentIds) {
                $eligibleStudents = $section->students()
                    ->where('users.is_active', true)
                    ->whereIn('users.role', [User::STUDENT, User::CLASS_REP])
                    ->get(['users.user_id', 'users.id_number'])
                    ->keyBy(fn (User $student) => mb_strtolower($student->id_number));
                $missing = collect($studentIds)
                    ->filter(fn ($id) => ! $eligibleStudents->has(mb_strtolower($id)));

                if ($missing->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        "targets.$i.student_ids" => 'Every selected student must be active and enrolled in this section.',
                    ]);
                }

                $ids = $ids->merge(
                    collect($studentIds)->map(fn ($id) => $eligibleStudents->get($id)->user_id),
                );
            } elseif (! empty($t['group_id'])) {
                $group = Group::where('group_id', $t['group_id'])->where('section_id', $section->section_id)->first();
                if (! $group) {
                    throw ValidationException::withMessages(["targets.$i.group_id" => 'Group does not belong to that section.']);
                }
                $ids = $ids->merge($group->students()->pluck('users.user_id'));
            } else {
                $ids = $ids->merge($section->students()->pluck('users.user_id'));
            }
        }

        // unique() is what makes a student in both a section and a group count once.
        return User::whereIn('user_id', $ids->unique()->values())
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['user_id', 'id_number', 'full_name']);
    }

    /** Save the instructor's selection and the resulting students for a version. */
    public function persist(RequirementVersion $version, array $targets, Collection $students): void
    {
        $studentsById = $students->keyBy(fn (User $student) => mb_strtolower($student->id_number));

        foreach ($this->deduplicateTargets($targets) as $t) {
            $studentIds = $t['student_ids'] ?? [];
            if ($studentIds) {
                foreach ($studentIds as $studentId) {
                    $student = $studentsById->get(mb_strtolower(trim($studentId)));
                    if ($student) {
                        AffectedTarget::create([
                            'version_id' => $version->version_id,
                            'section_id' => $t['section_id'],
                            'student_id' => $student->user_id,
                        ]);
                    }
                }

                continue;
            }

            AffectedTarget::create([
                'version_id' => $version->version_id,
                'section_id' => $t['section_id'],
                'group_id' => $t['group_id'] ?? null,
            ]);
        }

        $now = now();
        $rows = $students->map(fn ($s) => [
            'version_id' => $version->version_id,
            'student_id' => $s->user_id,
            'identified_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            AffectedUser::insert($chunk);
        }
    }

    /** @param array<int, array{section_id:int, group_id?:int|null, student_ids?:array<int,string>}> $targets
     * @return array<int, array{section_id:int, group_id?:int|null, student_ids?:array<int,string>}>
     */
    private function deduplicateTargets(array $targets): array
    {
        $unique = [];

        foreach ($targets as $target) {
            $groupId = $target['group_id'] ?? null;
            $studentIds = array_values(array_unique(array_map(
                fn ($id) => mb_strtolower(trim((string) $id)),
                $target['student_ids'] ?? [],
            )));
            sort($studentIds);
            if ($studentIds) {
                $target['student_ids'] = $studentIds;
            }
            $key = serialize([
                (int) $target['section_id'],
                $groupId === null ? null : (int) $groupId,
                $studentIds,
            ]);
            $unique[$key] ??= $target;
        }

        return array_values($unique);
    }
}
