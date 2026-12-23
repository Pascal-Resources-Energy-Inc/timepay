<?php

namespace App\Http\Controllers;

use App\EmployeePass;
use App\Services\EmployeePassNotifier;
use App\Services\EmployeePassSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RealRashid\SweetAlert\Facades\Alert;

class EmployeePassController extends Controller {
    public function index(Request $request) {
        $filters = $request->validate([
            'type' => 'nullable|string|in:personal,business',
            'search' => 'nullable|string|max:255',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);
        $filters = array_filter($filters, 'filled');

        if (isset($filters['from'], $filters['to']) && $filters['from'] > $filters['to']) {
            return redirect()->route('employee-pass.index', array_except($filters, ['from', 'to']))
                ->withErrors(['to' => 'The end date must be on or after the start date.']);
        }

        // The detail modals are rendered from this same owner-scoped page of passes.
        $query = EmployeePass::where('prepared_by', $request->user()->id);
        if (isset($filters['from'])) {
            $query->where('pass_date', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->where('pass_date', '<=', $filters['to']);
        }
        if (isset($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $query->where(function ($query) use ($search) {
                $query->where('location_or_destination', 'like', $search)
                    ->orWhere('purpose', 'like', $search);
            });
        }

        $counts = (clone $query)->selectRaw('personal_or_business, COUNT(*) as total')
            ->groupBy('personal_or_business')->pluck('total', 'personal_or_business');

        if (isset($filters['type'])) {
            $query->where('personal_or_business', $filters['type']);
        }

        return view('forms.employee_pass.index', [
            'header' => 'forms',
            'filters' => $filters,
            'counts' => $counts,
            'passes' => $query->with(['immediateSuperior:id,name', 'hrApproval:id,name', 'receivedBy:id,name', 'disapprovedBy:id,name'])
                ->orderByDesc('id')->paginate(20)->appends($filters),
        ]);
    }

    public function create(Request $request) {
        $user = $request->user();
        return view('forms.employee_pass.create', [
            'header' => 'forms',
            'user' => $user,
            'savedSignature' => EmployeePassSignature::profilePath($user->employee),
        ]);
    }

    public function store(Request $request) {
        $user = $request->user();
        abort_unless($user, 401);
        $validated = $this->validatedPassData($request);

        $employee = $user->employee;
        if (!$employee
            || blank($employee->employee_number)
            || blank($user->name)
            || blank($employee->department->name ?? null)
            || blank($employee->position)
        ) {
            throw ValidationException::withMessages([
                'employee' => 'Your employee profile is incomplete.',
            ]);
        }

        $superior = $employee->immediate_sup_data;
        if (!$superior) {
            throw ValidationException::withMessages([
                'approved_by' => 'No immediate superior is assigned to you.',
            ]);
        }

        $pass = new EmployeePass($validated);
        $pass->employee_number = $employee->employee_number;
        $pass->name = $user->name;
        $pass->department = $employee->department->name;
        $pass->designation = $employee->position;
        $pass->prepared_by = $user->id;
        // Assign the required supervisor now. The approval signature stays empty until review.
        $pass->approved_by = $superior->id;

        $drawing = $request->input('signature');
        $pass->requestor_sig = EmployeePassSignature::forPass($employee, $drawing);
        if (!$pass->requestor_sig) {
            throw ValidationException::withMessages([
                'signature' => 'Please sign the Prepared by line before submitting.',
            ]);
        }

        $saved = false;
        try {
            $saved = $pass->save();
        } finally {
            if (!$saved && filled($drawing)) {
                File::delete(public_path($pass->requestor_sig));
            }
        }
        if (!$saved) {
            throw ValidationException::withMessages(['pass' => 'Unable to submit your pass. Please try again.']);
        }

        EmployeePassNotifier::notify($pass->id, 'submitted');
        Alert::success('Employee pass submitted')->persistent('Dismiss');
        return redirect()->route('employee-pass.index');
    }

    public function edit(Request $request, $id) {
        $pass = $this->editablePass($request, $id)->first();
        if (!$pass) {
            return $this->editUnavailable();
        }

        return view('forms.employee_pass.create', [
            'header' => 'forms',
            'pass' => $pass,
        ]);
    }

    public function update(Request $request, $id) {
        $query = $this->editablePass($request, $id);
        $originalDate = (clone $query)->value('pass_date');
        if ($originalDate === null) {
            return $this->editUnavailable();
        }

        $validated = $this->validatedPassData($request, $originalDate);
        // Enforce ownership and unsigned status in the write itself. An unchanged row can also return zero.
        if (!$query->update($validated) && !$query->exists()) {
            return $this->editUnavailable();
        }

        Alert::success('Employee pass updated')->persistent('Dismiss');
        return redirect()->route('employee-pass.index');
    }

    public function cancel(Request $request, $id) {
        // Apply the same owner and review checks as Edit in the cancellation update.
        $cancelled = $this->editablePass($request, $id)->update(['cancelled_at' => now()]);
        if (!$cancelled) {
            return back()->withErrors(['pass' => 'This employee pass can no longer be cancelled.']);
        }

        Alert::success('Employee pass cancelled')->persistent('Dismiss');
        return back();
    }

    private function editablePass(Request $request, $id) {
        return EmployeePass::awaitingApproval()->whereKey($id)
            ->where('prepared_by', $request->user()->id)
            ->whereNull('is_sig');
    }

    private function editUnavailable() {
        return redirect()->route('employee-pass.index')
            ->withErrors(['pass' => 'This employee pass is no longer available for editing.']);
    }

    private function validatedPassData(Request $request, $originalDate = null) {
        $dateRules = ['required', 'date_format:Y-m-d'];
        if ($request->input('pass_date') !== $originalDate) {
            $dateRules[] = 'after_or_equal:today';
        }

        $validated = $request->validate([
            'pass_date' => $dateRules,
            'location_or_destination' => 'required|string|max:255',
            'personal_or_business' => 'required|string|in:personal,business',
            'purpose' => 'required|string',
            'departure_time' => 'required|date_format:H:i',
            'arrival_time' => 'nullable|date_format:H:i',
        ]);

        if (isset($validated['departure_time'], $validated['arrival_time'])
            && $validated['arrival_time'] < $validated['departure_time']) {
            throw ValidationException::withMessages([
                'arrival_time' => 'Arrival time cannot be earlier than departure time.',
            ]);
        }

        foreach (['departure_time', 'arrival_time'] as $field) {
            $validated[$field] = isset($validated[$field])
                ? $validated['pass_date'] . ' ' . $validated[$field] . ':00'
                : null;
        }

        return $validated;
    }
}
