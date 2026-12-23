<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class EmployeePass extends Model {
    protected $table = 'employee_pass';

    protected $fillable = [
        'employee_number',
        'name',
        'pass_date',
        'department',
        'designation',

        'location_or_destination',
        'personal_or_business',
        'purpose',
        'departure_time',
        'arrival_time',

        'prepared_by',
        'requestor_sig',

        'approved_by',
        'is_sig',

        'hr_approval',
        'hr_signature',

        'received_by'
    ];

    public function immediateSuperior() {
        return $this->belongsTo(User::class, 'approved_by', 'id');
    }

    public function hrApproval() {
        return $this->belongsTo(User::class, 'hr_approval', 'id');
    }

    public function receivedBy() {
        return $this->belongsTo(User::class, 'received_by', 'id');
    }

    public function disapprovedBy() {
        return $this->belongsTo(User::class, 'disapproved_by', 'id');
    }

    public static function isHrApprover($userId) {
        return ApproverSetting::active()
            ->where('user_id', $userId)
            ->where('type_of_form', 'epass')
            ->where('access_type', 'approver')
            ->exists();
    }

    public static function directReports($userId) {
        return Employee::select('user_id')->where('immediate_sup', $userId);
    }

    public static function awaitingApproval() {
        return self::whereNull('hr_approval')
            ->whereNull('hr_signature')
            ->whereNull('disapproved_stage')
            ->whereNull('cancelled_at');
    }

    // The sidebar and the review page must count the same actionable passes.
    public static function pendingFor($userId, $isHrApprover) {
        return self::awaitingApproval()
            ->where(function ($query) use ($userId, $isHrApprover) {
                $query->where(function ($immediate) use ($userId) {
                    $immediate->whereNull('is_sig')
                        ->where('prepared_by', '<>', $userId)
                        ->whereIn('prepared_by', self::directReports($userId));
                });

                if ($isHrApprover) {
                    $query->orWhere('is_sig', '<>', '');
                }
            });
    }
}

/* Guide:
    belongsTo()	    The current model holds the foreign key.
    hasOne()	    Another table holds the foreign key, with one related record.
    hasMany()	    Another table holds the foreign key, with multiple related records.
    belongsToMany()	Both models are connected through a pivot table. 
 */
