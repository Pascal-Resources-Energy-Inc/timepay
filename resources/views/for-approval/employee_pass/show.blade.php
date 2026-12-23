@php
    $signingStage = null;
    if (is_null($pass->hr_approval) && is_null($pass->hr_signature)) {
        if (is_null($pass->is_sig)) {
            $signingStage = 'immediate';
        } elseif ($isEmployeePassHr && filled($pass->is_sig)) {
            $signingStage = 'hr';
        }
    }
@endphp
<div class="modal fade ep-modal" id="ep-review-{{ $pass->id }}" tabindex="-1" role="dialog"
     aria-labelledby="ep-title-{{ $pass->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0">
            <div class="modal-header align-items-center">
                <h2 class="modal-title h5" id="ep-title-{{ $pass->id }}">{{ $signingStage ? 'Review Employee Pass' : 'Employee Pass' }}</h2>
                <button type="button" class="btn-close btn-danger" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @include('forms.employee_pass.pass', [
                    'editing' => false,
                    'signingStage' => $signingStage,
                ])
            </div>
            <div class="modal-footer ep-review-footer">
                @if ($signingStage)
                    <div class="ep-review-note">
                        <span class="ep-sign-instructions">
                            @if ($savedSignature)
                                Approve with your saved signature, or select Sign here to review or change it.
                            @else
                                Select Sign here on the {{ $signingStage === 'hr' ? 'HR' : 'Immediate Superior' }} line before approving.
                            @endif
                        </span>
                        <span class="ep-sign-ready" hidden>Signature added. Select Approve to confirm.</span>
                    </div>
                @endif
                <button type="button" class="btn btn-outline border btn-sm" data-dismiss="modal">Close</button>
                <!-- <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">Print</button> -->
                @if ($signingStage)
                    <form method="post" class="ep-review-form"
                          action="{{ route('employee-pass-approval.' . $signingStage, ['id' => $pass->id]) }}">
                        @csrf
                        <input type="hidden" name="signature">
                        <button type="submit" class="btn btn-primary btn-sm" {{ !$savedSignature ? 'disabled' : '' }}>
                            Approve
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
