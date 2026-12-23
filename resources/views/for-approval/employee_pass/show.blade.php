@php
    $signingStage = $pendingIds->contains($pass->id)
        ? (is_null($pass->is_sig) ? 'immediate' : 'hr')
        : null;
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
                @if ($signingStage)
                    <button type="button" class="btn btn-danger btn-sm ep-disapprove-open"
                            aria-haspopup="dialog" aria-controls="ep-disapprove-{{ $pass->id }}">Disapprove</button>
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
            @if ($signingStage)
                <dialog class="ep-pad ep-disapprove" id="ep-disapprove-{{ $pass->id }}"
                        aria-labelledby="ep-disapprove-title-{{ $pass->id }}">
                    <form method="post" action="{{ route('employee-pass-approval.disapprove', ['id' => $pass->id, 'stage' => $signingStage]) }}">
                        @csrf
                        <label for="ep-reason-{{ $pass->id }}">Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="ep-reason-{{ $pass->id }}" rows="3" name="disapproval_reason"
                                  maxlength="1000" placeholder="Explain your decision to the requestor" style="resize: none;" autofocus required></textarea>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="button" class="btn btn-outline border btn-sm mr-2" data-cancel>Cancel</button>
                            <button type="submit" class="btn btn-danger btn-sm">Disapprove</button>
                        </div>
                    </form>
                </dialog>
            @endif
        </div>
    </div>
</div>
