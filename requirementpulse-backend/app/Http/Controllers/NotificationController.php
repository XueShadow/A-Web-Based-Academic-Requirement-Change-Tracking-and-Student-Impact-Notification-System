<?php

namespace App\Http\Controllers;

use App\Models\RequirementNotification;
use App\Services\AcknowledgmentService;
use Illuminate\Http\Request;

/** Screen 8 (notification center) and the student side of acknowledgment. */
class NotificationController extends Controller
{
    public function __construct(private AcknowledgmentService $service) {}

    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        $q = RequirementNotification::whereHas('affectedUser', fn ($a) => $a->where('student_id', $uid))
            ->with(['affectedUser.version:version_id,requirement_id,version_no', 'affectedUser.acknowledgment'])
            ->orderByDesc('notification_id');

        if ($request->boolean('unread')) {
            $q->whereNull('read_at');
        }

        return $q->get()->map(fn ($n) => [
            'notification_id' => $n->notification_id,
            'message' => $n->message,
            'created_at' => $n->created_at,
            'read_at' => $n->read_at,
            'requirement_id' => $n->affectedUser->version->requirement_id,
            'version_no' => $n->affectedUser->version->version_no,
            'acknowledged' => (bool) $n->affectedUser->acknowledgment,
        ]);
    }

    public function open(Request $request, RequirementNotification $notification)
    {
        return $this->service->open($request->user(), $notification);
    }

    public function acknowledge(Request $request, RequirementNotification $notification)
    {
        return $this->service->acknowledge($request->user(), $notification);
    }

    public function readAll(Request $request)
    {
        $uid = $request->user()->user_id;
        $count = RequirementNotification::whereNull('read_at')
            ->whereHas('affectedUser', fn ($a) => $a->where('student_id', $uid))
            ->update(['read_at' => now()]);

        return ['marked_read' => $count];
    }
}
