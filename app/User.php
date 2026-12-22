<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password', 'dabp', 'dabp_attachment', 'atkp', 'atkp_attachment', 'coc', 'coc_attachment', 'pseah', 'pseah_attachment', 'cpc', 'cpc_attachment', 'consent_signature', 'is_setup_complete', 'signed_date'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public static function notificationRecipients($module, $roles = []) {
        $assignments = ApproverSetting::active()
            ->where('type_of_form', $module)
            ->whereIn('access_type', $roles)
            ->select('user_id');

        return self::where('status', 'Active')
            ->whereHas('employee', function ($employees) {
                $employees->where('status', 'Active');
            })
            ->whereIn('id', $assignments->toBase());
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class,'id','user_id');
    }
    public function employee_info()
    {
        return $this->belongsTo(Employee::class,'id','user_id')->select('id','user_id','position','department_id','company_id','location');
    }
    public function approvers()
    {
        return $this->hasMany(EmployeeApprover::class,'user_id','id');
    }
    public function subbordinates()
    {
        return $this->hasMany(Employee::class,'immediate_sup','id')->where('status','Active');
    }
    public function employee_under()
    {
        return $this->hasMany(EmployeeApprover::class,'approver_id','id');
    }

    public function emp_leave()
    {
        return $this->hasMany(EmployeeLeave::class);
    }    

    public function emp_ot()
    {
        return $this->hasMany(EmployeeOvertime::class);
    }   
    
    public function emp_wfh()
    {
        return $this->hasMany(EmployeeWfh::class);
    }       
    
    public function emp_ob()
    {
        return $this->hasMany(EmployeeOb::class);
    }     
    
    public function emp_dtr()
    {
        return $this->hasMany(EmployeeDtr::class);
    } 
    
    public function user_allowed_company()
    {
        return $this->hasOne(UserAllowedCompany::class);
    }         
    public function user_allowed_location()
    {
        return $this->hasOne(UserAllowedLocation::class);
    }         
    public function user_allowed_project()
    {
        return $this->hasOne(UserAllowedProject::class);
    }         
    public function user_privilege()
    {
        return $this->hasOne(UserPrivilege::class);
    }   
    
    public function allowed_overtime() {
        return $this->hasOne(UserAllowedOvertime::class);
    }

    public function tdsRecords()
    {
        return $this->hasMany(Tds::class, 'user_id');
    }

    public function salesTargets()
    {
        return $this->hasMany(SalesTarget::class, 'user_id');
    }

    public function getTargetForMonth($month)
    {
        return $this->salesTargets()->where('month', $month)->first();
    }

    public function getYearlyTarget($year)
    {
        return $this->salesTargets()
            ->whereYear('month', $year)
            ->sum('target_amount');
    }
}
