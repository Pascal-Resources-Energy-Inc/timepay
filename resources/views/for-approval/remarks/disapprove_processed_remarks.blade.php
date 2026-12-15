@include('for-approval.remarks.mta_action', [
  'modalId' => 'mta-disapproved-remarks-' . $mta->id,
  'actionUrl' => route('mta.disapprove', $mta->id),
  'actionTitle' => 'Disapprove MTA payment',
  'statusField' => 'status',
  'statusValue' => 'Declined',
  'remarksField' => 'approval_remarks',
  'remarksLabel' => 'Reason for disapproval',
  'placeholder' => 'Explain why this payment is being disapproved',
  'buttonClass' => 'btn-danger',
  'buttonText' => 'Disapprove',
  'disapprovePayment' => true,
])
