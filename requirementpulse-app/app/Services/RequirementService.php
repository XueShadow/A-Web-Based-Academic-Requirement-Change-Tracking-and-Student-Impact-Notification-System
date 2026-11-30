<?php

namespace App\Services;

use App\Models\Requirement;
use App\Models\RequirementChange;
use App\Models\RequirementVersion;
use App\Models\Section;
use App\Models\User;
use App\Support\Fields;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Algorithms B and C: create a requirement, and modify it by adding a new version. */
class RequirementService
{
    public function __construct(
        private AffectedStudentService $affected,
        private NotificationService $notifications,
    ) {}

    /** B. Requirement Creation: requirement + version 1 + targets + notices, all or nothing. */
    public function create(User $instructor, array $data): RequirementVersion
    {
        $section = Section::findOrFail($data['section_id']);
        abort_unless($section->instructor_id === $instructor->user_id, 403, 'You do not teach this section.');

        // Convenience for first publication: default to the whole section.
        $targets = $data['targets'] ?? [['section_id' => $section->section_id, 'group_id' => null]];
        $students = $this->affected->resolve($instructor, $targets, $section->section_id);

        return DB::transaction(function () use ($instructor, $data, $targets, $students) {
            $req = Requirement::create([
                'section_id' => $data['section_id'],
                'created_by' => $instructor->user_id,
                'title' => $data['title'],
                'status' => 'published',
            ]);

            $version = RequirementVersion::create([
                'requirement_id' => $req->requirement_id,
                'edited_by' => $instructor->user_id,
                'version_no' => 1,
                'description' => Fields::normalize('description', $data['description'] ?? null),
                'instructions' => Fields::normalize('instructions', $data['instructions']),
                'deadline' => Fields::normalize('deadline', $data['deadline']),
                'submission_format' => Fields::normalize('submission_format', $data['submission_format']),
                'submission_method' => Fields::normalize('submission_method', $data['submission_method'] ?? null),
                'change_reason' => 'Original',
            ]);
            $version->setRelation('requirement', $req);

            $this->affected->persist($version, $targets, $students);
            $this->notifications->notifyVersion($version);
            AuditLogger::log($instructor, 'requirement.created', 'requirement', $req->requirement_id, [
                'version_no' => 1, 'affected' => $students->count(),
            ]);

            return $version;
        });
    }

    /**
     * C. Modification + version generation.
     * Deliberately ONE transaction covering version, change rows, targets, affected students
     * and notices, so "a change is never saved without its notification record" (Table 5).
     */
    public function modify(User $instructor, Requirement $req, array $data): RequirementVersion
    {
        abort_unless($req->section()->value('instructor_id') === $instructor->user_id, 403, 'You do not teach this section.');

        if ($req->status !== 'published') {
            throw ValidationException::withMessages(['status' => 'Only published requirements can be modified.']);
        }

        $students = $this->affected->resolve($instructor, $data['targets'], $req->section_id);

        return DB::transaction(function () use ($instructor, $req, $data, $students) {
            // Serialize concurrent edits of the same requirement.
            Requirement::whereKey($req->requirement_id)->lockForUpdate()->first();

            $old = RequirementVersion::where('requirement_id', $req->requirement_id)
                ->orderByDesc('version_no')->firstOrFail();

            $values = [];
            $changes = [];
            foreach (Fields::TRACKED as $field) {
                $oldVal = Fields::normalize($field, $old->{$field});
                $newVal = array_key_exists($field, $data) ? Fields::normalize($field, $data[$field]) : $oldVal;
                $values[$field] = $newVal;
                if ($oldVal !== $newVal) {
                    $changes[] = ['field_name' => $field, 'old_value' => $oldVal, 'new_value' => $newVal];
                }
            }

            if (! $changes) {
                throw ValidationException::withMessages(['changes' => 'Nothing was changed, so no new version was created.']);
            }

            $version = RequirementVersion::create($values + [
                'requirement_id' => $req->requirement_id,
                'edited_by' => $instructor->user_id,
                'version_no' => $old->version_no + 1,
                'change_reason' => $data['reason'],
            ]);
            $version->setRelation('requirement', $req);

            foreach ($changes as $c) {
                RequirementChange::create($c + ['version_id' => $version->version_id, 'prev_version_id' => $old->version_id]);
            }

            $this->affected->persist($version, $data['targets'], $students);
            $this->notifications->notifyVersion($version);
            AuditLogger::log($instructor, 'requirement.modified', 'requirement', $req->requirement_id, [
                'version_no' => $version->version_no,
                'fields' => array_column($changes, 'field_name'),
                'affected' => $students->count(),
            ]);

            return $version;
        });
    }

    public function archive(User $instructor, Requirement $req): Requirement
    {
        abort_unless($req->section()->value('instructor_id') === $instructor->user_id, 403, 'You do not teach this section.');
        $req->update(['status' => 'archived']);
        AuditLogger::log($instructor, 'requirement.archived', 'requirement', $req->requirement_id);

        return $req;
    }
}
