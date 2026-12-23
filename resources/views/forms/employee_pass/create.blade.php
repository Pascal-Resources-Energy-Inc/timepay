@extends('layouts.header')

@php
    $updating = isset($pass);
@endphp

@section('content')
<link rel="stylesheet" href="{{ asset('css/employee-pass.css') }}">
<div class="main-panel ep-create">
    <div class="content-wrapper">
        <div class="card mx-auto">
            <div class="card-body p-3 p-md-4">
                <div class="ep-heading">
                    <h1 class="card-title mb-0">{{ $updating ? 'Edit Employee Pass' : 'New Employee Pass' }}</h1>
                    <a href="{{ route('employee-pass.index') }}" class="btn btn-outline border btn-sm">
                       Back
                    </a>
                </div>
                @if ($errors->any())
                    <div class="alert alert-danger mt-3" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                <form action="{{ $updating ? route('employee-pass.update', $pass->id) : route('employee-pass.store') }}" method="post" id="ep-form">
                    @csrf
                    @if ($updating)
                        @method('PUT')
                    @else
                        <input type="hidden" name="signature">
                    @endif
                    @include('forms.employee_pass.pass', ['editing' => true])

                    <div class="ep-actions">
                        <button type="submit" class="btn btn-primary btn-sm" {{ !$updating && !$savedSignature ? 'disabled' : '' }}>
                            {{ $updating ? 'Save Changes' : 'Submit Request' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
@if (!$updating)
    @include('for-approval.employee_pass.signature_pad')
@endif
<script>
    (function () {
        const form = document.getElementById('ep-form');
        const submit = form.querySelector('[type="submit"]');
        const submitLabel = submit.textContent.trim();
        const updating = @json($updating);
        const departure = form.elements.departure_time;
        const arrival = form.elements.arrival_time;

        function updateArrivalMin() {
            arrival.min = departure.value;
        }
        departure.addEventListener('input', updateArrivalMin);
        updateArrivalMin();

        form.addEventListener('submit', function (event) {
            if (submit.disabled) return event.preventDefault();
            submit.disabled = true;
            submit.textContent = updating ? 'Saving...' : 'Submitting...';
        });
        window.addEventListener('pageshow', function () {
            submit.disabled = !updating && !form.querySelector('.ep-sign-here img:not([hidden])');
            submit.textContent = submitLabel;
        });

        // Print text instead of native date/time controls and scrollable textareas.
        window.addEventListener('beforeprint', function () {
            form.querySelectorAll('[data-print-field]').forEach(function (output) {
                const input = form.elements[output.dataset.printField];
                let value = input.value;
                if (value && input.type === 'date') {
                    value = new Date(value + 'T00:00:00').toLocaleDateString('en-US', {
                        month: 'long', day: 'numeric', year: 'numeric'
                    }).replace(',', '');
                } else if (value && input.type === 'time') {
                    value = new Date('2000-01-01T' + value).toLocaleTimeString('en-US', {
                        hour: 'numeric', minute: '2-digit'
                    });
                }
                output.textContent = value;
            });
        });
    })();
</script>
@endsection
