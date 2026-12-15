@php
  $titleId = 'view_mta' . $mta->id . '-title';
@endphp
<div class="modal fade" id="view_mta{{ $mta->id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $titleId }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content border-0">
      @include('forms.mta.modal_header', [
        'modalTitle' => 'Monetized Transportation Allowance',
        'reference' => $mta->mta_reference ?? null,
      ])

      <div class="modal-body">
        <dl class="mta-fields">
          <div>
            <dt>Transaction date</dt>
            <dd>{{ $mta->mta_date ? date('M j, Y', strtotime($mta->mta_date)) : '-' }}</dd>
          </div>
          <div>
            <dt>Work location</dt>
            <dd>{{ $mta->work_location ?? '-' }}</dd>
          </div>
          <div class="mta-wide">
            <dt>Duty notes</dt>
            <dd class="mta-text">{{ $mta->notes ?? '-' }}</dd>
          </div>
        </dl>

        <dl class="mta-fields">
          <div>
            <dt>Liters loaded</dt>
            <dd>{{ $mta->liters_loaded ?? '-' }}</dd>
          </div>
          <div>
            <dt>Petron price per liter</dt>
            <dd>{{ is_numeric($mta->petron_price) ? '₱' . number_format($mta->petron_price, 2) : '-' }}</dd>
          </div>
          <div>
            <dt>Sales invoice number</dt>
            <dd>{{ $mta->sales_invoice_number ?? '-' }}</dd>
          </div>
          <div>
            <dt>Receipt photo</dt>
            <dd>@include('forms.mta.receipt', ['attachment' => $mta->attachment])</dd>
          </div>
        </dl>

        <dl class="mta-fields">
          <div>
            <dt>Employee</dt>
            <dd>{{ $mta->user->name ?? '-' }}</dd>
          </div>
          <div>
            <dt>Approver</dt>
            <dd>{{ $mta->approverMta->user->name ?? '-' }}</dd>
          </div>
          @if (empty($isReviewer))
            <div>
              <dt>Approval remarks</dt>
              <dd class="mta-text">{{ $mta->approval_remarks ?? 'No approval remarks' }}</dd>
            </div>
            <div>
              <dt>Payment remarks</dt>
              <dd class="mta-text">{{ $mta->payment_remarks ?? 'No payment remarks' }}</dd>
            </div>
          @endif
        </dl>
      </div>

      <div class="modal-footer">
        <div class="mta-total">
          <span>MTA amount</span>
          <strong>{{ is_numeric($mta->mta_amount) ? '₱' . number_format($mta->mta_amount, 2) : '-' }}</strong>
        </div>
        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
