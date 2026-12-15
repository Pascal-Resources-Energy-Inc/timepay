@include('for-approval.remarks.mta_action', [
  'modalId' => 'mta-process-remarks-' . $mta->id,
  'actionUrl' => 'process-mta/' . $mta->id,
  'actionTitle' => 'Start processing MTA payment',
  'statusField' => 'payment_status',
  'statusValue' => 'For Processing',
  'remarksField' => 'payment_remarks',
  'remarksLabel' => 'Payment remarks',
  'placeholder' => 'Add any instructions for processing this payment',
  'buttonClass' => 'btn-primary',
  'buttonText' => 'Start processing',
])
