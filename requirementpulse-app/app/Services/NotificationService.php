<?php

namespace App\Services;

use App\Mail\RequirementUpdateMail;
use App\Models\AffectedUser;
use App\Models\Group;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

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

        $targetLabels = $this->targetLabels($version);
        $students = AffectedUser::where('version_id', $version->version_id)
            ->with('student:user_id,id_number,full_name,email')
            ->get();

        $sentAddresses = [];
        foreach ($students as $affected) {
            $email = trim((string) $affected->student?->email);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Log::warning('RequirementPulse skipped an invalid affected-student email address.', [
                    'requirement_id' => $version->requirement_id,
                    'version_id' => $version->version_id,
                    'affected_id' => $affected->affected_id,
                ]);
                continue;
            }
            if (isset($sentAddresses[strtolower($email)])) {
                continue;
            }
            $sentAddresses[strtolower($email)] = true;

            DB::afterCommit(function () use ($email, $version, $targetLabels, $affected) {
                try {
                    $mail = new RequirementUpdateMail($version, $targetLabels);
                    if (config('queue.default') === 'sync') {
                        $mail->onConnection('deferred');
                    }

                    Mail::to($email)->queue($mail);
                } catch (Throwable $exception) {
                    Log::error('RequirementPulse email dispatch failed.', [
                        'requirement_id' => $version->requirement_id,
                        'version_id' => $version->version_id,
                        'version_no' => $version->version_no,
                        'affected_id' => $affected->affected_id,
                        'exception' => $exception::class,
                    ]);
                }
            });
        }

        return count($rows);
    }

    private function targetLabels(RequirementVersion $version): array
    {
        $labels = [];
        foreach ($version->targets()->get(['section_id', 'group_id']) as $target) {
            if ($target->group_id) {
                $group = Group::find($target->group_id);
                $labels[] = $group ? "Group: {$group->group_name}" : "Group ID {$target->group_id}";
            } else {
                $section = Section::find($target->section_id);
                $labels[] = $section ? "Section: {$section->section_code}" : "Section ID {$target->section_id}";
            }
        }

        return array_values(array_unique($labels));
    }
}
