@extends('layouts.header')

@section('content')
<link rel="stylesheet" href="{{ asset('css/employee-pass.css') }}">
<div class="main-panel ep-index ep-approvals">
    <div class="content-wrapper">
        <div class="ep-cards d-block">
            <div class="card ep-summary col-sm-6 col-lg-4 is-active">
                <span class="ep-icon ep-all"><i class="ti-files" aria-hidden="true"></i></span>
                <span><span class="ep-label">For Approval</span><strong>{{ number_format($passes->total()) }}</strong></span>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-3 p-md-4">
                <div class="ep-heading mb-3">
                    <h1 class="card-title mb-0">Employee Pass Approval</h1>
                </div>
                <form class="ep-filters" method="get" action="{{ route('employee-pass-approval.index') }}">
                    <div class="ep-search">
                        <label for="ep-search">Search</label>
                        <input class="form-control form-control-sm" id="ep-search" name="search" type="search"
                               placeholder="Name / ID #" maxlength="255" value="{{ $filters['search'] ?? '' }}">
                    </div>
                    <div>
                        <label for="ep-from">From</label>
                        <input class="form-control form-control-sm" id="ep-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
                    </div>
                    <div>
                        <label for="ep-to">To</label>
                        <input class="form-control form-control-sm" id="ep-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
                    </div>
                    <div class="d-flex ep-filter-actions">
                        <button class="btn btn-primary btn-sm" type="submit" title="Filter" aria-label="Apply filters">
                            <i class="ti-filter" aria-hidden="true"></i>
                        </button>
                        @if ($filters)
                            <a class="btn btn-outline-secondary btn-sm ml-2" title="Clear filters" aria-label="Clear filters"
                               href="{{ route('employee-pass-approval.index') }}">
                                <i class="ti-reload" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>
                </form>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-hover ep-table">
                        <thead>
                            <tr>
                                <th scope="col">Action</th>
                                <th scope="col">Date</th>
                                <th scope="col">Type</th>
                                <th scope="col">Requestor</th>
                                <th scope="col">Destination</th>
                                <th scope="col">Departure</th>
                                <th scope="col">Arrival</th>
                                <th scope="col">Immediate Superior</th>
                                <th scope="col">Human Resource</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($passes as $pass)
                                <tr>
                                    <td class="ep-action">
                                        <button class="btn btn-sm btn-primary"
                                                type="button" data-toggle="modal" data-target="#ep-review-{{ $pass->id }}"
                                                title="View"
                                                aria-label="View">
                                            <i class="ti-eye" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                    <td class="ep-date">{{ date('M j, Y', strtotime($pass->pass_date)) }}</td>
                                    <td><span class="ep-type ep-{{ $pass->personal_or_business }}">{{ ucfirst($pass->personal_or_business) }}</span></td>
                                    <td class="ep-text" data-label="Requestor">
                                        <div>
                                            <strong>{{ $pass->name }}</strong>
                                            <small class="d-block text-muted">{{ $pass->employee_number }} · {{ $pass->department }}</small>
                                        </div>
                                    </td>
                                    <td class="ep-text" data-label="Destination">{{ $pass->location_or_destination }}</td>
                                    <td data-label="Departure">{{ $pass->departure_time ? date('g:i A', strtotime($pass->departure_time)) : '-' }}</td>
                                    <td data-label="Arrival">{{ $pass->arrival_time ? date('g:i A', strtotime($pass->arrival_time)) : '-' }}</td>
                                    @foreach (['Immediate Superior' => filled($pass->is_sig), 'HR' => filled($pass->hr_signature)] as $role => $signed)
                                        <td data-label="{{ $role }}" class="ep-text">
                                            <div>
                                                <span class="ep-type {{ $signed ? 'ep-approved' : 'ep-pending' }}">{{ $signed ? 'Signed' : 'Unsigned' }}</span>
                                                @if ($role === 'Immediate Superior')
                                                    <small class="d-block text-muted mt-1">{{ $pass->immediateSuperior->name ?? '-' }}</small>
                                                @elseif ($signed)
                                                    <small class="d-block text-muted mt-1">{{ $pass->hrApproval->name ?? '-' }}</small>
                                                @endif
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        {{ $filters ? 'No passes match your filters.' : 'No records yet.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($passes->hasPages())
                    <div class="mt-3">{{ $passes->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@foreach ($passes as $pass)
    @include('for-approval.employee_pass.show', ['pass' => $pass])
@endforeach
@endsection

@section('ForApprovalScript')
@if ($passes->isNotEmpty())
    @include('for-approval.employee_pass.signature_pad')
@endif
<script>
    $('.ep-review-form').on('submit', function (event) {
        const button = this.querySelector('button[type="submit"]');
        if (button.disabled) {
            event.preventDefault();
            return;
        }
        button.disabled = true;
        button.textContent = 'Approving…';
    });
</script>
@endsection
