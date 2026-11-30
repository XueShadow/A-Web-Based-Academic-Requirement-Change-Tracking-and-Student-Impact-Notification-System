<?php

namespace App\Services;

use App\Mail\RequirementUpdateMail;
use App\Models\AffectedUser;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use Illuminate\Support\Facades\Mail;

/** Algorithm F: one in-system notice per affected student per version. */
class NotificationService
{
    public function notifyVersion(RequirementVersion $version): int
    {
        $version->loadMissing('requirement');
        $prefix = $version->version_no === 1 ? 'New' : 'Updated';
        $message = "{$prefix}: {$version->requirement->title} (v{$version->version_no})";
        $now = now();

        $rows = AffectedUser::where('version_id', $version->version_id)
            ->pluck('affected_id')
            ->map(fn ($id) => ['affected_id' => $id, 'message' => $message, 'created_at' => $now, 'read_at' => null])
            ->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            RequirementNotification::insert($chunk);
        }

        $students = AffectedUser::where('version_id', $version->version_id)
            ->with('student:user_id,id_number,full_name,email')
            ->get();

        foreach ($students as $affected) {
            if ($affected->student?->email) {
                Mail::to($affected->student->email)->queue(new RequirementUpdateMail($version));
            }
        }

        return count($rows);
    }
}
