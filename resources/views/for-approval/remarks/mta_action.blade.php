<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $modalId }}-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <form class="modal-content border-0" method="POST" action="{{ $actionUrl }}"
          @if (empty($disapprovePayment)) onsubmit="show()" enctype="multipart/form-data" @endif>
      @csrf
      <input type="hidden" name="{{ $statusField }}" value="{{ $statusValue }}">
      @include('forms.mta.modal_header', [
        'titleId' => $modalId . '-title',
        'modalTitle' => $actionTitle,
        'reference' => $mta->mta_reference ?? null,
      ])

      <div class="modal-body">
        <dl class="mta-fields">
          <div>
            <dt>Employee</dt>
            <dd>{{ $mta->user->name ?? '-' }}</dd>
          </div>
          <div>
            <dt>Transaction date</dt>
            <dd>{{ $mta->mta_date ? date('M j, Y', strtotime($mta->mta_date)) : '-' }}</dd>
          </div>
        </dl>
        <div class="mta-fields">
          <div class="mta-wide">
            <label for="{{ $modalId }}-notes">
              {{ $remarksLabel }}
              @if (!empty($disapprovePayment))
                <span class="text-danger">*</span>
              @else
                <span class="mta-muted">(optional)</span>
              @endif
            </label>
            <textarea class="form-control" name="{{ $remarksField }}" id="{{ $modalId }}-notes" rows="3"
                      placeholder="{{ $placeholder }}" @if (!empty($disapprovePayment)) required @endif></textarea>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <div class="mta-total">
          <span>MTA amount</span>
          <strong>{{ is_numeric($mta->mta_amount) ? '₱' . number_format($mta->mta_amount, 2) : '-' }}</strong>
        </div>
        <button type="button" class="btn mta-cancel" data-dismiss="modal">Cancel</button>
        <button type="submit" @if (empty($disapprovePayment)) name="btnApprove" @endif class="btn {{ $buttonClass }}">{{ $buttonText }}</button>
      </div>
    </form>
  </div>
</div>
