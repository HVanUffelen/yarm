<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\{DB,Gate};
use Illuminate\Http\Request;
use Yarm\Yarm\Http\Controllers\Admin\Tables\AdminTablesController;

class PersonUnchangedVariantsSaveTest extends TestCase
{
    public function test_identifier_correction_preserves_unchanged_variants_but_rejects_new_markup(): void
    {
        $previous=DB::getDefaultConnection();
        config(['database.connections.variant_save'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);DB::setDefaultConnection('variant_save');
        try {
            DB::getSchemaBuilder()->create('names',function($t){$t->id();$t->text('name');$t->text('alternative_names')->nullable();$t->text('VIAF_id')->nullable();$t->text('information')->nullable();$t->timestamps();});
            DB::table('names')->insert(['id'=>1,'name'=>'Example','alternative_names'=>"Example <Writer>\r\nAnother name",'information'=>'Manual note']);
            $user=new \App\Models\User;$user->forceFill(['id'=>999]);$user->setRelation('roles',collect([(object)['role'=>'Admin']]));$this->actingAs($user);
            Gate::define('admin',fn()=>true);
            $data=['tblDataSet_ModelName'=>'Name','tblDataSet_id'=>1,'alternative_names'=>'Example <Writer>Another name','VIAF_id'=>'777'];
            $request=Request::create('/yarm/adminTables','POST',$data);$request->headers->set('X-Requested-With','XMLHttpRequest');
            $response=app(AdminTablesController::class)->store($request);
            $this->assertSame(200,$response->getStatusCode());
            $this->assertSame('777',DB::table('names')->where('id',1)->value('VIAF_id'));
            $this->assertSame("Example <Writer>\r\nAnother name",DB::table('names')->where('id',1)->value('alternative_names'));
            $data['alternative_names']='Wolff, Christian <1679-1754>';$data['VIAF_id']='999';
            $request=Request::create('/yarm/adminTables','POST',$data);$request->headers->set('X-Requested-With','XMLHttpRequest');
            $this->assertSame(200,app(AdminTablesController::class)->store($request)->getStatusCode());
            $this->assertSame('Wolff, Christian <1679-1754>',DB::table('names')->where('id',1)->value('alternative_names'));
            $data['alternative_names']='<script>new markup</script>';$data['VIAF_id']='888';
            $request=Request::create('/yarm/adminTables','POST',$data);$request->headers->set('X-Requested-With','XMLHttpRequest');
            $this->assertSame(400,app(AdminTablesController::class)->store($request)->getStatusCode());
            $this->assertSame('999',DB::table('names')->where('id',1)->value('VIAF_id'));
            // Same roundtrip as person 38763: a previously empty field populated
            // by VIAF with multilingual aliases and angle-bracket date qualifiers.
            DB::table('names')->where('id',1)->update(['alternative_names'=>null]);
            $variants='Christian Wolff német filozófus;Wolffius , Christianus <1679-1754>;Wolfius , Christianus <1679-1754>;Wolf , Christian <1679-1754>;Христиан фон Вольф;크리스티안볼프';
            $data['alternative_names']=$variants;$data['VIAF_id']='1000';
            $request=Request::create('/yarm/adminTables','POST',$data);$request->headers->set('X-Requested-With','XMLHttpRequest');
            $this->assertSame(200,app(AdminTablesController::class)->store($request)->getStatusCode());
            $this->assertSame($variants,DB::table('names')->where('id',1)->value('alternative_names'));
        } finally {DB::setDefaultConnection($previous);DB::purge('variant_save');}
    }
}
