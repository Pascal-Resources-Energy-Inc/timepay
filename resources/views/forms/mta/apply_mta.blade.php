@php
  $isEdit = isset($editingMta);
  $modalId = $isEdit ? 'edit_mta' . $editingMta->id : 'mtac';
  $titleId = $isEdit ? $modalId . '-title' : 'mtadata';
  $prefix = $isEdit ? $modalId : 'mta';
  $initialAmount = $isEdit ? (float) $editingMta->liters_loaded * (float) $editingMta->petron_price : 0;
  $locations = [
      'Region 1-3', 'Region 4', 'Region 5', 'Region 6 - Panay Island',
      'Region 8 - Bohol', 'Region 18 - Negros Island Region', 'MDS - All Area',
  ];
@endphp
<div class="modal fade mta-request" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $titleId }}" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <form class="modal-content border-0" method="POST" action="{{ $isEdit ? 'edit-mta/' . $editingMta->id : 'new-mta' }}"
          enctype="multipart/form-data" onsubmit="show()">
      @csrf
      @include('forms.mta.modal_header', [
        'modalTitle' => $isEdit ? 'Edit Monetized Transportation Allowance' : 'Monetized Transportation Allowance',
        'reference' => $editingMta->mta_reference ?? null,
      ])

      <div class="modal-body">
        <div class="mta-fields">
          <div>
            <label for="{{ $prefix }}-transaction-date">Transaction date <span class="text-danger">*</span></label>
            <input type="date" id="{{ $prefix }}-transaction-date" name="mta_date" class="form-control" required
                   @if ($isEdit) min="{{ date('Y-m-d', strtotime('-20 days')) }}" value="{{ $editingMta->mta_date }}" @endif>
          </div>
          <div>
            <label for="{{ $prefix }}-work-location">Work location <span class="text-danger">*</span></label>
            <select id="{{ $prefix }}-work-location" name="work_location" class="custom-select" required>
              <option value="">Select work location</option>
              @foreach ($locations as $location)
                <option value="{{ $location }}" @if ($isEdit && $editingMta->work_location === $location) selected @endif>{{ $location }}</option>
              @endforeach
            </select>
          </div>
          <div class="mta-wide">
            <label for="{{ $prefix }}-duty-notes">Duty notes <span class="text-danger">*</span></label>
            <textarea id="{{ $prefix }}-duty-notes" name="notes" class="form-control" rows="2"
                      placeholder="Field duty at Brgy XXX, and XXXX." required>{{ $editingMta->notes ?? '' }}</textarea>
          </div>
        </div>

        <div class="mta-fields">
          <div>
            <label for="{{ $prefix }}-liters">Liters loaded <span class="text-danger">*</span></label>
            <input type="number" id="{{ $prefix }}-liters" name="liters_loaded" class="form-control" inputmode="decimal"
                   min="0" max="3" step="any" placeholder="e.g. 2.5 (max 3 L)" value="{{ $editingMta->liters_loaded ?? '' }}" required>
            <div class="invalid-feedback" role="alert">Enter a value from 0 to 3 liters.</div>
          </div>
          <div>
            <label for="{{ $prefix }}-price">Petron price per liter <span class="text-danger">*</span></label>
            <div class="mta-price">
              <span aria-hidden="true">&#8369;</span>
              <input type="number" id="{{ $prefix }}-price" name="petron_price" class="form-control" inputmode="decimal"
                     step="0.01" placeholder="0.00" value="{{ $editingMta->petron_price ?? '' }}" required>
            </div>
          </div>
          <div>
            <label for="{{ $prefix }}-invoice">Sales invoice number <span class="text-danger">*</span></label>
            <input type="text" id="{{ $prefix }}-invoice" name="sales_invoice_number" class="form-control"
                   placeholder="Enter the number on the receipt" value="{{ $editingMta->sales_invoice_number ?? '' }}" required>
          </div>
          <div>
            <label for="{{ $prefix }}-receipt">
              @if ($isEdit)
                {{ $editingMta->attachment ? 'Replace receipt' : 'Receipt photo' }} <span class="mta-muted">(optional)</span>
              @else
                Receipt photo <span class="text-danger">*</span>
              @endif
            </label>
            <input type="file" id="{{ $prefix }}-receipt" name="attachment" class="form-control" @if (!$isEdit) required @endif>
          </div>
        </div>

        @if ($isEdit)
          <dl class="mta-fields">
            <div>
              <dt>Approver</dt>
              <dd>{{ $editingMta->approverMta->user->name ?? '-' }}</dd>
            </div>
            <div>
              <dt>Current receipt</dt>
              <dd>@include('forms.mta.receipt', ['attachment' => $editingMta->attachment])</dd>
            </div>
          </dl>
        @endif
      </div>

      <div class="modal-footer">
        <div class="mta-total">
          <label for="{{ $prefix }}-total">MTA amount</label>
          <output id="{{ $prefix }}-total" for="{{ $prefix }}-liters {{ $prefix }}-price" aria-live="polite">&#8369;{{ number_format($initialAmount, 2) }}</output>
          @if (!$isEdit)
            <input type="hidden" name="mta_amount">
          @endif
        </div>
        <button type="button" class="btn mta-cancel" data-dismiss="modal">Cancel</button>
        @if ($isEdit)
          <button type="submit" class="btn btn-primary" @if (auth()->user()->employee->immediate_sup_data == null) disabled @endif>Save changes</button>
        @else
          <button type="submit" name="btnDtr" class="btn btn-primary">Submit request</button>
        @endif
      </div>
    </form>
  </div>
</div>
