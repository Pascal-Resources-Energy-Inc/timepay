<?php

namespace App\Http\Controllers\EmployeePass;

use App\EmployeePass;
use App\Http\Controllers\Controller;
use App\Services\EmployeePassNotifier;
use App\Services\EmployeePassSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RealRashid\SweetAlert\Facades\Alert;

class EmployeePassApproval extends Controller {
    public function index(Request $request) {
        $user = $request->user();
        $userId = $user->id;
        $isHr = EmployeePass::isHrApprover($userId);
        abort_unless($isHr || EmployeePass::directReports($userId)->exists(), 403);

        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);
        $filters = array_filter($filters, 'filled');
        if (isset($filters['from'], $filters['to']) && $filters['to'] < $filters['from']) {
            return redirect()->route('employee-pass-approval.index', array_except($filters, 'to'))
                ->withErrors(['to' => 'The end date cannot be earlier than the start date.']);
        }

        $query = EmployeePass::query();
        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', $search)
                    ->orWhere('employee_number', 'like', $search)
                    ->orWhere('location_or_destination', 'like', $search);
            });
        }
        if (isset($filters['from'])) {
            $query->where('pass_date', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('pass_date', '<=', $filters['to']);
        }

        // HR can view all passes. Only pending passes count toward this reviewer's queue.
        $pending = EmployeePass::pendingFor($userId, $isHr);
        $pendingCount = (clone $query)->addNestedWhereQuery($pending->getQuery())->count();
        if (!$isHr) {
            $query->where('prepared_by', '<>', $userId)
                ->where(function ($visible) use ($pending, $userId) {
                    $visible->addNestedWhereQuery($pending->getQuery())
                        ->orWhere(function ($immediate) use ($userId) {
                            $immediate->where('approved_by', $userId)->where('is_sig', '<>', '');
                        })
                        ->orWhere('disapproved_by', $userId)
                        ->orWhere(function ($cancelled) use ($userId) {
                            $cancelled->whereNotNull('cancelled_at')
                                ->whereIn('prepared_by', EmployeePass::directReports($userId));
                        });
                });
        }

        $passes = $query->with(['immediateSuperior:id,name', 'hrApproval:id,name', 'receivedBy:id,name', 'disapprovedBy:id,name'])
            ->orderByDesc('id')->paginate(20)->appends($filters);

        if ($passes->currentPage() > $passes->lastPage()) {
            return redirect()->to($passes->url($passes->lastPage()));
        }

        $pendingIds = $pendingCount
            ? (clone $pending)->whereKey($passes->getCollection()->modelKeys())->pluck('id')
            : collect();

        return view('for-approval.employee_pass.index', [
            'header' => 'for-approval',
            'filters' => $filters,
            'passes' => $passes,
            'pendingCount' => $pendingCount,
            'pendingIds' => $pendingIds,
            'savedSignature' => EmployeePassSignature::profilePath($user->employee),
            'isEmployeePassHr' => $isHr,
        ]);
    }

    public function approveByImmediate(Request $request) {
        return $this->signPass($request, 'immediate');
    }

    public function approveByHr(Request $request) {
        return $this->signPass($request, 'hr');
    }

    public function disapprove(Request $request) {
        $stage = $request->route('stage');
        [$passId, $pass] = $this->pendingPass($request, $stage);
        $validated = $request->validate([
            'disapproval_reason' => 'nullable|string|max:1000',
        ]);

        $disapproved = $pass->update([
            'disapproved_by' => $request->user()->id,
            'disapproved_stage' => $stage,
            'disapproved_at' => now(),
            'disapproval_reason' => $validated['disapproval_reason'] ?? null,
        ]);

        if (!$disapproved) {
            Alert::error('This pass is no longer awaiting your decision.')->persistent('Dismiss');
            return back();
        }

        EmployeePassNotifier::notify($passId, 'disapproved');
        Alert::success('Employee pass disapproved')->persistent('Dismiss');
        return back();
    }

    private function signPass(Request $request, $stage) {
        [$passId, $pass] = $this->pendingPass($request, $stage);
        $user = $request->user();
        $isHr = $stage === 'hr';
        $drawing = $request->input('signature');
        if (filled($drawing) && !$pass->exists()) {
            Alert::error('This employee pass is already approved.')->persistent('Dismiss');
            return back();
        }
        $signature = EmployeePassSignature::forPass($user->employee, $drawing);
        if (!$signature) {
            Alert::error('Please sign the employee pass before approving.')->persistent('Dismiss');
            return back();
        }

        $approved = false;
        try {
            $approved = $pass->update($isHr ? [
                'hr_approval' => $user->id,
                'hr_signature' => $signature,
                'received_by' => $user->id,
                'received_at' => now(),
            ] : [
                'approved_by' => $user->id,
                'is_sig' => $signature,
            ]);
        } finally {
            // A concurrent approval may have claimed the pass after the initial check.
            if (!$approved && filled($drawing)) {
                File::delete(public_path($signature));
            }
        }

        if (!$approved) {
            Alert::error('This employee pass is no longer available in approval request.')->persistent('Dismiss');
            return back();
        }

        if (!$isHr) {
            EmployeePassNotifier::notify($passId, 'for_hr');
        }

        Alert::success('Employee pass approved')->persistent('Dismiss');
        return back();
    }

    private function pendingPass(Request $request, $stage) {
        $user = $request->user();
        abort_unless($user, 401);
        $validated = validator(['id' => $request->route('id') ?? $request->input('id')], [
            'id' => 'required|integer|min:1',
        ])->validate();

        // Both decisions check the current stage in the same write that records the result.
        $pass = EmployeePass::awaitingApproval()->whereKey($validated['id']);

        if ($stage === 'immediate') {
            $pass->whereNull('is_sig')
                ->where('prepared_by', '<>', $user->id)
                ->whereIn('prepared_by', EmployeePass::directReports($user->id));
        } else {
            abort_unless($stage === 'hr' && EmployeePass::isHrApprover($user->id), 403);
            $pass->where('is_sig', '<>', '');
        }

        return [$validated['id'], $pass];
    }
}
