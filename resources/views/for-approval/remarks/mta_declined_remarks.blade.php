@include('for-approval.remarks.mta_action', [
  'modalId' => 'mta-declined-remarks-' . $mta->id,
  'actionUrl' => 'decline-mta/' . $mta->id,
  'actionTitle' => 'Decline MTA request',
  'statusField' => 'status',
  'statusValue' => 'Declined',
  'remarksField' => 'approval_remarks',
  'remarksLabel' => 'Decline remarks',
  'placeholder' => 'Explain why this request is being declined',
  'buttonClass' => 'btn-danger',
  'buttonText' => 'Decline',
])
