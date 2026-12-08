<?php

namespace Yarm\Yarm\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Yarm\Yarm\Models\Option;
use Yarm\Yarm\Models\Roles4user;
use Yarm\Yarm\Services\ReferenceDataResolver;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yarm\Yarm\Traits\RegistersUsers4Yarm;
use Yarm\Yarm\Traits\Users4Yarm;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use  RegistersUsers4Yarm,Users4Yarm;

    /**
     * Where to redirect users after registration.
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
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param array $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $data['email'] = Str::lower(trim((string) ($data['email'] ?? '')));

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255', 'not_regex:/<[^>]*/'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::query()->whereRaw('LOWER(email) = ?', [Str::lower(trim((string) $value))])->exists()) {
                        $fail(__('validation.unique', ['attribute' => $attribute]));
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param array $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        $user = $this->createRegistrationUser($data);
        $this->addRoleGuest($user);
        $this->addOptions($user);

        $administrator = config('yarm.sys_administrator');
        if (is_string($administrator) && trim($administrator) !== '') {
            Mail::raw('New User: ' . $data['name'] . ' registered with ' . strtoupper(config('yarm.sys_name')) . ' using email: ' . $data['email'] . '!', function ($m) use ($administrator, $data) {
                $m->to($administrator)->subject($data['name'] .' registered successfully with ' . strtoupper(config('yarm.sys_name')) . '!');
            });
        }

        return $user;
    }

    protected function createRegistrationUser(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => Str::lower(trim((string) $data['email'])),
            'password' => Hash::make($data['password']),
        ]);
        // Installation-owned User::$fillable may omit this trusted flag. Never
        // take enabled or verification status from registration input.
        $user->enabled = 'true';
        $user->save();
        return $user;
    }

    protected function registered(\Illuminate\Http\Request $request, $user)
    {
        if (!$request->wantsJson() && $user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail
            && !$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }
    }

    private function addRoleGuest($user)
    {
        if (!$user->roles()->first()) {
            $guestId = app(ReferenceDataResolver::class)->userRoleId('guest');
            $user->roles()->attach($user->id, ['roles4user_id' => $guestId]);
        }
    }

    private function addOptions($user)
    {
        if (!$user->options()->first()) {
            $useroptions = new Option;
            $useroptions->user_id = $user->id;
            $useroptions->records_per_page = 5;
            $useroptions->show_auto_completion = true;
            $useroptions->show_bookshelf = true;
            $useroptions->show_dups = false;
            $resolver = app(ReferenceDataResolver::class);
            $useroptions->language = $resolver->languageId(config('yarm.default_language', 'eng'));
            $useroptions->language_target = $resolver->languageId(config('yarm.default_target_language', 'ger'));
            $useroptions->max_elastic = config('yarm.maximum_fulltext');
            $useroptions->sortorder=config('yarm.standard_sort_order');
            $useroptions->export_style = $resolver->formatId(config('yarm.default_export_format', 'PDF'));
            $useroptions->view_style = $resolver->styleId(config('yarm.default_view_style', 'YARM'));
            $useroptions->save();
        }
    }
}
