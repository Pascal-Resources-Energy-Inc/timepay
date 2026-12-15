@extends('layouts.header')

@section('css_header')
<style>
  .mta-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
  }

  .mta-summary-card {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 85px;
    padding: 16px;
    background: #fff;
    border: 1px solid #e7ebf1;
    border-radius: 14px;
    box-shadow: 0 3px 10px rgba(30, 41, 59, 0.06);
    transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
  }

  .mta-summary-card:hover {
    text-decoration: none;
    border-color: #cbd5e1;
    box-shadow: 0 8px 18px rgba(30, 41, 59, 0.1);
    transform: translateY(-2px);
  }

  .mta-summary-card:focus-visible {
    border-color: #6477d8;
    box-shadow: 0 0 0 2px rgba(100, 119, 216, 0.14), 0 8px 18px rgba(30, 41, 59, 0.09);
  }

  .mta-summary-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 40px;
    height: 40px;
    border-radius: 10px;
    font-size: 18px;
  }

  .mta-icon-pending { background: #fff3cd; color: #a16207; }
  .mta-icon-approved { background: #dcfce7; color: #15803d; }
  .mta-icon-declined { background: #fee2e2; color: #b91c1c; }
  .mta-icon-cancelled { background: #e2e8f0; color: #475569; }

  .mta-summary-card dl {
    min-width: 0;
    margin: 0;
  }

  .mta-summary-card dt {
    color: #526987;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.045em;
    line-height: 1.25;
    text-transform: uppercase;
  }

  .mta-summary-card dd {
    margin: 5px 0 0;
    color: #0f172a;
    font-size: 1.2rem;
    font-weight: 700;
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
  }

  .mta-heading,
  .mta-table-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
  }

  .mta-filters {
    display: grid;
    grid-template-columns: 2fr repeat(4, minmax(0, 1fr));
    align-items: end;
    gap: 16px;
  }

  .mta-filters .form-group { min-width: 0; margin-bottom: 0; }
  .mta-filters select.form-control { color: #343a40; }
  .mta-filters input[type="date"] { min-width: 0; }
  .mta-filters input::placeholder { color: #65758b; }

  #mta-table thead th {
    background-color: #e6e6e6;
    color: #666;
    white-space: normal;
    line-height: 1.35;
    vertical-align: middle;
  }

  #mta-table thead th:not(.sorting_disabled) { padding-right: 20px; }

  #mta-table thead th::before,
  #mta-table thead th::after {
    top: 50%;
    right: 5px;
    bottom: auto;
    line-height: 1;
  }

  #mta-table thead th:not(.sorting_disabled)::before { content: "\e648"; transform: translateY(-100%); }
  #mta-table thead th:not(.sorting_disabled)::after { content: "\e64b"; }

  #mta-table .mta-name {
    min-width: 6rem;
    white-space: normal;
    line-height: 1.35;
  }

  .mta-actions {
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }

  .mta-actions .btn.btn-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
  }

  .mta-table-footer { margin-top: 12px; }
  .mta-table-footer .pagination { flex-wrap: wrap; }
  #mta-table_info { padding-top: 0; margin-bottom: 0; }

  @media (max-width: 1399.98px) {
    #mta-table th, #mta-table td { font-size: 0.8125rem; }
    #mta-table thead th:not(.sorting_disabled) { padding-right: 17px; }
    #mta-table .mta-name { min-width: 5rem; }
    #mta-table .badge { max-width: 88px; white-space: normal; line-height: 1.2; }
    .mta-actions .btn.btn-icon { width: 32px; height: 32px; }
  }

  @media (max-width: 1279.98px) {
    .mta-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mta-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mta-filters .btn { grid-column: 1 / -1; }
  }

  @media (max-width: 575.98px) {
    .mta-summary { grid-template-columns: 1fr; gap: 10px; }
    .mta-summary-card { min-height: auto; padding: 12px 16px; }
    .mta-heading .btn { width: 100%; justify-content: center; }
    .mta-filters { grid-template-columns: 1fr; gap: 12px; }
    .mta-table-footer { justify-content: center; }
    #mta-table .dataTables_empty { text-align: left; }
  }
</style>
@endsection

@section('content')
@php
  $mtaStatuses = [
      'Pending' => 'ti-time',
      'Approved' => 'ti-check',
      'Declined' => 'ti-close',
      'Cancelled' => 'ti-na',
  ];
  $statusCounts = $mtas_all->groupBy('status')->map->count();
@endphp
<div class="main-panel">
  <div class="content-wrapper">
    <nav class="mta-summary grid-margin" aria-label="All-time MTA totals by status">
      @foreach ($mtaStatuses as $label => $icon)
        <a href="{{ request()->fullUrlWithQuery(['status' => $label]) }}" class="mta-summary-card"
           @if ($status === $label) aria-current="page" @endif>
          <span class="mta-summary-icon mta-icon-{{ strtolower($label) }}" aria-hidden="true"><i class="{{ $icon }}"></i></span>
          <dl>
            <dt>{{ $label }}</dt>
            <dd id="mta-count-{{ $label }}">{{ $statusCounts[$label] ?? 0 }}</dd>
          </dl>
        </a>
      @endforeach
    </nav>

    <div class="row">
      <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
          <div class="card-body">
            <div class="mta-heading mb-4">
              <h4 class="card-title mb-0">Monetized Transportation Allowance</h4>
              <button type="button" class="d-flex align-items-center btn btn-outline-info btn-sm" data-toggle="modal" data-target="#mtac">
                <i class="ti-plus mr-1" aria-hidden="true"></i> New Request
              </button>
            </div>

            <form method="get" class="mta-filters mb-4" onsubmit="show()">
              <div class="form-group">
                <label class="mb-1" for="mta-search">Search</label>
                <input type="search" id="mta-search" name="search" class="form-control form-control-sm"
                       value="{{ is_string(request('search')) ? request('search') : '' }}"
                       placeholder="Search invoice, location, approver..." aria-controls="mta-table">
              </div>
              <div class="form-group">
                <label class="mb-1" for="mta-status">Status</label>
                <select id="mta-status" name="status" class="form-control form-control-sm" required>
                  @foreach ($mtaStatuses as $label => $icon)
                    <option value="{{ $label }}" @if ($status === $label) selected @endif>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="form-group">
                <label class="mb-1" for="mta-from">From</label>
                <input type="date" id="mta-from" name="from" value="{{ $from }}" class="form-control form-control-sm"
                       max="{{ date('Y-m-d') }}" onchange="this.form.elements.to.min = this.value" required>
              </div>
              <div class="form-group">
                <label class="mb-1" for="mta-to">To</label>
                <input type="date" id="mta-to" name="to" value="{{ $to }}" min="{{ $from }}" class="form-control form-control-sm" required>
              </div>
              <button type="submit" class="form-control form-control-sm btn btn-primary btn-sm">Filter</button>
            </form>

            <table id="mta-table" class="table table-hover table-bordered w-100" aria-label="Monetized transportation allowance requests">
              <thead>
                <tr>
                  <th scope="col" class="text-center">Action</th>
                  <th scope="col">Transaction Date</th>
                  <th scope="col">Work Location</th>
                  <th scope="col">Liters Loaded</th>
                  <th scope="col">Petron&nbsp;Price per&nbsp;Liter</th>
                  <th scope="col">MTA Amount</th>
                  <th scope="col">Sales&nbsp;Invoice Number</th>
                  <th scope="col">Approver</th>
                  <th scope="col">Status</th>
                  <th scope="col">Payment Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($mtas as $mta)
                  <tr>
                    <td id="tdActionId{{ $mta->id }}" data-id="{{ $mta->id }}" class="text-center">
                      <div class="mta-actions">
                        @if ($mta->status == 'Pending' && $mta->level == 0)
                          <button type="button" id="edit{{ $mta->id }}" class="btn btn-warning btn-rounded btn-icon"
                                  data-target="#edit_mta{{ $mta->id }}" data-toggle="modal" title="Edit" aria-label="Edit request">
                            <i class="ti-pencil" aria-hidden="true"></i>
                          </button>
                        @endif
                        @if ($mta->status == 'Pending' && $mta->level >= 0)
                          <button type="button" id="cancel{{ $mta->id }}" data-id="{{ $mta->id }}" onclick="cancelMTA({{ $mta->id }})"
                                  class="btn btn-danger btn-rounded btn-icon" title="Cancel" aria-label="Cancel request">
                            <i class="fa fa-ban" aria-hidden="true"></i>
                          </button>
                        @endif
                        <button type="button" id="view{{ $mta->id }}" class="btn btn-info btn-rounded btn-icon"
                                data-target="#view_mta{{ $mta->id }}" data-toggle="modal" title="View" aria-label="View request">
                          <i class="ti-eye" aria-hidden="true"></i>
                        </button>
                      </div>
                    </td>
                    <td data-order="{{ $mta->mta_date }}">{{ date('M. d, Y', strtotime($mta->mta_date)) }}</td>
                    <td class="mta-name">{{ $mta->work_location }}</td>
                    <td>{{ $mta->liters_loaded }}</td>
                    <td>{{ $mta->petron_price }}</td>
                    <td>{{ $mta->mta_amount }}</td>
                    <td>{{ $mta->sales_invoice_number }}</td>
                    <td class="mta-name">{{ $mta->approverMta->user->name ?? 'N/A' }}</td>
                    <td id="tdStatus{{ $mta->id }}">
                      @if ($mta->status == 'Pending')
                        <span class="badge badge-warning">{{ $mta->status }}</span>
                      @elseif ($mta->status == 'Approved')
                        <span class="badge badge-success">{{ $mta->status }}</span>
                      @elseif ($mta->status == 'Declined' || $mta->status == 'Cancelled')
                        <span class="badge badge-danger">{{ $mta->status }}</span>
                      @endif
                    </td>
                    <td>
                      @if ($mta->payment_status == 'For Processing')
                        <span class="badge badge-info">{{ $mta->payment_status }}</span>
                      @elseif ($mta->payment_status == 'Processed')
                        <span class="badge badge-success">{{ $mta->payment_status }}</span>
                      @elseif ($mta->payment_status == 'Disapproved')
                        <span class="badge badge-danger">{{ $mta->payment_status }}</span>
                      @else
                        <span class="badge badge-warning">Awaiting Process</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div id="mta-modals">
  @foreach ($mtas as $mta)
    @include('forms.mta.edit')
    @include('forms.mta.view_mta')
  @endforeach
  @include('forms.mta.apply_mta')
</div>
@include('forms.mta.modal_assets')
@endsection

@section('mtaScript')
<script>
$(function () {
    const search = $('#mta-search');
    const table = $('#mta-table').DataTable({
        dom: '<"table-responsive"t><"mta-table-footer"ip>',
        autoWidth: false,
        order: [],
        columnDefs: [{ targets: 0, orderable: false, searchable: false }],
        search: { search: search.val() },
        language: { emptyTable: 'No records found.' }
    });

    search.on('input', function () {
        table.search(this.value).draw();
    });
});

function cancelMTA(id) {

    Swal.fire({
        title: "Are you sure?",
        text: "You want to cancel this Monetized Transportation Allowance?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, cancel it!",
        cancelButtonText: "No"
    }).then((result) => {

        if (result.isConfirmed) {

            $("#loader").show();

            $.ajax({
                url: "/disable-mta/" + id,
                type: "GET",
                success: function() {

                    $("#loader").hide();

                    Swal.fire(
                        "Cancelled!",
                        "Monetized Transportation Allowance has been cancelled.",
                        "success"
                    );

                    $("#tdStatus" + id).html("<span class='badge badge-danger'>Cancelled</span>");
                    $("#mta-count-Pending").text((_, count) => Number(count) - 1);
                    $("#mta-count-Cancelled").text((_, count) => Number(count) + 1);
                    $("#edit" + id).remove();
                    $("#cancel" + id).remove();
                    $("#mta-table").DataTable().row($("#tdStatus" + id).closest("tr")).invalidate("dom");
                },
                error: function() {
                    $("#loader").hide();

                    Swal.fire(
                        "Error!",
                        "Something went wrong.",
                        "error"
                    );
                }
            });

        }
    });
}
</script>
@endsection
