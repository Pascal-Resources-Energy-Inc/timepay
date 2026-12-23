@php
    $creating = !isset($pass);
    $passName = $creating ? $user->name : $pass->name;
    $passType = $editing ? old('personal_or_business', $pass->personal_or_business ?? null) : $pass->personal_or_business;
@endphp
<article class="ep-paper">
    <div class="ep-frame">
        <div class="ep-letterhead">
            <img src="{{ asset('images/PASCAL_RESOURCES_ENERGY_INC.png') }}" alt="Pascal Resources Energy, Inc.">
            <strong>EMPLOYEE PASS</strong>
        </div>
        @if (!$editing && $pass->cancelled_at)
            <div class="ep-decision ep-cancelled">
                <strong>Cancelled by requestor</strong> on {{ date('M j, Y, g:i A', strtotime($pass->cancelled_at)) }}
            </div>
        @elseif (!$editing && $pass->disapproved_stage)
            <div class="ep-decision ep-disapproved">
                <strong>Disapproved by {{ $pass->disapprovedBy->name ?? '-' }}</strong>
                ({{ $pass->disapproved_stage === 'hr' ? 'HR' : 'Immediate Superior' }})
                @if ($pass->disapproved_at)
                    on {{ date('M j, Y, g:i A', strtotime($pass->disapproved_at)) }}
                @endif
                @if (filled($pass->disapproval_reason))
                    <div class="ep-reason">{{ $pass->disapproval_reason }}</div>
                @endif
            </div>
        @endif

        <div class="ep-pair ep-identity">
            <div>
                <div class="ep-line">
                    <span>ID #:</span>
                    <span class="ep-rule">{{ $creating ? ($user->employee->employee_number ?? '') : $pass->employee_number }}</span>
                </div>
                <div class="ep-line">
                    <span>Name:</span>
                    <span class="ep-rule ep-name">{{ $passName }}</span>
                </div>
            </div>
            <div>
                <div class="ep-line">
                    @if ($editing)
                        <label for="ep-date">Date:</label>
                        <div class="ep-rule">
                            <input id="ep-date" type="date" name="pass_date"
                                   @if ($creating || $pass->pass_date >= date('Y-m-d')) min="{{ date('Y-m-d') }}" @endif
                                   value="{{ old('pass_date', $pass->pass_date ?? date('Y-m-d')) }}" required>
                            <span data-print-field="pass_date"></span>
                        </div>
                    @else
                        <span>Date:</span>
                        <span class="ep-rule">{{ date('F j, Y', strtotime($pass->pass_date)) }}</span>
                    @endif
                </div>
                <div class="ep-line">
                    <span>Department:</span>
                    <span class="ep-rule">{{ $creating ? ($user->employee->department->name ?? '') : $pass->department }}</span>
                </div>
                <div class="ep-line">
                    <span>Designation:</span>
                    <span class="ep-rule">{{ $creating ? ($user->employee->position ?? '') : $pass->designation }}</span>
                </div>
            </div>
        </div>

        <div class="ep-line ep-destination">
            @if ($editing)
                <label for="ep-destination">Location/Destination:</label>
                <div class="ep-rule">
                    <input type="text" id="ep-destination" name="location_or_destination" maxlength="255"
                           value="{{ old('location_or_destination', $pass->location_or_destination ?? '') }}" required>
                    <span data-print-field="location_or_destination"></span>
                </div>
            @else
                <span>Location/Destination:</span>
                <span class="ep-rule">{{ $pass->location_or_destination }}</span>
            @endif
        </div>

        <div class="ep-pair ep-choices" role="group" aria-label="Pass type">
            @foreach (['personal' => 'Personal', 'business' => 'Business'] as $value => $caption)
                @if ($editing)
                    <label class="ep-choice">
                        {{ $caption }}:
                        <input type="radio" name="personal_or_business" value="{{ $value }}"
                               {{ $passType === $value ? 'checked' : '' }} required>
                        <span class="ep-box" aria-hidden="true"></span>
                    </label>
                @else
                    <span class="ep-choice">
                        {{ $caption }}:
                        <span class="ep-box {{ $passType === $value ? 'ep-checked' : '' }}"></span>
                    </span>
                @endif
            @endforeach
        </div>

        <div class="ep-line ep-purpose">
            @if ($editing)
                <label for="ep-purpose">Purpose:</label>
                <div class="ep-rule">
                    <textarea style="resize: none;" id="ep-purpose" name="purpose" rows="2" required>{{ old('purpose', $pass->purpose ?? '') }}</textarea>
                    <span data-print-field="purpose"></span>
                </div>
            @else
                <span>Purpose:</span>
                <span class="ep-rule">{{ $pass->purpose }}</span>
            @endif
        </div>

        <div class="ep-pair ep-times">
            @foreach (['departure_time' => 'Departure Time', 'arrival_time' => 'Arrival Time'] as $field => $caption)
                <div class="ep-line">
                    @if ($editing)
                        <label for="ep-{{ $field }}">{{ $caption }}:</label>
                        <div class="ep-rule">
                            <input id="ep-{{ $field }}" type="time" name="{{ $field }}"
                                   value="{{ old($field, !empty($pass->$field) ? date('H:i', strtotime($pass->$field)) : '') }}">
                            <span data-print-field="{{ $field }}"></span>
                        </div>
                    @else
                        <span>{{ $caption }}:</span>
                        <span class="ep-rule">{{ $pass->$field ? date('g:i A', strtotime($pass->$field)) : '' }}</span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="ep-signatures">
            <div>
                <span class="ep-signature-line ep-name">
                    @if ($creating)
                        <button type="button" class="ep-sign-here" aria-haspopup="dialog" aria-controls="ep-signature-pad"
                                data-signer="Requestor">
                            <img alt="Requestor signature preview" @if ($savedSignature) src="{{ asset($savedSignature) }}" @else hidden @endif>
                            <span @if ($savedSignature) hidden @endif><i class="ti-pencil-alt" aria-hidden="true"></i> Sign here</span>
                            <i class="ti-pencil-alt ep-change-signature d-print-none" title="Change signature" aria-label="Change signature"></i>
                        </button>
                    @elseif ($pass->requestor_sig)
                        <img src="{{ asset($pass->requestor_sig) }}" alt="Requestor signature" loading="lazy">
                    @endif
                    {{ $passName }}
                </span>
                Prepared by:
            </div>
            @foreach ([
                'immediate' => ['Immediate Superior', 'is_sig', 'immediateSuperior'],
                'hr' => ['Human Resource Head', 'hr_signature', 'hrApproval'],
            ] as $stage => [$label, $signatureField, $approver])
                <div>
                    <span class="ep-signature-line ep-name">
                        @if (!$editing && $pass->$signatureField)
                            <img src="{{ asset($pass->$signatureField) }}" alt="{{ $label }} signature" loading="lazy">
                            {{ $pass->$approver->name ?? '' }}
                        @elseif (($signingStage ?? null) === $stage)
                            <button type="button" class="ep-sign-here" aria-haspopup="dialog" aria-controls="ep-signature-pad"
                                    data-signer="{{ $stage === 'hr' ? 'HR (Location Admin)' : $label }}">
                                <img alt="{{ $label }} signature preview" hidden>
                                <span><i class="ti-pencil-alt" aria-hidden="true"></i> Sign here</span>
                            </button>
                            <span class="ep-signer-name d-print-none" hidden>{{ auth()->user()->name }}</span>
                        @endif
                    </span>
                    {{ $label }}
                </div>
            @endforeach
        </div>
        <div class="ep-hr">
            <div class="ep-hr-heading">For Human Resources only</div>
            @php
                $awaitingHr = $editing || (!$pass->cancelled_at && !$pass->disapproved_stage && blank($pass->hr_signature));
                $receivedBy = $editing ? null : ($pass->receivedBy->name ?? null);
                $receivedAt = !$editing && $pass->received_at ? date('F j, Y g:i A', strtotime($pass->received_at)) : null;
            @endphp
            @foreach (['Employee Pass Received by' => $receivedBy, 'Time/Date' => $receivedAt] as $label => $value)
                <div class="ep-line">
                    <span>{{ $label }}:</span>
                    @if ($awaitingHr && blank($value))
                        <span class="ep-rule"><span class="d-print-none" style="font-size: 10px; color: #9ca3af;">Automatically filled in when HR approves</span></span>
                    @else
                        <span class="ep-rule{{ $loop->first ? ' ep-name' : '' }}">{{ $value }}</span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="ep-code"><b>Employee Pass</b> | OOP-HRD-FOR-014-000</div>
    </div>
    <div class="ep-copy">Distribution Copy: 1 HR Copy 1 Requestor's Copy</div>
</article>
