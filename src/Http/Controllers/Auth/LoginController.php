<?php

namespace Yarm\Yarm\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\User;
use Yarm\Yarm\Services\ReferenceDataResolver;
use Yarm\Yarm\Traits\AuthenticatesUsers4Yarm;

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

    use  \Yarm\Yarm\Traits\AuthenticatesUsers4Yarm;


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
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    protected function validateLogin(Request $request)
    {
        $request->merge([
            $this->username() => $this->storedEmailForLogin((string) $request->input($this->username())),
        ]);

        $request->validate([
            $this->username() => 'required|string|email',
            'password' => 'required|string',
        ]);
    }

    private function storedEmailForLogin(string $email): string
    {
        $email = trim($email);
        $exact = User::query()->where('email', $email)->value('email');
        if (is_string($exact)) {
            return $exact;
        }

        $normalized = Str::lower($email);
        $matches = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->limit(2)
            ->pluck('email');

        return $matches->count() === 1 ? (string) $matches->first() : $normalized;
    }

    protected function attemptLogin(Request $request)
    {
        $disabled = false;
        $authenticated = $this->guard()->attemptWhen(
            $this->credentials($request),
            function ($user) use (&$disabled) {
                $disabled = !in_array($user->enabled, ['true', true, 1, '1'], true);
                return !$disabled;
            },
            $request->boolean('remember')
        );
        if ($disabled) {
            $this->incrementLoginAttempts($request);
            throw \Illuminate\Validation\ValidationException::withMessages([
                $this->username() => __('Your account is disabled. Please contact an administrator.'),
            ]);
        }
        return $authenticated;
    }

    /**
     * Check if User is only guest
     *
     * @param \Illuminate\Http\Request $request
     * @param mixed $user
     * @return mixed
     */
    protected function authenticated(Request $request, $user)
    {
        if (Auth()->user()->email_verified_at == null) {
            return redirect()->route('verification.notice');
        }
        $guestRoleId = app(ReferenceDataResolver::class)->userRoleId('guest');
        if ($guestRoleId !== null && Auth()->user()->roles->contains('id', $guestRoleId)) {
            Auth()->logout();
            return redirect()->back()->withErrors(['msg' => "Your account is waiting on approval!"]);
        }
    }

    public static function CheckLoginVerification()
    {
        if (auth()->user() && !auth()->user()->hasVerifiedEmail()) {
            return [false, 'email/verify'];
        }
        if (!auth()->check() && config('yarm.login_obligatory') == true) {
            return [false, 'home'];
        }
        return [true, 'home'];
    }

}
