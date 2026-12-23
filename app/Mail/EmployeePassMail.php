<?php

namespace App\Mail;

use App\EmployeePass;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmployeePassMail extends Mailable {
    use Queueable, SerializesModels;

    public $pass;
    public $type;

    public function __construct(EmployeePass $pass, $type) {
        $this->pass = $pass;
        $this->type = $type;
    }

    public function build() {
        $heading = [
            'submitted' => 'For approval',
            'for_hr' => 'For approval',
            'disapproved' => 'Disapproved',
        ][$this->type];

        $route = $this->type === 'disapproved' ? 'employee-pass.index' : 'employee-pass-approval.index';
        $url = route($route, ['from' => $this->pass->pass_date, 'to' => $this->pass->pass_date]);

        return $this->subject('Employee Pass | ' . $heading)
            ->view('email.employee_pass', compact('heading', 'url'));
    }
}
