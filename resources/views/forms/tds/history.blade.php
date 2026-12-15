@extends('layouts.header')

@section('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
  .timeline-item {
    border-left: 2px solid #dee2e6;
    padding-left: 20px;
    margin-bottom: 20px;
    position: relative;
  }
  .timeline-item::before {
    content: '';
    width: 12px;
    height: 12px;
    background: #007bff;
    border-radius: 50%;
    position: absolute;
    left: -7px;
    top: 5px;
  }
  .timeline-item.created::before {
    background: #28a745;
  }
  .timeline-item.status_updated::before {
    background: #ffc107;
  }
  .timeline-item.deleted::before {
    background: #dc3545;
  }
</style>
@endsection

@section('css_header')
<style>
  .audit-pagination {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 12px;
    padding-top: 24px;
    text-align: right;
    font-size: .875rem;
  }
  .audit-pagination .pagination {
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 6px;
    max-width: 100%;
    margin: 0;
    padding: 0;
  }
  .audit-pagination .pagination .page-item .page-link {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    min-height: 36px;
    margin: 0;
    padding: 8px 10px;
    border-radius: 6px;
  }

  .audit-table-wrap { container: audit / inline-size; }
  .audit-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    color: #243248;
    font-size: .875rem;
    line-height: 1.45;
  }
  .audit-table th {
    padding: 11px 12px;
    background: #f5f6fa;
    color: #536176;
    text-align: left;
    font-size: .8125rem;
    font-weight: 600;
  }
  .audit-table th:first-child { width: 24%; }
  .audit-table th:nth-child(2) { width: 21%; }
  .audit-table th:nth-child(4) { width: 15%; }
  .audit-table th:nth-child(5) { width: 15%; }
  .audit-table th:last-child { width: 72px; }
  .audit-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #e5e9f0;
    vertical-align: middle;
    overflow-wrap: anywhere;
  }
  .audit-table tbody tr:hover { background: #fafbfe; }
  .audit-table .audit-money { text-align: right; font-variant-numeric: tabular-nums; }
  .audit-table .audit-control { text-align: center; }
  .audit-secondary {
    display: block;
    margin-top: 3px;
    color: #5b6b80;
    font-size: .8rem;
  }
  .audit-action { font-weight: 600; color: #475569; }
  .audit-action-created { color: #087451; }
  .audit-action-updated, .audit-action-status_updated { color: #4443a5; }
  .audit-action-deleted { color: #b23540; }
  .audit-view, #audit-modal .audit-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    flex: none;
    padding: 0;
    border: 1px solid #dce1ed;
    border-radius: 7px;
    background: #fff;
    font-size: 17px;
    color: #46449c;
    cursor: pointer;
  }
  #audit-modal .audit-close { border: 0; font-size: 24px; color: #475569; }
  .audit-view:hover, #audit-modal .audit-close:hover { background: #eeeefb; }
  .audit-view:focus-visible, #audit-modal .audit-close:focus-visible {
    outline: 2px solid #4b49ac;
    outline-offset: 2px;
  }

  #audit-modal .modal-dialog { margin: 1.5rem auto; max-width: min(620px, 96%); }
  #audit-modal .modal-content {
    max-height: calc(100vh - 3rem);
    max-height: calc(100dvh - 3rem);
    color: #243248;
    font-size: .875rem;
    line-height: 1.5;
    border: 0;
    border-radius: 12px;
    overflow-wrap: anywhere;
  }
  #audit-modal .modal-header {
    background: #fff;
    color: inherit;
    padding: 18px 24px;
    align-items: center;
    border-bottom: 1px solid #e1e6ef;
  }
  #audit-modal .modal-title { font-size: 1.125rem; font-weight: 700; }
  #audit-modal .modal-body { padding: 20px 24px 24px; }
  .audit-event { font-size: .9375rem; }
  .audit-event time {
    display: block;
    margin-top: 3px;
    color: #596980;
    font-size: .8125rem;
    font-variant-numeric: tabular-nums;
  }
  #audit-modal .audit-status { margin: 14px 0 0; padding: 0; }
  .audit-status dd { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; }
  .audit-status .audit-previous { color: #596980; font-weight: 400; }
  .audit-status [data-status] {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 5px;
    background: #eef1f6;
    color: #475569;
    font-size: .8125rem;
    font-weight: 700;
  }
  .audit-status [data-status="Decline"] { background: #fcebed; color: #a32f3b; }
  .audit-status [data-status="Interested"] { background: #eaf0ff; color: #334d9d; }
  .audit-status [data-status="For Delivery"] { background: #fff4d8; color: #895406; }
  .audit-status [data-status="Delivered"] { background: #e4f6ed; color: #146443; }
  .audit-status .audit-field { align-items: center; }
  .audit-section {
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #e1e6ef;
  }
  .audit-section h6 { margin: 0 0 10px; font-weight: 700; font-size: .9375rem; }
  .audit-section dl { margin: 0; padding-left: 0; }
  .audit-field { display: flex; gap: 16px; }
  .audit-field + .audit-field { margin-top: 8px; }
  .audit-field dt { flex: 0 0 160px; color: #596980; font-weight: 400; }
  .audit-section dd, .audit-notes div { margin: 0; white-space: pre-line; }
  .audit-field dd { min-width: 0; font-weight: 600; }
  .audit-attachment-link { color: #245bb5; text-decoration: underline; text-underline-offset: 3px; }
  .audit-attachment-link:hover, .audit-attachment-link:focus { color: #173f84; }
  @container audit (max-width: 790px) {
    .audit-table, .audit-table tbody, .audit-table td { display: block; }
    .audit-table thead { position: absolute; clip-path: inset(50%); width: 1px; height: 1px; overflow: hidden; }
    .audit-table tr {
      display: grid;
      grid-template-areas: "record activity view" "user date money";
      grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) minmax(100px, .8fr);
      align-items: center;
      gap: 10px;
      padding: 14px 0;
      border-top: 1px solid #e1e6ef;
    }
    .audit-table td { padding: 0; border: 0; min-width: 0; }
    .audit-record { grid-area: record; }
    .audit-activity { grid-area: activity; }
    .audit-user { grid-area: user; }
    .audit-date { grid-area: date; }
    .audit-money { grid-area: money; }
    .audit-table .audit-control { grid-area: view; text-align: right; }
    .audit-table .audit-empty { grid-column: 1 / -1; }
    .audit-user, .audit-date { font-size: .8125rem; color: #596980; }
    .audit-date .audit-secondary { display: inline; }
  }
  @container audit (max-width: 500px) {
    .audit-table tr {
      grid-template-columns: minmax(0, 1fr) minmax(0, .85fr) 40px;
      grid-template-areas: "record record view" "activity money money" "user date date";
      gap: 6px 10px;
    }
    .audit-date { text-align: right; }
    .audit-view { width: 40px; height: 40px; }
  }
  @media (max-width: 700px) {
    #audit-modal .modal-dialog { margin: .75rem auto; }
    #audit-modal .modal-content { max-height: calc(100dvh - 1.5rem); }
    #audit-modal .modal-header, #audit-modal .modal-body { padding: 16px; }
  }
  @media (max-width: 480px) {
    .audit-field { display: block; }
    .audit-field dt { font-size: .8125rem; }
  }

  .tds-history-tools {
    container: history / inline-size;
    color: #334155;
  }
  .tds-history-tools h4 {
    margin: 0 0 20px;
    color: #182338;
    font-size: 1.2rem;
    font-weight: 700;
  }
  .history-filters, .history-fields, .history-dates {
    display: grid;
    gap: 14px;
    align-items: end;
  }
  .history-fields {
    grid-template-columns: minmax(0, 1fr);
    grid-auto-columns: minmax(0, 1fr);
  }
  .history-fields > div, .history-dates > div { min-width: 0; }
  .tds-history-tools label {
    display: block;
    font-size: .8125rem;
    font-weight: 600;
    margin: 0 0 6px;
  }
  .tds-history-tools .form-control,
  .tds-history-tools .select2-container .select2-selection--single {
    width: 100%;
    min-width: 0;
    height: 42px;
    padding: 0 10px;
    border: 1px solid #cbd3df;
    border-radius: 6px;
    background-color: #fff;
    color: #263449;
    font-size: .875rem;
  }
  .tds-history-tools .form-control::placeholder { color: #64748b; }
  .tds-history-tools .select2-container { display: block; }
  .tds-history-tools .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px;
    padding: 0 20px 0 0;
    color: #263449;
  }
  .tds-history-tools .select2-selection--single .select2-selection__placeholder { color: inherit; }
  .tds-history-tools .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 40px;
    right: 5px;
  }
  .tds-history-tools .form-control:focus,
  .tds-history-tools .select2-container--focus .select2-selection--single {
    border-color: #4b49ac;
    box-shadow: 0 0 0 3px rgba(75, 73, 172, .12);
  }
  .history-dates .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    justify-self: end;
    width: 42px;
    height: 42px;
    padding: 0;
    border-radius: 6px;
    font-size: 18px;
  }
  .history-results, .history-results .entries-control {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .history-results {
    justify-content: end;
    flex-wrap: wrap;
    margin: 20px 0 12px;
    padding-top: 12px;
    border-top: 1px solid #e5e9f0;
    color: #526175;
    font-size: .8125rem;
    font-variant-numeric: tabular-nums;
  }
  .history-results label { margin: 0; }
  .history-results .form-control { width: 76px; height: 34px; }

  @container history (min-width: 340px) {
    .history-dates { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .history-dates .btn { grid-column: 1 / -1; }
  }
  @container history (min-width: 560px) {
    .history-fields { grid-auto-flow: column; grid-template-columns: minmax(0, 1.35fr); }
    .history-dates { grid-template-columns: 1fr 1fr auto; }
    .history-dates .btn { grid-column: auto; }
  }
  @container history (min-width: 1000px) {
    .history-filters { grid-template-columns: minmax(0, 1fr) 440px; }
  }
</style>
@endsection

@section('content')
<div class="main-panel">
  <div class="content-wrapper">
    
    <div class='row'>
      <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
          <div class="card-body">
            <div class="tds-history-tools">
              <h4>
                  Audit Trail 
                  <p><small class="text-muted">track all tds activities</small></p>
              </h4>
              <form method="get" action="{{ route('tds.history') }}" id="filterForm" class="history-filters">
                <div class="history-fields">
                  <div>
                    <label for="history-search">Search</label>
                    <input id="history-search" type="search" name="search" class="form-control"
                           value="{{ request('search') }}" placeholder="Name, business or record type">
                  </div>
                  <div>
                    <label for="history-action">Action type</label>
                    <select id="history-action" class="form-control" name="action">
                      <option value="">All actions</option>
                      @if(!empty($actions) && is_array($actions))
                        @foreach($actions as $action)
                          <option value="{{ $action }}" {{ request('action') == $action ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $action)) }}
                          </option>
                        @endforeach
                      @endif
                    </select>
                  </div>
                  @if(auth()->user()->role == 'Admin')
                    <div>
                      <label for="history-user">TDS</label>
                      <select id="history-user" class="form-control select2-user" name="user_id">
                        <option value="">All users</option>
                        @foreach($users ?? [] as $user)
                          <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                  @endif
                </div>
                <div class="history-dates">
                  <div>
                    <label for="history-from">From date</label>
                    <input id="history-from" type="date" class="form-control" name="from"
                           value="{{ request('from') }}" max="{{ date('Y-m-d') }}">
                  </div>
                  <div>
                    <label for="history-to">To date</label>
                    <input id="history-to" type="date" class="form-control" name="to"
                           value="{{ request('to') }}" max="{{ date('Y-m-d') }}">
                  </div>
                  <button type="submit" class="btn btn-primary" aria-label="Apply filters" title="Apply filters">
                    <i class="ti-filter" aria-hidden="true"></i>
                  </button>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 50) }}">
              </form>

              <div class="history-results">
                <div class="entries-control">
                  <label for="perPageSelect">Rows per page</label>
                  <select id="perPageSelect" class="form-control" onchange="changePerPage(this.value)">
                    @foreach([10, 25, 50, 100, 200] as $size)
                      <option value="{{ $size }}" {{ $logs->perPage() == $size ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            @php
              $attachmentFolders = [
                  'document_attachment' => 'tds_documents',
                  'business_image' => 'tds_images',
                  'proof_of_payment' => 'tds_payments',
                  'upload_docs' => 'tds_payments',
              ];
            @endphp
            <div class="audit-table-wrap">
              <table class="audit-table" aria-label="TDS audit trail">
                <thead>
                  <tr>
                    <th scope="col">Record</th>
                    <th scope="col">Activity</th>
                    <th scope="col">User</th>
                    <th scope="col">Date &amp; time</th>
                    <th scope="col" class="audit-money">Amount</th>
                    <th scope="col" class="audit-control">View</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($logs as $log)
                    @php
                      $isTds = $log->record_type === 'tds';
                      $isTarget = $log->record_type === 'sales_target';
                      $isStatusChange = $isTds && $log->action === 'status_updated';
                      $recordLabel = $isTds ? 'TDS' : ucwords(str_replace('_', ' ', $log->record_type));
                      $actionLabel = $log->action === 'status_updated'
                          ? 'Status changed' : ucwords(str_replace('_', ' ', $log->action));
                      $actor = $log->user->name ?? 'System';
                      $details = $log->details ?? [];
                      // Some entries still contain JSON strings or plain text after the model cast.
                      if (is_string($details)) {
                          $decoded = json_decode($details, true);
                          if (is_array($decoded)) {
                              $details = $decoded;
                          }
                      }
                      if (!is_array($details)) {
                          $details = is_scalar($details) && filled($details) ? ['description' => $details] : [];
                      }

                      $groups = [];
                      $eventKeys = [];
                      $notesKey = null;
                      $subject = null;
                      $amount = null;
                      $optional = ['lead_reference', 'fb_name', 'supplier_name', 'delivery_date', 'document_attachment', 'date_started', 'type'];

                      if ($isTds) {
                          $eventKeys = $isStatusChange ? ['old_status', 'new_status'] : ['status'];
                          $notesKey = 'additional_notes';
                          $groups = [
                              'Customer & location' => [
                                  'customer_name' => 'Customer', 'business_name' => 'Business',
                                  'awarded_area' => 'Awarded area', 'location' => 'Location',
                              ],
                              'Package & program' => [
                                  'package_type' => 'Package type', 'purchase_amount' => 'Purchase amount',
                                  'program_type' => 'Program type', 'program_area' => 'Program area',
                                  'timeline' => 'Target timeline',
                              ],
                              'Lead details' => [
                                  'lead_generator' => 'Lead generator', 'lead_reference' => 'Reference number',
                                  'fb_name' => 'FB name',
                              ],
                              'Delivery & documents' => [
                                  'supplier_name' => 'Supplier name', 'delivery_date' => 'Delivery date',
                                  'document_attachment' => 'Document attachment',
                              ],
                          ];
                          $statusLabel = $log->action === 'created' ? 'Initial status' : 'Status';
                          if (!$isStatusChange && !array_key_exists('status', $details) && $log->tds) {
                              $details['status'] = $log->tds->status;
                              $statusLabel = 'Latest status';
                          }
                      } elseif ($isTarget) {
                          $notesKey = 'notes';
                          $groups = [
                              'Sales target' => [
                                  'employee' => 'Employee', 'month' => 'Month', 'target_amount' => 'Target amount',
                                  'type' => 'Target type', 'date_started' => 'Start date',
                              ],
                          ];
                      }

                      // Preserve logged values, including null and zero. Only supplement absent keys.
                      $knownKeys = $eventKeys;
                      if ($notesKey) {
                          $knownKeys[] = $notesKey;
                      }
                      foreach ($groups as $labels) {
                          $knownKeys = array_merge($knownKeys, array_keys($labels));
                      }
                      if ($isTds) {
                          if ($log->tds) {
                              foreach (array_diff($knownKeys, $eventKeys) as $key) {
                                  if (!array_key_exists($key, $details)) {
                                      $details[$key] = $log->tds->{$key};
                                  }
                              }
                          }
                          if (($details['lead_generator'] ?? null) === 'Packworks') {
                              $groups['Lead details']['fb_name'] = 'Store name';
                          }
                          $subject = $details['customer_name'] ?? null;
                          $amount = $details['purchase_amount'] ?? null;
                      } elseif ($isTarget) {
                          $subject = $details['employee'] ?? null;
                          $amount = $details['target_amount'] ?? null;
                      }

                      foreach (array_diff_key($details, array_flip($knownKeys)) as $key => $value) {
                          if (!is_array($value)) {
                              $group = $isTds && $key === 'proof_of_payment' ? 'Delivery & documents' : 'Other details';
                              $groups[$group][$key] = ucwords(str_replace('_', ' ', $key));
                          }
                      }

                      $sections = [];
                      $attachments = [];
                      foreach ($groups as $group => $labels) {
                          foreach ($labels as $key => $label) {
                              $value = $details[$key] ?? null;
                              if (blank($value) && in_array($key, $optional)) {
                                  continue;
                              }
                              if ($isTds && isset($attachmentFolders[$key]) && is_string($value)
                                  && preg_match('/\A[^\/\\\\\x00-\x1f]+\.(?:jpe?g|png|webp|gif|pdf|docx?)\z/i', $value)) {
                                  $attachments[$key] = [
                                      'url' => asset('uploads/' . $attachmentFolders[$key] . '/' . rawurlencode($value)),
                                      'download' => in_array(strtolower(pathinfo($value, PATHINFO_EXTENSION)), ['doc', 'docx']),
                                  ];
                              }
                              if (is_numeric($value) && in_array($key, ['purchase_amount', 'target_amount'])) {
                                  $value = '₱' . number_format($value, 2);
                              } elseif (filled($value) && in_array($key, ['timeline', 'delivery_date', 'date_started', 'month'])) {
                                  $timestamp = strtotime((string) $value);
                                  if ($timestamp !== false) {
                                      $value = date($key === 'month' ? 'F Y' : 'M d, Y', $timestamp);
                                  }
                              }
                              $sections[$group][$key] = filled($value) ? $value : '-';
                          }
                      }
                    @endphp
                    <tr>
                      <td class="audit-record">
                        <strong>{{ filled($subject) ? $subject : $recordLabel }}</strong>
                        <span class="audit-secondary">{{ $log->record_identifier ?: $recordLabel }}</span>
                      </td>
                      <td class="audit-activity">
                        <span class="audit-action audit-action-{{ $log->action }}">{{ $actionLabel }}</span>
                        @if($isStatusChange)
                          <span class="audit-secondary">{{ $details['old_status'] ?? '-' }} &rarr; {{ $details['new_status'] ?? '-' }}</span>
                        @endif
                      </td>
                      <td class="audit-user">{{ $actor }}</td>
                      <td class="audit-date">
                        <time datetime="{{ $log->created_at->toIso8601String() }}">
                          {{ $log->created_at->format('M d, Y') }}
                          <span class="audit-secondary">{{ $log->created_at->format('h:i A') }}</span>
                        </time>
                      </td>
                      <td class="audit-money">{{ is_numeric($amount) ? '₱' . number_format($amount, 2) : (filled($amount) ? $amount : '-') }}</td>
                      <td class="audit-control">
                        <button type="button" class="audit-view" data-toggle="modal" data-target="#audit-modal"
                                aria-label="View {{ $actionLabel }} details for {{ $log->record_identifier ?: $recordLabel }}"
                                title="View details" aria-haspopup="dialog">
                          <i class="ti-eye" aria-hidden="true"></i>
                        </button>
                        <template>
                          <div class="modal-header">
                            <div>
                              <h5 id="audit-modal-title" class="modal-title">Activity Details</h5>
                              @if($log->record_identifier)
                                <span class="audit-secondary">{{ $log->record_identifier }}</span>
                              @endif
                            </div>
                            <button type="button" class="audit-close" data-dismiss="modal" aria-label="Close">&times;</button>
                          </div>
                          <div class="modal-body">
                            <div class="audit-event">
                              {{ $actionLabel }} by <strong>{{ $actor }}</strong>
                              <time datetime="{{ $log->created_at->toIso8601String() }}">
                                {{ $log->created_at->format('M d, Y') }} at {{ $log->created_at->format('h:i A') }}
                              </time>
                            </div>
                            @if($isTds)
                              @php
                                $eventStatus = $details[$isStatusChange ? 'new_status' : 'status'] ?? null;
                              @endphp
                              <dl class="audit-status">
                                <div class="audit-field">
                                  <dt>{{ $isStatusChange ? 'Status' : $statusLabel }}</dt>
                                  <dd>
                                    @if($isStatusChange)
                                      <span class="audit-previous"><span class="sr-only">Previous status </span>{{ $details['old_status'] ?? '-' }}</span>
                                      <span aria-hidden="true">&rarr;</span>
                                      <span class="sr-only">New status </span>
                                    @endif
                                    @if(filled($eventStatus))
                                      <span data-status="{{ $eventStatus }}">{{ $eventStatus }}</span>
                                    @else
                                      -
                                    @endif
                                  </dd>
                                </div>
                              </dl>
                            @endif
                            <div class="audit-sections">
                              @foreach($sections as $heading => $fields)
                                <section class="audit-section">
                                  <h6>{{ $heading }}</h6>
                                  <dl>
                                    @foreach($fields as $key => $value)
                                      <div class="audit-field">
                                        <dt>{{ $groups[$heading][$key] }}</dt>
                                        @if(isset($attachments[$key]))
                                          <dd><a class="audit-attachment-link" href="{{ $attachments[$key]['url'] }}"
                                                 @if($attachments[$key]['download'])
                                                   download title="Download attachment"
                                                 @else
                                                   target="_blank" rel="noopener noreferrer" title="View attachment in a new tab"
                                                 @endif
                                              >{{ $value }} <i class="{{ $attachments[$key]['download'] ? 'ti-download' : 'ti-new-window' }}" aria-hidden="true"></i></a></dd>
                                        @else
                                          <dd>{{ $value }}</dd>
                                        @endif
                                      </div>
                                    @endforeach
                                  </dl>
                                </section>
                              @endforeach
                              @if($notesKey)
                                <section class="audit-section audit-notes">
                                  <h6>{{ $isTds ? 'Additional notes' : 'Notes' }}</h6>
                                  <div>{{ filled($details[$notesKey] ?? null) ? $details[$notesKey] : '-' }}</div>
                                </section>
                              @endif
                              @if(!$details || !$sections)
                                <span class="text-muted mt-3">No additional details available</span>
                              @endif
                            </div>
                          </div>
                        </template>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="audit-empty text-center py-4 text-muted">No activity logs found</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="audit-pagination">
              <div class="text-muted">
                Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} entries
              </div>
              {{ $logs->appends(request()->query())->links() }}
            </div>

          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<div id="audit-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="audit-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content"></div>
  </div>
</div>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
// Reuse one dialog for the whole page, including large result sets.
$('#audit-modal').on('show.bs.modal', function (event) {
  const details = event.relatedTarget.closest('td').querySelector('template');
  this.querySelector('.modal-content').replaceChildren(details.content.cloneNode(true));
});

$(document).ready(function() {
  $('.select2-user').select2({
    placeholder: 'All users',
    allowClear: true,
    width: '100%'
  });
});

function changePerPage(value) {
  const form = document.getElementById('filterForm');
  const input = form.querySelector('input[name="per_page"]');
  input.value = value;
  form.submit();
}
</script>
@endsection
