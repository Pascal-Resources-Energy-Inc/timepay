<?php

namespace App\Http\Controllers\EmployeePass;

use App\EmployeePass;
use App\Http\Controllers\Controller;
use App\Services\EmployeePassSignature;
use Illuminate\Database\Eloquent\Builder;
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

        $pending = EmployeePass::pendingFor($userId, $isHr);
        $signed = EmployeePass::where('prepared_by', '<>', $userId)
            ->where('is_sig', '<>', '')
            ->where(function ($query) use ($userId, $isHr) {
                $query->where('approved_by', $userId);
                if ($isHr) {
                    $query->orWhere(function ($hr) use ($userId) {
                        $hr->where('hr_approval', $userId)->where('hr_signature', '<>', '');
                    });
                }
            });

        // Group pending and personally signed passes so filters apply to both.
        $query = EmployeePass::where(function ($visible) use ($pending, $signed) {
            $visible->addNestedWhereQuery($pending->getQuery())
                ->addNestedWhereQuery($signed->getQuery(), 'or');
        });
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

        $passes = $query->with(['immediateSuperior:id,name', 'hrApproval:id,name', 'receivedBy:id,name'])
            ->orderByDesc('id')->paginate(20)->appends($filters);

        if ($passes->currentPage() > $passes->lastPage()) {
            return redirect()->to($passes->url($passes->lastPage()));
        }

        return view('for-approval.employee_pass.index', [
            'header' => 'for-approval',
            'filters' => $filters,
            'passes' => $passes,
            'savedSignature' => EmployeePassSignature::profilePath($user->employee),
            'isEmployeePassHr' => $isHr,
        ]);
    }

    public function approveByImmediate(Request $request) {
        $user = $request->user();
        abort_unless($user, 401);

        // Check the requestor's current supervisor in the same query that signs the pass.
        $pass = $this->pendingPass($request)
            ->whereIn('prepared_by', EmployeePass::directReports($user->id))
            ->whereNull('is_sig');

        return $this->signPass($request, $pass, 'immediate');
    }

    public function approveByHr(Request $request) {
        $user = $request->user();
        abort_unless($user, 401);

        // Recheck the active epass approver setting on submission.
        if (!EmployeePass::isHrApprover($user->id)) {
            Alert::error('Unauthorized Access.')->persistent('Dismiss');
            return redirect('/');
        }

        // approved_by is assigned at submission. Only is_sig confirms the first approval.
        $pass = $this->pendingPass($request)->where('is_sig', '<>', '');

        return $this->signPass($request, $pass, 'hr');
    }

    private function signPass(Request $request, Builder $pass, $stage) {
        $user = $request->user();
        $isHr = $stage === 'hr';
        $drawing = $request->input('signature');
        if (filled($drawing) && !$pass->exists()) {
            Alert::error('This pass is no longer awaiting your approval.')->persistent('Dismiss');
            return back();
        }
        $signature = EmployeePassSignature::forPass($user->employee, $drawing);
        if (!$signature) {
            Alert::error('Please sign the pass before approving.')->persistent('Dismiss');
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

        Alert::success('Employee pass approved')->persistent('Dismiss');
        return back();
    }

    private function pendingPass(Request $request) {
        $validated = validator(['id' => $request->route('id') ?? $request->input('id')], [
            'id' => 'required|integer|min:1',
        ])->validate();

        return EmployeePass::whereKey($validated['id'])
            ->where('prepared_by', '<>', $request->user()->id)
            ->whereNull('hr_approval')
            ->whereNull('hr_signature');
    }
}
