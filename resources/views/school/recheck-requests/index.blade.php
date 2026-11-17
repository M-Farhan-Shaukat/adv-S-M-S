@extends('school.layouts.app')
@section('title', 'Recheck Requests')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-arrow-repeat me-2 text-warning"></i>Recheck Requests</h5>
    <div class="d-flex gap-2 align-items-center">
        <span class="badge bg-warning text-dark">
            {{ $requests->where('status','pending')->count() }} Pending
        </span>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="pending"  @if(request('status')=='pending')  selected @endif>Pending</option>
                    <option value="approved" @if(request('status')=='approved') selected @endif>Approved</option>
                    <option value="rejected" @if(request('status')=='rejected') selected @endif>Rejected</option>
                </select>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>Subject</th><th>Exam</th>
                        <th>Original</th><th>Total</th><th>Reason</th>
                        <th>Status</th><th>Admin Remarks</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                    <tr>
                        <td class="fw-semibold">{{ $req->student?->name }}</td>
                        <td>{{ $req->studentMark?->examSchedule?->subject?->name }}</td>
                        <td>{{ $req->studentMark?->examSchedule?->exam?->name }}</td>
                        <td>{{ $req->studentMark?->obtained_marks }}
                            @if($req->revised_marks)
                            <i class="bi bi-arrow-right text-success"></i>
                            <span class="text-success fw-semibold">{{ $req->revised_marks }}</span>
                            @endif
                        </td>
                        <td>{{ $req->studentMark?->examSchedule?->total_marks }}</td>
                        <td><small class="text-muted">{{ \Illuminate\Support\Str::limit($req->reason, 60) }}</small></td>
                        <td>
                            @if($req->status=='pending')
                                <span class="badge bg-warning text-dark">Pending</span>
                            @elseif($req->status=='approved')
                                <span class="badge bg-success">Approved</span>
                            @elseif($req->status=='rejected')
                                <span class="badge bg-danger">Rejected</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($req->status) }}</span>
                            @endif
                        </td>
                        <td><small>{{ $req->admin_remarks ?: '—' }}</small></td>
                        <td>
                            @if($req->status == 'pending')
                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approve-{{ $req->id }}" title="Approve">
                                <i class="bi bi-check-lg"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#reject-{{ $req->id }}" title="Reject">
                                <i class="bi bi-x-lg"></i>
                            </button>
                            @else
                            <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>

                    @if($req->status == 'pending')
                    <!-- Approve Modal -->
                    <div class="modal fade" id="approve-{{ $req->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('school.recheck-requests.approve', [school()->slug, $req]) }}">
                                    @csrf
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title">
                                            <i class="bi bi-check-circle text-success me-2"></i>Approve Recheck
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="alert alert-light border mb-3">
                                            <strong>{{ $req->student?->name }}</strong><br>
                                            Subject: {{ $req->studentMark?->examSchedule?->subject?->name }}<br>
                                            Original marks: <strong>{{ $req->studentMark?->obtained_marks }} / {{ $req->studentMark?->examSchedule?->total_marks }}</strong>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Revised Marks <span class="text-danger">*</span></label>
                                            <input type="number" name="revised_marks" class="form-control" step="0.01" min="0"
                                                max="{{ $req->studentMark?->examSchedule?->total_marks }}"
                                                value="{{ $req->studentMark?->obtained_marks }}" required>
                                            <small class="text-muted">Max: {{ $req->studentMark?->examSchedule?->total_marks }}</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Admin Remarks</label>
                                            <textarea name="admin_remarks" class="form-control" rows="2" placeholder="Optional..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-check-lg me-1"></i>Approve & Update Marks
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Reject Modal -->
                    <div class="modal fade" id="reject-{{ $req->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('school.recheck-requests.reject', [school()->slug, $req]) }}">
                                    @csrf
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title">
                                            <i class="bi bi-x-circle text-danger me-2"></i>Reject Recheck
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><strong>{{ $req->student?->name }}</strong> — {{ $req->studentMark?->examSchedule?->subject?->name }}</p>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Reason for Rejection <span class="text-danger">*</span></label>
                                            <textarea name="admin_remarks" class="form-control" rows="3" required
                                                placeholder="Explain why the recheck is being rejected..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger">
                                            <i class="bi bi-x-lg me-1"></i>Reject
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>No recheck requests found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $requests->withQueryString()->links() }}</div>
    </div>
</div>
@endsection
