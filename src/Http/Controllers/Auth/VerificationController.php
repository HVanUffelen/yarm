<?php

namespace Yarm\Yarm\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Yarm\Yarm\Traits\VerifiesEmails4Yarm;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Foundation\Auth\VerifiesEmails;
use Yarm\Yarm\Services\ReferenceDataResolver;


class VerificationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Email Verification Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling email verification for any
    | user that recently registered with the application. Emails may also
    | be re-sent if the user didn't receive the original email message.
    |
    */

    use VerifiesEmails4Yarm;

    /**
     * Where to redirect users after verification.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('signed')->only('verify');
        $this->middleware('throttle:6,1')->only('verify', 'resend');
    }

    protected function verified(Request $request)
    {
        $guestRoleId = app(ReferenceDataResolver::class)->userRoleId('guest');
        if ($guestRoleId !== null && Auth()->user()->roles->contains('id', $guestRoleId)) {
            Auth()->logout();
            return redirect('/login')->withErrors(['msg' => "Your account is waiting on approval!"]);
        }
    }


}
