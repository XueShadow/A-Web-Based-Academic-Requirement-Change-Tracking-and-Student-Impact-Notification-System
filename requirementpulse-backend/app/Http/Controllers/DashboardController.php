<?php

namespace App\Http\Controllers;

use App\Models\Acknowledgment;
use App\Models\AffectedUser;
use App\Models\Requirement;
use App\Models\RequirementNotification;
use App\Models\RequirementVersion;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;

/** Summary cards for screens 2, 3 and 10. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $u = $request->user();

        if ($u->isStudentLike()) {
            $mine = fn ($q) => $q->where('student_id', $u->user_id);

            return [
                'unread_notices' => RequirementNotification::whereNull('read_at')->whereHas('affectedUser', $mine)->count(),
                'awaiting_acknowledgment' => AffectedUser::where('student_id', $u->user_id)->whereDoesntHave('acknowledgment')->count(),
                'active_requirements' => Requirement::visibleTo($u)->where('status', 'published')->count(),
            ];
        }

        if ($u->hasRole(User::INSTRUCTOR)) {
            $reqIds = Requirement::visibleTo($u)->pluck('requirement_id');
            $latest = fn ($q) => $q->whereRaw('requirement_versions.version_no = (select max(v2.version_no) from requirement_versions v2 where v2.requirement_id = requirement_versions.requirement_id)');

            return [
                'active_requirements' => Requirement::visibleTo($u)->where('status', 'published')->count(),
                'changed_this_week' => RequirementVersion::whereIn('requirement_id', $reqIds)
                    ->where('version_no', '>', 1)->where('created_at', '>=', now()->subWeek())->count(),
                'students_pending' => AffectedUser::whereDoesntHave('acknowledgment')
                    ->whereHas('version', fn ($v) => $latest($v->whereIn('requirement_id', $reqIds)))->count(),
            ];
        }

        // Administrator and coordinator
        $affected = AffectedUser::count();

        return [
            'students' => User::where('role', User::STUDENT)->count(),
            'instructors' => User::where('role', User::INSTRUCTOR)->count(),
            'sections' => Section::count(),
            'active_requirements' => Requirement::where('status', 'published')->count(),
            'acknowledgment_rate' => $affected ? round(Acknowledgment::count() / $affected * 100, 1) : null,
        ];
    }
}
