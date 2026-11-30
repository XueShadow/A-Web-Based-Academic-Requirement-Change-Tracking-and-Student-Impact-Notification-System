<?php

namespace App\Http\Controllers;

use App\Models\Requirement;
use App\Services\AcknowledgmentService;
use Illuminate\Http\Request;

/** Screen 9: who has acknowledged a version and who has not. */
class MonitoringController extends Controller
{
    public function __construct(private AcknowledgmentService $service) {}

    public function show(Request $request, Requirement $requirement, int $versionNo)
    {
        $version = $requirement->versions()->where('version_no', $versionNo)->firstOrFail();
        $request->validate(['status' => ['nullable', 'in:pending,acknowledged']]);

        return $this->service->monitor($request->user(), $version, $request->query('status'));
    }
}
