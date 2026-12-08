<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Yarm\Yarm\Http\Controllers\Auth\RegisterController;

class RegistrationVerificationNoticeTest extends TestCase
{
    public function test_new_user_ignores_disabled_default_and_untrusted_verification_input(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.registration_notice'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        DB::setDefaultConnection('registration_notice');
        try {
            DB::getSchemaBuilder()->create('users',function($t){$t->id();$t->string('name');$t->string('email');
                $t->string('password');$t->string('enabled')->default('false');$t->timestamp('email_verified_at')->nullable();$t->timestamps();});
            $controller=new class extends RegisterController {
                public function makeUser(array $data) {return $this->createRegistrationUser($data);}
                public function notice(Request $request,$user) {return $this->registered($request,$user);}
            };
            $user=$controller->makeUser(['name'=>'New reader','email'=>' New.Reader@Example.TEST ',
                'password'=>'Example-password-123','enabled'=>'false','email_verified_at'=>now()]);
            $user->refresh();
            $this->assertSame('true',$user->enabled);
            $this->assertSame('new.reader@example.test',$user->email);
            $this->assertNull($user->email_verified_at);
            $this->assertSame(route('verification.notice'),$controller->notice(Request::create('/register','POST'),$user)->getTargetUrl());
            $request=Request::create('/register','POST',[],[],[],['HTTP_ACCEPT'=>'application/json']);
            $this->assertNull($controller->notice($request,$user));
            $user->email_verified_at=now();
            $this->assertNull($controller->notice(Request::create('/register','POST'),$user));
        } finally {DB::setDefaultConnection($previous);DB::purge('registration_notice');}
    }
}
