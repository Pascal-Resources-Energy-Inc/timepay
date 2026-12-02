<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct() {
        $this->middleware('guest')->except('logout');
    }

    protected function attemptLogin(Request $request) {
        if (!$this->guard()->attempt(
            $this->credentials($request),
            $request->filled('remember')
        )) {
            return false;
        }

        $user = $this->guard()->user();
        $employee = $user->employee;

        $inactiveUser = $user->status === 'Inactive';

        $disabledAccount = $employee && in_array(
            $employee->status,
            ['Inactive', 'Terminated'],
            true
        );

        if ($inactiveUser || $disabledAccount) {
            $this->guard()->logout();

            return false;
        }

        return true;
    }

    public function authenticated(Request $request, $user) {

        if ($user->employee->is_new_employee) {
            session(['show_wizard' => true]);
        }
    }

}
