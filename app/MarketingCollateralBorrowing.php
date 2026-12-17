<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MarketingCollateralBorrowing extends Model {
    protected $table = 'bmc';

    const STATUS_FOR_APPROVAL = 'For Approval';
    const STATUS_APPROVED = 'Approved';
    const STATUS_PARTIALLY_RELEASED = 'Partially Released';
    const STATUS_RELEASED = 'Released';
    const STATUS_CLOSED = 'Closed';
    const STATUS_DECLINED = 'Declined';
    const STATUS_CANCELLED = 'Cancelled';

    const DEPARTMENTS = [
        'Office of the CEO (CEO)',
        'Office of the President (OOP)',
        'Business Devt Dept (BDD)',
        'Business Srvcs Dept (BSD)',
        'Commercial Account Mgt Deparment (CMD)',
        'Corporate Accounting Department (CAD)',
        'HR Dept (HRD)',
        'Internal Audit Department (IAD)',
        'IT Department (ITD)',
        'Marketing & Branding (MBD)',
        'Plant Operations Dept (POD)',
        'Process & Quality Mgt Dept (PQD)',
        'Procurement Dept (PCD)',
        'Retail Sales Dept (RSD)',
        'Treasury Department (TRD)',
        'Area Distributor (AD)'
    ];

    const BORROWABLE_ITEMS = [
        'Booth',
        'Negosyo Partner Roll Up Banner',
        'End User Roll Up Banner',
    ];

    const NON_PREI_BORROWER_PROFILES = [
        'Area Distributor',
        'Provincial Distributor',
    ];

    const DEPOSIT_RATES = [
        'Booth' => 3400,
        'Negosyo Partner Roll Up Banner' => 2000,
        'End User Roll Up Banner' => 2000,
    ];

    protected $fillable = [
        'reference_no',
        'employee_number',
        'borrower_profile',
        'borrower_first_name',
        'borrower_last_name',
        'department',
        'business_name',
        'designation',
        'email',
        'hub_code',
        'hub_name',
        'phone_number',
        'location',
        'date_needed',
        'event_name',
        'request_details',
        'number_of_days_item_needed',
        'approved_number_of_days',
        'status',
        'user_id',
        'processed_by',
        'processed_at',
        'mbd_remarks',

        // deposit
        'release_items', 
        'payment_method',
        'proof_of_transfer',


        // deposit refund
        'refund_payment_method',
        'proof_of_refund'

    ];

    // Receipt paths stay server-side in the history. DMS receives one link ID per submission.
    protected $hidden = ['payment_details', 'refund_details'];

    protected $casts = [
        'payment_details' => 'array',
        'refund_details' => 'array',
        'number_of_days_item_needed' => 'integer',
        'approved_number_of_days' => 'integer',
        'release_items' => 'array',
    ];

    protected $dates = [
        'date_needed',
        'processed_at',
    ];

    // Generate the reference inside the same transaction that inserts the request.
    public static function nextReferenceNo(): string {
        $latestReference = static::orderByDesc('id')
            ->lockForUpdate()
            ->value('reference_no');

        $nextNumber = (int) Str::after($latestReference ?? '', '-') + 1;

        return sprintf('BMC - %05d', $nextNumber);
    }

    public function accountabilities() {
        return $this->hasMany(
            BmcAccountability::class,
            'marketing_collateral_borrowing_id'
        );
    }

    public function borrowedItems() {
        return $this->hasMany(
            BmcBorrowedItem::class,
            'marketing_collateral_borrowing_id'
        );
    }

    public function requiresDeposit() {
        return in_array(
            $this->borrower_profile,
            self::NON_PREI_BORROWER_PROFILES,
            true
        );
    }

    private function paymentEntries() {
        return $this->payment_details ?? [];
    }

    private function refundEntries() {
        return $this->refund_details ?? [];
    }

    public function paymentHistory() {
        return $this->receiptHistory($this->paymentEntries(), 'proof_of_transfer');
    }

    public function refundHistory() {
        return $this->receiptHistory($this->refundEntries(), 'proof_of_refund');
    }

    private function receiptHistory(array $entries, $proofKey) {
        return array_map(function ($entry) use ($proofKey) {
            return [
                'id' => $entry['id'],
                'payment_method' => $entry['payment_method'],
                'submitted_at' => $entry['submitted_at'] ?? null,
                'has_proof' => !empty($entry[$proofKey]),
            ];
        }, array_reverse($entries));
    }

    public function canSubmitDepositPayment() {
        return !empty($this->release_items)
            && in_array($this->status, [self::STATUS_APPROVED, self::STATUS_PARTIALLY_RELEASED], true);
    }

    public function paymentSubmissionToken() {
        // A successful submission invalidates duplicate posts of the same form.
        $state = $this->release_items;
        if ($this->payment_details) {
            $state = [$state, count($this->payment_details)];
        }
        return hash('sha256', json_encode($state));
    }

    private function newReceipt($method, $proofKey, $proofPath) {
        return [
            'id' => Str::random(32),
            'payment_method' => $method,
            $proofKey => $proofPath,
            'submitted_at' => now()->toIso8601String(),
        ];
    }

    public function appendPayment($method, $proofPath) {
        $entries = $this->paymentEntries();
        $entries[] = $this->newReceipt($method, 'proof_of_transfer', $proofPath);
        $this->payment_details = $entries;

        // Keep the existing release and accountability workflow using the latest submission.
        $this->payment_method = $method;
        $this->proof_of_transfer = $proofPath;
    }

    public function appendRefund($method, $proofPath) {
        $entries = $this->refundEntries();
        $entries[] = $this->newReceipt($method, 'proof_of_refund', $proofPath);
        $this->refund_details = $entries;
        $this->refund_payment_method = $method;
        $this->proof_of_refund = $proofPath;
    }

    public function paymentProofPath($entryId) {
        return $entryId === null ? $this->proof_of_transfer
            : $this->receiptPath($this->paymentEntries(), $entryId, 'proof_of_transfer');
    }

    public function refundProofPath($entryId) {
        return $entryId === null ? $this->proof_of_refund
            : $this->receiptPath($this->refundEntries(), $entryId, 'proof_of_refund');
    }

    private function receiptPath(array $entries, $entryId, $proofKey) {
        foreach ($entries as $entry) {
            if ($entry['id'] === $entryId) {
                return $entry[$proofKey] ?? null;
            }
        }
        return null;
    }

    public function depositRate($item) {
        return (float) (
            self::DEPOSIT_RATES[$item] ?? 0
        );
    }

    public function processedBy() {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
