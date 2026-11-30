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
    /**
     * @param  array<int, array{section_id:int, group_id?:int|null}>  $targets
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

            if (! empty($t['group_id'])) {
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
            ->get(['user_id', 'id_number', 'full_name', 'email']);
    }

    /** Save the instructor's selection and the resulting students for a version. */
    public function persist(RequirementVersion $version, array $targets, Collection $students): void
    {
        foreach ($this->deduplicateTargets($targets) as $t) {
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

    /**
     * @param  array<int, array{section_id:int, group_id?:int|null}>  $targets
     * @return array<int, array{section_id:int, group_id?:int|null}>
     */
    private function deduplicateTargets(array $targets): array
    {
        $unique = [];

        foreach ($targets as $target) {
            $groupId = $target['group_id'] ?? null;
            $key = serialize([(int) $target['section_id'], $groupId === null ? null : (int) $groupId]);
            $unique[$key] ??= $target;
        }

        return array_values($unique);
    }
}
