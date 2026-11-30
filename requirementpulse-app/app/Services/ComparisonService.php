<?php

namespace App\Services;

use App\Models\RequirementVersion;
use App\Models\User;
use App\Support\Fields;

/** Algorithm D: compare two versions of the same requirement, field by field. */
class ComparisonService
{
    public function compare(User $viewer, RequirementVersion $a, RequirementVersion $b): array
    {
        abort_unless($a->requirement_id === $b->requirement_id, 422, 'Versions belong to different requirements.');
        abort_unless($a->requirement()->first()->isVisibleTo($viewer), 403, 'Not allowed.');

        $diff = [];
        foreach (Fields::TRACKED as $field) {
            $from = Fields::normalize($field, $a->{$field});
            $to = Fields::normalize($field, $b->{$field});
            if ($from !== $to) {
                $diff[] = ['field' => $field, 'from' => $from, 'to' => $to];
            }
        }

        return [
            'requirement_id' => $a->requirement_id,
            'from' => $a->only(['version_no', 'description', 'instructions', 'deadline', 'submission_format', 'submission_method', 'change_reason', 'created_at']),
            'to' => $b->only(['version_no', 'description', 'instructions', 'deadline', 'submission_format', 'submission_method', 'change_reason', 'created_at']),
            'changes' => $diff,
        ];
    }
}
