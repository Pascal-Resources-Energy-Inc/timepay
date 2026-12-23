@extends('layouts.header')

@section('content')
<link rel="stylesheet" href="{{ asset('css/employee-pass.css') }}">
<div class="main-panel ep-index">
    <div class="content-wrapper">
        <div class="ep-cards d-block">
            <a class="card ep-summary col-sm-6 col-lg-4 {{ isset($filters['type']) ? '' : 'is-active' }}"
               href="{{ route('employee-pass.index', array_except($filters, 'type')) }}">
                <span class="ep-icon ep-all"><i class="ti-files" aria-hidden="true"></i></span>
                <span><span class="ep-label">All Submission</span><strong>{{ number_format($counts->sum()) }}</strong></span>
            </a>
        </div>

        <div class="card">
            <div class="card-body p-3 p-md-4">
                <div class="ep-heading mb-4">
                    <h1 class="card-title mb-0">Employee Pass</h1>
                    <a href="{{ route('employee-pass.create') }}" class="d-flex justify-content-center align-items-center btn btn-outline-info btn-sm">
                        <i class="ti-plus mr-2" aria-hidden="true"></i>
                        <span style="margin-top: 2px;">New Request</span>
                    </a>
                </div>

                <form method="get" action="{{ route('employee-pass.index') }}" class="ep-filters">
                    @if (isset($filters['type']))
                        <input type="hidden" name="type" value="{{ $filters['type'] }}">
                    @endif
                    <div class="ep-search">
                        <label for="ep-search">Search</label>
                        <input class="form-control form-control-sm" id="ep-search" type="search" name="search"
                               value="{{ $filters['search'] ?? '' }}"  maxlength="255">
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
                        <button type="submit" class="btn btn-primary btn-sm" title="Filter" aria-label="Apply filters"><i class="ti-filter"></i></button>
                        @if ($filters)
                            <a href="{{ route('employee-pass.index') }}" class="btn btn-outline-secondary btn-sm ml-2" aria-label="Clear filters" title="Clear filters"><i class="ti-reload"></i></a>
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
                                <th scope="col">Location/Destination</th>
                                <th scope="col">Purpose</th>
                                <th scope="col">Departure</th>
                                <th scope="col">Arrival</th>
                                <th scope="col">Immediate Superior</th>
                                <th scope="col">Human Resource</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($passes as $pass)
                                <tr>
                                    <td class="ep-action text-nowrap">
                                        <button type="button" class="btn btn-info btn-rounded btn-icon" data-toggle="modal"
                                                data-target="#ep-pass-{{ $pass->id }}" title="View pass"
                                                aria-label="View pass for {{ $pass->pass_date }} to {{ $pass->location_or_destination }}">
                                            <i class="ti-eye" aria-hidden="true"></i>
                                        </button>
                                        @if (is_null($pass->cancelled_at) && is_null($pass->disapproved_stage) && is_null($pass->is_sig)
                                             && is_null($pass->hr_approval) && is_null($pass->hr_signature))
                                            <a href="{{ route('employee-pass.edit', $pass->id) }}" class="btn btn-warning btn-rounded btn-icon ml-1"
                                               title="Edit pass" aria-label="Edit pass for {{ $pass->pass_date }} to {{ $pass->location_or_destination }}">
                                                <i class="ti-pencil-alt" aria-hidden="true"></i>
                                            </a>
                                            <form class="d-inline" method="post" action="{{ route('employee-pass.cancel', $pass->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="button" class="btn btn-danger btn-rounded btn-icon ml-1 ep-cancel-request"
                                                        data-pass="{{ date('M j, Y', strtotime($pass->pass_date)) }} to {{ $pass->location_or_destination }}"
                                                        title="Cancel pass" aria-haspopup="dialog"
                                                        aria-label="Cancel pass for {{ $pass->pass_date }} to {{ $pass->location_or_destination }}">
                                                    <i class="fa fa-ban" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                    <td class="ep-date">{{ date('M j, Y', strtotime($pass->pass_date)) }}</td>
                                    <td><span class="ep-type ep-{{ $pass->personal_or_business }}">{{ ucfirst($pass->personal_or_business) ?: '-' }}</span></td>
                                    <td class="ep-text" data-label="Destination">{{ $pass->location_or_destination }}</td>
                                    <td class="ep-text" data-label="Purpose"><span class="ep-excerpt">{{ $pass->purpose }}</span></td>
                                    <td data-label="Departure">{{ $pass->departure_time ? date('g:i A', strtotime($pass->departure_time)) : '-' }}</td>
                                    <td data-label="Arrival">{{ $pass->arrival_time ? date('g:i A', strtotime($pass->arrival_time)) : '-' }}</td>
                                    @include('forms.employee_pass.approval_status')
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        No records yet.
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
    @include('forms.employee_pass.show', ['pass' => $pass])
@endforeach
@endsection

@section('js')
<script>
    $('.ep-cancel-request').on('click', function () {
        Swal.fire({
            title: 'Cancel this employee pass?',
            icon: 'warning',
            showCancelButton: true,
            cancelButtonText: 'Keep',
            confirmButtonText: 'Yes, cancel',
            confirmButtonColor: '#dc3545',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (!result.isConfirmed || this.disabled) return;
            this.disabled = true;
            this.form.submit();
        });
    });
</script>
@endsection
