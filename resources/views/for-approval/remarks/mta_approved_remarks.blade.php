@include('for-approval.remarks.mta_action', [
  'modalId' => 'mta-approved-remarks-' . $mta->id,
  'actionUrl' => 'approve-mta/' . $mta->id,
  'actionTitle' => 'Approve MTA request',
  'statusField' => 'status',
  'statusValue' => 'Approved',
  'remarksField' => 'approval_remarks',
  'remarksLabel' => 'Approval remarks',
  'placeholder' => 'Add a note about this approval',
  'buttonClass' => 'btn-success',
  'buttonText' => 'Approve',
])
