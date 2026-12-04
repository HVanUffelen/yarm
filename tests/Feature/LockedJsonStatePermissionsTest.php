<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\LockedJsonState;

class LockedJsonStatePermissionsTest extends TestCase
{
    public function test_root_atomic_replacement_preserves_shared_worker_group_and_counters(): void
    {
        if (!function_exists('posix_geteuid') || posix_geteuid()!==0 || !($group=posix_getgrnam('sail'))) $this->markTestSkipped('Requires local Sail root/group setup.');
        $path=sys_get_temp_dir().'/authority-permission-'.bin2hex(random_bytes(6));
        try {
            file_put_contents($path.'.lock','');chgrp($path.'.lock',$group['gid']);chmod($path.'.lock',0660);
            file_put_contents($path,json_encode(['attempts'=>[123,456]]));chgrp($path,$group['gid']);chmod($path,0660);
            (new LockedJsonState)->update($path,fn(&$state)=>$state['checked']=true);
            clearstatcache(true,$path);
            $this->assertSame($group['gid'],filegroup($path));
            $this->assertSame([123,456],json_decode(file_get_contents($path),true)['attempts']);
            $this->assertSame(0660,fileperms($path)&0777);
        } finally {foreach([$path,$path.'.lock'] as $file)if(is_file($file))unlink($file);}
    }
}
