@if ($pass->cancelled_at)
    <td colspan="2" class="ep-text text-center" data-label="Status">
        <span class="ep-type ep-cancelled">Cancelled by requestor</span>
    </td>
@else
    @foreach (['immediate' => 'Immediate Superior', 'hr' => 'HR'] as $stage => $role)
        @php
            $immediate = $stage === 'immediate';
            $signed = filled($immediate ? $pass->is_sig : $pass->hr_signature);
        @endphp
        <td data-label="{{ $role }}" class="ep-text">
            <div>
                @if ($pass->disapproved_stage === $stage)
                    <span class="ep-type ep-disapproved">Disapproved</span>
                    <small class="d-block text-muted mt-1">{{ $pass->disapprovedBy->name ?? '-' }}</small>
                @elseif (!$immediate && $pass->disapproved_stage === 'immediate')
                    <span class="text-muted">Not applicable</span>
                @else
                    <span class="ep-type {{ $signed ? 'ep-approved' : 'ep-pending' }}">{{ $signed ? 'Signed' : 'Unsigned' }}</span>
                    @if ($immediate)
                        <small class="d-block text-muted mt-1">{{ $pass->immediateSuperior->name ?? '-' }}</small>
                    @elseif ($signed)
                        <small class="d-block text-muted mt-1">{{ $pass->hrApproval->name ?? '-' }}</small>
                    @endif
                @endif
            </div>
        </td>
    @endforeach
@endif
