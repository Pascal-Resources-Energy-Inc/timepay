@php $isRefundHistory = $isRefundHistory ?? false; @endphp
<div class="table-responsive">
    <table class="table table-sm mb-0">
        <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">{{ $isRefundHistory ? 'Refund method' : 'Payment method' }}</th>
                <th scope="col" class="text-right">{{ $isRefundHistory ? 'Proof of refund' : 'Proof of transfer' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($paymentHistory as $entry)
                <tr>
                    <td class="text-nowrap">{{ $entry['submitted_at'] ? \Carbon\Carbon::parse($entry['submitted_at'])->format('M j, Y · g:i A') : 'Date unavailable' }}</td>
                    <td>{{ $entry['payment_method'] }}</td>
                    <td class="text-right">
                        @if ($entry['has_proof'])
                            <a href="{{ url(($isRefundHistory ? '/bmc-refund-proof/' : '/bmc-payment-proof/') . $borrowing->id) . '?entry=' . $entry['id'] }}" target="_blank" rel="noopener noreferrer">View attachment</a>
                        @else
                            <span class="text-muted">No receipt</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
