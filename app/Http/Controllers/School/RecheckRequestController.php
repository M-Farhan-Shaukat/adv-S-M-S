<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\RecheckRequest;
use Illuminate\Http\Request;

class RecheckRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = RecheckRequest::with([
            'student',
            'studentMark.examSchedule.subject',
            'studentMark.examSchedule.exam',
        ])->where('school_id', school()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $requests = $query->orderByDesc('created_at')->paginate(20);
        return view('school.recheck-requests.index', compact('requests'));
    }

    public function approve(Request $request, RecheckRequest $recheckRequest)
    {
        $this->verifySchool($recheckRequest);

        $validated = $request->validate([
            'revised_marks' => ['required', 'numeric', 'min:0'],
            'admin_remarks' => ['nullable', 'string'],
        ]);

        $recheckRequest->update([
            'status'        => 'approved',
            'revised_marks' => $validated['revised_marks'],
            'admin_remarks' => $validated['admin_remarks'] ?? null,
        ]);

        if ($recheckRequest->studentMark) {
            $recheckRequest->studentMark->update(['obtained_marks' => $validated['revised_marks']]);
        }

        return back()->with('success', 'Recheck approved and marks updated.');
    }

    public function reject(Request $request, RecheckRequest $recheckRequest)
    {
        $this->verifySchool($recheckRequest);

        $validated = $request->validate(['admin_remarks' => ['required', 'string']]);

        $recheckRequest->update(['status' => 'rejected', 'admin_remarks' => $validated['admin_remarks']]);

        return back()->with('success', 'Recheck request rejected.');
    }

    private function verifySchool(RecheckRequest $recheckRequest): void
    {
        if ($recheckRequest->school_id !== school()->id) { abort(403); }
    }
}
