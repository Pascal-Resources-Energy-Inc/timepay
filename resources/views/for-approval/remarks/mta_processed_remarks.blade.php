@include('for-approval.remarks.mta_action', [
  'modalId' => 'mta-processed-remarks-' . $mta->id,
  'actionUrl' => 'processed-mta/' . $mta->id,
  'actionTitle' => 'Mark MTA payment as processed',
  'statusField' => 'payment_status',
  'statusValue' => 'Processed',
  'remarksField' => 'payment_remarks',
  'remarksLabel' => 'Payment remarks',
  'placeholder' => 'Add a note about the processed payment',
  'buttonClass' => 'btn-success',
  'buttonText' => 'Mark processed',
])
