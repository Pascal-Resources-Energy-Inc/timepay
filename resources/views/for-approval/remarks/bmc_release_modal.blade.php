@php
    $requiresDeposit = $borrowing->requiresDeposit();
    $paymentHistory = $borrowing->paymentHistory();
    $plannedItems = collect($borrowing->release_items ?? [])->keyBy('item_name');
    $depositOnly = $requiresDeposit && !$borrowing->payment_method;
    $needsDepositRequest = $depositOnly && $plannedItems->isEmpty();
    $restoreRelease = (int) old('bmc_release_id') === (int) $borrowing->id;
@endphp
<div
    class="modal fade"
    id="releaseBmc{{ $borrowing->id }}"
    tabindex="-1"
    role="dialog"
    aria-labelledby="releaseBmcTitle{{ $borrowing->id }}"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg" role="document">
        @unless ($depositOnly)
        <form method="POST" action="{{ url('/release-bmc/' . $borrowing->id) }}" onsubmit="return prepareBmcRelease(this);">
            @csrf
            <input type="hidden" name="bmc_release_id" value="{{ $borrowing->id }}">
            @if ($requiresDeposit)
                <input type="hidden" name="release_count" value="{{ $borrowing->accountabilities->count() }}">
            @endif
        @endunless

            <div class="modal-content border-0 shadow-sm">
                <div class="modal-header border-bottom-0 pb-2">
                    <div>
                        <h5 class="modal-title font-weight-bold" id="releaseBmcTitle{{ $borrowing->id }}">
                            <i class="{{ $depositOnly ? 'ti-wallet' : 'ti-package' }} mr-1"></i>
                            {{ $depositOnly ? ($needsDepositRequest ? 'Request Deposit' : 'Deposit Details') : 'Release Items' }}
                        </h5>
                    </div>

                    <button type="button" class="btn-close btn-danger" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true" class="text-white">&times;</span>
                    </button>
                </div>

                <div class="modal-body pt-3">
                    <div class="bg-light border rounded p-3 mb-4">
                        <div class="row align-items-center py-1" style="font-size: 13px;">
                            <small class="col-5 text-muted text-uppercase font-weight-bold" style="letter-spacing: .4px;">
                                Reference No.
                            </small>
                            <span class="col-7 font-weight-bold">{{ $borrowing->reference_no }}</span>
                        </div>

                        <div class="row align-items-center py-1" style="font-size: 13px;">
                            <small class="col-5 text-muted text-uppercase font-weight-bold" style="letter-spacing: .4px;">
                                Borrower
                            </small>
                            <span class="col-7 font-weight-bold">
                                {{ $borrowing->borrower_first_name }} {{ $borrowing->borrower_last_name }}
                            </span>
                        </div>

                        <div class="row align-items-center py-1" style="font-size: 13px;">
                            <small class="col-5 text-muted text-uppercase font-weight-bold" style="letter-spacing: .4px;">
                                Borrower Profile
                            </small>
                            <span class="col-7 font-weight-bold">
                                {{ $borrowing->borrower_profile }}
                            </span>
                        </div>

                        <div class="row align-items-center py-1" style="font-size: 13px;">
                            <small class="col-5 text-muted text-uppercase font-weight-bold" style="letter-spacing: .4px;">
                                Approved No. of Days
                            </small>
                            <span class="col-7 font-weight-bold">
                                {{ $borrowing->approved_number_of_days }} day(s)
                            </span>
                        </div>

                        <div class="row align-items-center py-1" style="font-size: 13px;">
                            <small class="col-5 text-muted text-uppercase font-weight-bold" style="letter-spacing: .4px;">
                                Request Details
                            </small>
                            <span class="col-7 font-weight-bold">
                                {{ $borrowing->request_details}}
                            </span>
                        </div>
                        
                    </div>

                    @php
                        $releasedQuantities = $borrowing->accountabilities
                            ->flatMap(function ($accountability) {
                                return $accountability->items;
                            })
                            ->groupBy('item_name')
                            ->map(function ($items) {
                                return $items->sum(function ($item) {
                                    return (int) $item->released_quantity;
                                });
                            });

                        // Keep the original deposit total across all releases covered by this payment.
                        $depositTotal = $plannedItems->sum(function ($item) use ($borrowing) {
                            return $borrowing->depositRate($item['item_name']) * (int) $item['quantity'];
                        });
                        $releasableItems = $borrowing->borrowedItems
                            ->filter(function ($item) {
                                return (int) $item->approved_quantity > 0;
                            })
                            ->map(function ($item) use ($releasedQuantities) {
                                $releasedQuantity = (int) $releasedQuantities
                                    ->get($item->item_name, 0);

                                return [
                                    'item' => $item,
                                    'released_quantity' => $releasedQuantity,
                                    'remaining_quantity' => max(
                                        0,
                                        (int) $item->approved_quantity -
                                        $releasedQuantity
                                    ),
                                ];
                            })
                            ->filter(function ($releaseItem) {
                                return $releaseItem['remaining_quantity'] > 0;
                            })
                            ->values();

                        $canSplitRelease = $requiresDeposit && !$depositOnly && $releasableItems->every(function ($row) use ($plannedItems) {
                            $covered = $plannedItems->get($row['item']->item_name);
                            return $row['remaining_quantity'] <= (int) ($covered['quantity'] ?? 0);
                        });
                        $selectQuantities = !$requiresDeposit || $canSplitRelease;
                    @endphp

                    @unless ($depositOnly)
                        <h6 class="font-weight-bold mb-2">Items to release</h6>
                    @endunless

                    <div class="border rounded overflow-hidden mb-4">
                        <div class="row d-none d-md-flex mx-0 px-3 py-2 bg-light border-bottom">
                            <div class="{{ $depositOnly ? 'col-md-5' : 'col-md-3' }} px-0 pr-3 text-muted text-uppercase font-weight-bold" style="font-size: 11px; letter-spacing: .4px;">
                                Item
                            </div>
                            <div class="{{ $depositOnly ? 'col-md-4' : 'col-md-3' }} px-0 pr-3 text-muted text-uppercase font-weight-bold" style="font-size: 11px; letter-spacing: .4px;">
                                {{ $depositOnly ? 'Quantity' : 'Release quantity' }}
                            </div>
                            <div class="{{ $depositOnly ? 'col-md-3 text-right' : 'col-md-6' }} px-0 text-muted text-uppercase font-weight-bold" style="font-size: 11px; letter-spacing: .4px;">
                                {{ $depositOnly ? 'Deposit' : 'Serial Number(s)' }}
                            </div>
                        </div>

                        @forelse ($releasableItems as $index => $releaseItem)
                            @php
                                $item = $releaseItem['item'];
                                $oldSerialNumbers = $restoreRelease ? old('items.' . $index . '.serial_numbers', []) : [];
                                $oldSerialNumbers = is_array($oldSerialNumbers) ? $oldSerialNumbers : [];
                                $oldMbdRemarks = $restoreRelease ? old('items.' . $index . '.mbd_remarks', []) : [];
                                $oldMbdRemarks = is_array($oldMbdRemarks) ? $oldMbdRemarks : [];
                                $requestedQuantity = (int) $item->requested_quantity;
                                $approvedQuantity = (int) $item->approved_quantity;
                                $releasedQuantity = (int) $releaseItem['released_quantity'];
                                $remainingQuantity = (int) $releaseItem['remaining_quantity'];
                                if ($selectQuantities) {
                                    $releaseQuantity = $restoreRelease ? (int) old('items.' . $index . '.released_quantity', 0) : 0;
                                } else {
                                    $releaseQuantity = $needsDepositRequest
                                        ? $remainingQuantity
                                        : (int) data_get($plannedItems->get($item->item_name), 'quantity', 0);
                                }
                                $releaseQuantity = max(0, min($remainingQuantity, $releaseQuantity));
                                $depositRate = $requiresDeposit ? $borrowing->depositRate($item->item_name) : 0;
                                if ($needsDepositRequest) {
                                    $depositTotal += $depositRate * $remainingQuantity;
                                }
                            @endphp
                            @unless ($depositOnly)
                                <input type="hidden" name="items[{{ $index }}][item_name]" value="{{ $item->item_name }}">
                            @endunless
                            @if (!$selectQuantities && !$releaseQuantity)
                                {{-- A previously paid partial release still posts zero for items outside that deposit. --}}
                                @unless ($depositOnly)
                                    <input type="hidden" name="items[{{ $index }}][released_quantity]" value="0">
                                @endunless
                                @continue
                            @endif
                            <div class="row align-items-start mx-0 px-3 py-3 {{ !$loop->last ? 'border-bottom' : '' }}"
                                 @unless ($depositOnly) data-bmc-release-item @endunless>
                                <div class="{{ $depositOnly ? 'col-md-5' : 'col-md-3' }} px-0 pr-md-3 mb-3 mb-md-0">
                                    <small class="d-md-none text-muted text-uppercase font-weight-bold d-block mb-1" style="font-size: 10px; letter-spacing: .4px;">
                                        Item
                                    </small>
                                    <span class="font-weight-bold" style="font-size: 14px;">{{ $item->item_name }}</span>
                                    @if ($requiresDeposit)
                                        <small class="text-muted d-block">₱{{ number_format($depositRate, 2) }} per item</small>
                                    @else
                                        <small class="text-muted d-block">Requested: {{ $requestedQuantity }}</small>
                                        <small class="text-info d-block">Approved: {{ $approvedQuantity }}</small>
                                        <small class="text-muted d-block">Released: {{ $releasedQuantity }}</small>
                                    @endif
                                </div>

                                <div class="{{ $depositOnly ? 'col-md-4' : 'col-md-3' }} px-0 pr-md-3 mb-3 mb-md-0">
                                    <small class="d-md-none text-muted text-uppercase font-weight-bold d-block mb-1" style="font-size: 10px; letter-spacing: .4px;">
                                        {{ $depositOnly ? 'Quantity' : 'Release quantity' }}
                                    </small>
                                    @if (!$selectQuantities)
                                        <strong>{{ $releaseQuantity }}</strong>
                                        @unless ($depositOnly)
                                            <input type="hidden" name="items[{{ $index }}][released_quantity]" value="{{ $releaseQuantity }}" data-bmc-release-quantity>
                                            <small class="text-muted d-block">₱{{ number_format($depositRate * $releaseQuantity, 2) }} deposit</small>
                                        @endunless
                                    @else
                                    <div
                                        class="bmc-release-stepper"
                                        data-bmc-release-stepper
                                    >
                                        <button
                                            type="button"
                                            class="bmc-release-stepper-button"
                                            data-bmc-release-decrease
                                            aria-label="Decrease release quantity for {{ $item->item_name }}"
                                        >&minus;</button>
                                        <input
                                            type="number"
                                            name="items[{{ $index }}][released_quantity]"
                                            value="{{ $releaseQuantity }}"
                                            min="0"
                                            max="{{ $remainingQuantity }}"
                                            class="bmc-release-stepper-value"
                                            data-bmc-release-quantity
                                            aria-label="Release quantity for {{ $item->item_name }}"
                                            required
                                        >
                                        <button
                                            type="button"
                                            class="bmc-release-stepper-button"
                                            data-bmc-release-increase
                                            aria-label="Increase release quantity for {{ $item->item_name }}"
                                        >&plus;</button>
                                    </div>
                                    <small class="text-muted d-block mt-1">{{ $remainingQuantity }} remaining</small>
                                    @endif
                                </div>

                                @if ($depositOnly)
                                    <div class="col-md-3 px-0 text-md-right">
                                        <small class="d-md-none text-muted">Deposit</small>
                                        <strong>₱{{ number_format($depositRate * $releaseQuantity, 2) }}</strong>
                                    </div>
                                @else
                                <div class="col-md-6 px-0">
                                    <span class="d-md-none text-muted text-uppercase font-weight-bold d-block mb-2" style="font-size: 10px; letter-spacing: .4px;">
                                        Serial Number(s)
                                    </span>
                                    <div
                                        data-bmc-serial-inputs
                                        data-input-name="items[{{ $index }}][serial_numbers]"
                                        data-remarks-name="items[{{ $index }}][mbd_remarks]"
                                        data-input-id-prefix="bmcSerial{{ $borrowing->id }}_{{ $index }}"
                                        data-item-name="{{ $item->item_name }}"
                                    >
                                        @for ($serialIndex = 0; $serialIndex < $releaseQuantity; $serialIndex++)
                                            <div class="{{ $serialIndex + 1 < $releaseQuantity ? 'mb-2' : '' }}" data-bmc-serial-row>
                                                <label
                                                    for="bmcSerial{{ $borrowing->id }}_{{ $index }}_{{ $serialIndex }}"
                                                    class="small text-muted d-block mb-1"
                                                >
                                                    Serial Number {{ $serialIndex + 1 }}
                                                </label>
                                                <input
                                                    type="text"
                                                    id="bmcSerial{{ $borrowing->id }}_{{ $index }}_{{ $serialIndex }}"
                                                    name="items[{{ $index }}][serial_numbers][{{ $serialIndex }}]"
                                                    value="{{ $oldSerialNumbers[$serialIndex] ?? '' }}"
                                                    class="form-control"
                                                    maxlength="150"
                                                    placeholder="Enter serial number"
                                                    aria-label="Serial number {{ $serialIndex + 1 }} for {{ $item->item_name }}"
                                                    data-bmc-serial-input
                                                    required
                                                >
                                                <label
                                                    for="bmcSerial{{ $borrowing->id }}_{{ $index }}_{{ $serialIndex }}_remarks"
                                                    class="small text-muted d-block mt-2 mb-1"
                                                >
                                                    MBD Remarks (optional)
                                                </label>
                                                <textarea
                                                    id="bmcSerial{{ $borrowing->id }}_{{ $index }}_{{ $serialIndex }}_remarks"
                                                    name="items[{{ $index }}][mbd_remarks][{{ $serialIndex }}]"
                                                    class="form-control"
                                                    rows="2"
                                                    maxlength="2000"
                                                    data-bmc-serial-remarks
                                                >{{ is_string($oldMbdRemarks[$serialIndex] ?? null) ? $oldMbdRemarks[$serialIndex] : '' }}</textarea>
                                            </div>
                                        @endfor
                                        @if ($releaseQuantity === 0)
                                            <small class="text-muted" data-bmc-no-serials>
                                                Set a release quantity to enter serial numbers.
                                            </small>
                                        @endif
                                    </div>
                                </div>
                                @endif
                            </div>
                        @empty
                            <div class="p-3 text-center text-muted">
                                No items have an approved quantity available for release.
                            </div>
                        @endforelse
                    </div>

                    @if ($requiresDeposit)
                        <div class="d-flex flex-wrap align-items-center justify-content-between border rounded bg-light p-3 {{ $depositOnly ? '' : 'mb-4' }}">
                            <div>
                                <span class="font-weight-bold d-block">Total Amount Deposit:</span>
                            </div>
                            <strong class="text-primary" style="font-size: 1.15rem;" data-bmc-deposit-total aria-live="polite">
                                ₱{{ number_format($depositTotal, 2) }}
                            </strong>
                        </div>
                        @if ($paymentHistory)
                            <div class="mb-3">
                                @include('for-approval.remarks.bmc_payment_history')
                            </div>
                        @endif
                    @endif

                    @unless ($depositOnly)
                    <div class="card border shadow-xs mb-0">
                        <div class="card-header bg-light py-2 rounded-top">
                            <h6 class="mb-0 font-weight-bold">
                                <i class="fa fa-comment mr-1"></i> Issuance Notes
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5 form-group mb-md-0">
                                    <label class="font-weight-bold small text-uppercase" for="bmc_issuance_notes_type_{{ $borrowing->id }}">Type</label>
                                    <select class="form-control" id="bmc_issuance_notes_type_{{ $borrowing->id }}" data-bmc-issuance-notes-type required>
                                        <option value="" data-detail-placeholder="">-- Select Type --</option>
                                        <option value="Pick Up" data-detail-placeholder="e.g., HO, Plant, Warehouse">Pick Up</option>
                                        <option value="Field location" data-detail-placeholder="e.g., HO, Plant, Warehouse">Field location</option>
                                        <option value="Courier" data-detail-placeholder="e.g., SPX4321, Tracking No. 4123">Courier</option>
                                        <option value="Officer Name" data-detail-placeholder="e.g., Designation - Name">Thru Officer</option>
                                    </select>
                                </div>
                                <div class="col-md-7 form-group mb-0">
                                    <label class="font-weight-bold small text-uppercase" for="bmc_issuance_notes_detail_{{ $borrowing->id }}">Details</label>
                                    <input
                                        type="text"
                                        class="form-control"
                                        id="bmc_issuance_notes_detail_{{ $borrowing->id }}"
                                        data-bmc-issuance-notes-detail
                                        maxlength="2000"
                                        required
                                    >
                                </div>
                            </div>
                            <input type="hidden" name="release_notes" data-bmc-issuance-notes-value>
                        </div>
                    </div>
                    @endunless
                </div>

                <div class="modal-footer d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center px-3">
                    <button type="button" class="btn btn-light border" data-dismiss="modal">
                        {{ $depositOnly && !$needsDepositRequest ? 'Close' : 'Cancel' }}
                    </button>
                    @if ($needsDepositRequest)
                        <form method="POST" action="{{ url('/prepare-bmc-release/' . $borrowing->id) }}"
                              onsubmit="this.querySelector('button').disabled = true; show();">
                            @csrf
                            <button type="submit" class="btn btn-primary px-4">Request Deposit</button>
                        </form>
                    @elseif (!$depositOnly)
                        <button type="submit" class="btn btn-success px-4"
                                @if ($requiresDeposit && $borrowing->payment_method !== 'COD' && !$borrowing->proof_of_transfer) disabled @endif>
                            <i class="ti-package mr-1"></i>
                            Release Items
                        </button>
                    @endif
                </div>
            </div>
        @unless ($depositOnly)
        </form>
        @endunless
    </div>
</div>

@unless ($releaseAssetsLoaded ?? false)
<style>
    .bmc-release-stepper {
        display: grid;
        grid-template-columns: 1fr 1.5fr 1fr;
        width: 134px;
        max-width: 100%;
        overflow: hidden;
        border: 1px solid #aeb8c4;
        border-radius: 9px;
        background: #fff;
    }

    .bmc-release-stepper-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        height: 40px;
        padding: 0;
        border: 0;
        background: #f4f6f8;
        color: #374151;
        font-size: 18px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
    }

    .bmc-release-stepper-button:hover:not(:disabled) {
        background: #e5e9ee;
    }

    .bmc-release-stepper-button:disabled {
        color: #a8afb8;
        cursor: not-allowed;
    }

    .bmc-release-stepper-value {
        width: 100%;
        min-width: 0;
        height: 40px;
        padding: 0 4px;
        border: 0;
        border-right: 1px solid #aeb8c4;
        border-left: 1px solid #aeb8c4;
        border-radius: 0;
        background: #fff;
        color: #1f2937;
        font-size: 16px;
        font-weight: 700;
        line-height: 40px;
        text-align: center;
        appearance: textfield;
    }

    .bmc-release-stepper-value::-webkit-inner-spin-button,
    .bmc-release-stepper-value::-webkit-outer-spin-button {
        margin: 0;
        -webkit-appearance: none;
    }

    .bmc-release-stepper-button:focus,
    .bmc-release-stepper-value:focus {
        position: relative;
        z-index: 1;
        outline: 2px solid #59c2e5;
        outline-offset: -2px;
    }
</style>

<script>
if (typeof window.syncBmcReleaseItem !== 'function') {
    window.syncBmcReleaseItem = function(item) {
        var $item = $(item);
        var $quantityInput = $item.find('[data-bmc-release-quantity]');
        if ($quantityInput.is('[type="hidden"]')) return;
        var minimum = parseInt($quantityInput.attr('min'), 10) || 0;
        var maximum = parseInt($quantityInput.attr('max'), 10) || 0;
        var quantity = parseInt($quantityInput.val(), 10);

        quantity = isNaN(quantity)
            ? minimum
            : Math.max(minimum, Math.min(maximum, quantity));

        $quantityInput.val(quantity);
        $item.find('[data-bmc-release-decrease]')
            .prop('disabled', quantity <= minimum);
        $item.find('[data-bmc-release-increase]')
            .prop('disabled', quantity >= maximum);

        var $container = $item.find('[data-bmc-serial-inputs]');
        var savedValues = $container.find('[data-bmc-serial-input]').map(function() {
            return $(this).val();
        }).get();
        var savedRemarks = $container.find('[data-bmc-serial-remarks]').map(function() {
            return $(this).val();
        }).get();
        var inputName = $container.attr('data-input-name');
        var remarksName = $container.attr('data-remarks-name');
        var inputIdPrefix = $container.attr('data-input-id-prefix');
        var itemName = $container.attr('data-item-name');

        $container.empty();

        if (quantity === 0) {
            $('<small>', {
                class: 'text-muted',
                text: 'Set a release quantity to enter serial numbers.'
            }).attr('data-bmc-no-serials', '').appendTo($container);
            return;
        }

        for (var index = 0; index < quantity; index++) {
            var inputId = inputIdPrefix + '_' + index;
            var $row = $('<div>', {
                class: index + 1 < quantity ? 'mb-2' : ''
            }).attr('data-bmc-serial-row', '');

            $('<label>', {
                for: inputId,
                class: 'small text-muted d-block mb-1',
                text: 'Serial Number ' + (index + 1)
            }).appendTo($row);

            $('<input>', {
                type: 'text',
                id: inputId,
                name: inputName + '[' + index + ']',
                value: savedValues[index] || '',
                class: 'form-control',
                maxlength: 150,
                placeholder: 'Enter serial number',
                'aria-label': 'Serial number ' + (index + 1) + ' for ' + itemName,
                required: true
            }).attr('data-bmc-serial-input', '').appendTo($row);

            var remarksId = inputId + '_remarks';
            $('<label>', {
                for: remarksId,
                class: 'small text-muted d-block mt-2 mb-1',
                text: 'MBD Remarks'
            }).appendTo($row);

            $('<textarea>', {
                id: remarksId,
                name: remarksName + '[' + index + ']',
                class: 'form-control',
                rows: 2,
                maxlength: 2000,
                placeholder: 'e.g condition of the item',
            }).val(savedRemarks[index] || '')
                .attr('data-bmc-serial-remarks', '')
                .appendTo($row);

            $row.appendTo($container);
        }
    };
}

if (typeof window.prepareBmcRelease !== 'function') {
    window.prepareBmcRelease = function(form) {
        var $form = $(form);
        var noteType = $form.find('[data-bmc-issuance-notes-type]').val();
        var noteDetail = $form.find('[data-bmc-issuance-notes-detail]').val().trim();
        var issuanceNotes = noteType
            ? (noteDetail ? noteType + ': ' + noteDetail : noteType)
            : noteDetail;
        var totalReleaseQuantity = 0;
        var invalidSerials = false;

        $form.find('[data-bmc-release-item]').each(function() {
            window.syncBmcReleaseItem(this);

            var $item = $(this);
            var quantity =
                parseInt($item.find('[data-bmc-release-quantity]').val(), 10) || 0;
            var serialNumbers = $item.find('[data-bmc-serial-input]').map(function() {
                return $(this).val().trim();
            }).get();

            totalReleaseQuantity += quantity;

            if (
                serialNumbers.length !== quantity ||
                serialNumbers.some(function(serialNumber) {
                    return serialNumber === '';
                })
            ) {
                invalidSerials = true;
            }
        });

        if (totalReleaseQuantity < 1) {
            Swal.fire(
                'No items selected',
                'Set at least one item quantity to release.',
                'warning'
            );
            return false;
        }

        if (invalidSerials) {
            Swal.fire(
                'Invalid serial numbers',
                'Enter one serial number for each released quantity.',
                'warning'
            );
            return false;
        }

        $form.find('[data-bmc-issuance-notes-value]').val(issuanceNotes);
        form.querySelector('button[type="submit"]').disabled = true;
        show();

        return true;
    };
}

$(function() {
    $('[data-bmc-release-item]').each(function() {
        window.syncBmcReleaseItem(this);
    });
});

$(document)
    .off('click.bmcReleaseDecrease', '[data-bmc-release-decrease]')
    .on('click.bmcReleaseDecrease', '[data-bmc-release-decrease]', function() {
        var $item = $(this).closest('[data-bmc-release-item]');
        var $input = $item.find('[data-bmc-release-quantity]');

        $input.val((parseInt($input.val(), 10) || 0) - 1);
        window.syncBmcReleaseItem($item);
    })
    .off('click.bmcReleaseIncrease', '[data-bmc-release-increase]')
    .on('click.bmcReleaseIncrease', '[data-bmc-release-increase]', function() {
        var $item = $(this).closest('[data-bmc-release-item]');
        var $input = $item.find('[data-bmc-release-quantity]');

        $input.val((parseInt($input.val(), 10) || 0) + 1);
        window.syncBmcReleaseItem($item);
    })
    .off('input.bmcReleaseQuantity change.bmcReleaseQuantity', '[data-bmc-release-quantity]')
    .on('input.bmcReleaseQuantity change.bmcReleaseQuantity', '[data-bmc-release-quantity]', function() {
        window.syncBmcReleaseItem($(this).closest('[data-bmc-release-item]'));
    })
    .off('change.bmcIssuanceNotes', '[data-bmc-issuance-notes-type]')
    .on('change.bmcIssuanceNotes', '[data-bmc-issuance-notes-type]', function() {
        var placeholder =
            $(this).find(':selected').data('detail-placeholder') || '';

        $(this)
            .closest('.row')
            .find('[data-bmc-issuance-notes-detail]')
            .attr('placeholder', placeholder);
    });
</script>
@endunless
