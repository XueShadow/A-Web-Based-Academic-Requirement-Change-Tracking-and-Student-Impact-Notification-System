<?php

namespace App\Services;

use App\Models\Acknowledgment;
use App\Models\AffectedUser;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Algorithm G: open a notice, acknowledge a version, and monitor who has responded. */
class AcknowledgmentService
{
    public function __construct(private ComparisonService $comparison) {}

    private function ownAffected(User $student, RequirementNotification $n): AffectedUser
    {
        $au = $n->affectedUser()->firstOrFail();
        abort_unless($au->student_id === $student->user_id, 403, 'Not allowed.');

        return $au;
    }

    /** Mark the notice read and return what changed since the previous version. */
    public function open(User $student, RequirementNotification $n): array
    {
        $au = $this->ownAffected($student, $n);
        if (! $n->read_at) {
            $n->update(['read_at' => now()]);
        }

        $version = $au->version()->firstOrFail();
        if ($version->version_no === 1) {
            return ['version' => $version, 'comparison' => null];
        }

        $previous = RequirementVersion::where('requirement_id', $version->requirement_id)
            ->where('version_no', $version->version_no - 1)->firstOrFail();

        return ['version' => $version, 'comparison' => $this->comparison->compare($student, $previous, $version)];
    }

    /** Idempotent: pressing it twice changes nothing. */
    public function acknowledge(User $student, RequirementNotification $n): array
    {
        $au = $this->ownAffected($student, $n);

        return DB::transaction(function () use ($n, $au) {
            if (! $n->read_at) {
                $n->update(['read_at' => now()]);
            }
            $ack = Acknowledgment::createOrFirst(['affected_id' => $au->affected_id], ['acknowledged_at' => now()]);

            return [
                'status' => $ack->wasRecentlyCreated ? 'acknowledged' : 'already_acknowledged',
                'acknowledged_at' => $ack->acknowledged_at,
                'version_no' => $au->version()->value('version_no'),
            ];
        });
    }

    /** Who has and hasn't acknowledged a version, within the viewer's role limits. */
    public function monitor(User $viewer, RequirementVersion $version, ?string $filter = null): array
    {
        $req = $version->requirement()->with('section')->firstOrFail();
        $restrictTo = null;

        if ($viewer->hasRole(User::ADMIN, User::COORDINATOR)) {
            // read-only across the department
        } elseif ($viewer->hasRole(User::INSTRUCTOR)) {
            abort_unless($req->section->instructor_id === $viewer->user_id, 403, 'Not allowed.');
        } elseif ($viewer->hasRole(User::CLASS_REP)) {
            // A class rep sees only their own section's classmates.
            abort_unless($viewer->sections()->where('sections.section_id', $req->section_id)->exists(), 403, 'Not allowed.');
            $restrictTo = DB::table('section_members')->where('section_id', $req->section_id)->pluck('student_id');
        } else {
            abort(403, 'Not allowed.');
        }

        $q = AffectedUser::where('version_id', $version->version_id)
            ->with(['student:user_id,id_number,full_name', 'acknowledgment']);
        if ($restrictTo !== null) {
            $q->whereIn('student_id', $restrictTo);
        }

        $rows = $q->get();
        $done = $rows->filter(fn ($r) => $r->acknowledgment);
        $list = match ($filter) {
            'pending' => $rows->reject(fn ($r) => $r->acknowledgment),
            'acknowledged' => $done,
            default => $rows,
        };
        $includeIdentifiers = ! $viewer->hasRole(User::CLASS_REP);

        return [
            'requirement_id' => $req->requirement_id,
            'version_no' => $version->version_no,
            'total' => $rows->count(),
            'acknowledged' => $done->count(),
            'pending' => $rows->count() - $done->count(),
            'students' => $list->map(function ($row) use ($includeIdentifiers) {
                $student = [
                    'full_name' => $row->student->full_name,
                    'status' => $row->acknowledgment ? 'acknowledged' : 'pending',
                    'acknowledged_at' => $row->acknowledgment?->acknowledged_at,
                ];
                if ($includeIdentifiers) {
                    $student['user_id'] = $row->student->user_id;
                    $student['id_number'] = $row->student->id_number;
                }

                return $student;
            })->values(),
        ];
    }
}
