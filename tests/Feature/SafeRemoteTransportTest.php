<?php
namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\PublicUrlPolicy;
use Yarm\Yarm\Services\SafeRemoteFetcher;

class SafeRemoteTransportTest extends TestCase
{
    public function test_real_transport_pins_address_bounds_bytes_ignores_proxy_and_never_auto_redirects(): void
    {
        $directory = sys_get_temp_dir().'/yarm_remote_fixture_'.bin2hex(random_bytes(8)); mkdir($directory, 0700);
        $script = <<<'PHP'
<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
file_put_contents(__DIR__.'/requests.log',$path."\n",FILE_APPEND);
if($path==='/slow'){usleep(1000000);}
if($path==='/redirect'){header('Location: http://127.0.0.1/private',true,302);exit;}
if($path==='/big'){header('Content-Length: 65536');echo str_repeat('X',65536);exit;}
if($path==='/stream'){for($i=0;$i<64;$i++){echo str_repeat('X',1024);flush();}exit;}
header('Content-Type: application/json');echo json_encode(['host'=>$_SERVER['HTTP_HOST'],'cookie'=>$_SERVER['HTTP_COOKIE']??null,'authorization'=>$_SERVER['HTTP_AUTHORIZATION']??null,'encoding'=>$_SERVER['HTTP_ACCEPT_ENCODING']??null]);
PHP;
        file_put_contents($directory.'/index.php', $script);
        $socket = stream_socket_server('tcp://127.0.0.1:0', $error, $message);
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1); fclose($socket);
        $process = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$port, $directory.'/index.php'], [0 => ['pipe','r'], 1 => ['file',$directory.'/server.log','a'], 2 => ['file',$directory.'/server.log','a']], $pipes);
        $oldProxy = getenv('HTTP_PROXY');
        try {
            for ($i = 0; $i < 100; $i++) { $ready = @stream_socket_client('tcp://127.0.0.1:'.$port, $error, $message, .05); if ($ready) { fclose($ready); break; } usleep(20000); }
            $this->assertTrue(isset($ready) && $ready !== false);
            // Reproduce the old unguarded probe against a synthetic local service.
            $this->assertIsArray(get_headers('http://127.0.0.1:'.$port.'/baseline'));
            $before = file_get_contents($directory.'/requests.log');
            $this->assertFalse(\Yarm\Yarm\Http\Controllers\DownloadController::checkURLIsVAlid('http://127.0.0.1:'.$port.'/private'));
            $this->assertSame($before, file_get_contents($directory.'/requests.log'));
            putenv('HTTP_PROXY=http://127.0.0.1:1');
            request()->headers->set('Authorization', 'PRIVATE_SENTINEL'); request()->headers->set('Cookie', 'PRIVATE_SENTINEL');
            $fetcher = new SafeRemoteFetcher(new PublicUrlPolicy);
            $send = new \ReflectionMethod($fetcher, 'send');
            $target = ['url' => 'http://public.fixture:'.$port.'/ok','host' => 'public.fixture','port' => $port,'ip' => '127.0.0.1'];
            // This transport-only fixture deliberately supplies loopback after the
            // production policy boundary; policy rejection is tested separately.
            $response = $send->invoke($fetcher, 'GET', $target, 1024, 2.0);
            $body = json_decode($response['body'], true);
            $this->assertSame('public.fixture:'.$port, $body['host']);
            $this->assertNull($body['cookie']); $this->assertNull($body['authorization']); $this->assertSame('identity', $body['encoding']);
            foreach (['/big','/stream'] as $path) {
                $target['url'] = 'http://public.fixture:'.$port.$path;
                try { $send->invoke($fetcher, 'GET', $target, 64, 2.0); $this->fail('Oversized response accepted.'); }
                catch (\RuntimeException $e) { $this->assertStringContainsString('limits', $e->getMessage()); }
            }
            $target['url'] = 'http://public.fixture:'.$port.'/redirect';
            $this->assertSame(302, $send->invoke($fetcher, 'GET', $target, 1024, 2.0)['status']);
            $this->assertStringNotContainsString('/private', file_get_contents($directory.'/requests.log'));
            $target['url'] = 'http://public.fixture:'.$port.'/slow';
            $start = microtime(true);
            try { $send->invoke($fetcher, 'GET', $target, 1024, .1); $this->fail('Timeout was ignored.'); }
            catch (\RuntimeException) { $this->assertLessThan(1, microtime(true) - $start); }
        } finally {
            putenv($oldProxy === false ? 'HTTP_PROXY' : 'HTTP_PROXY='.$oldProxy);
            if (is_resource($process)) { proc_terminate($process); proc_close($process); }
            foreach (glob($directory.'/*') as $file) { unlink($file); } rmdir($directory);
        }
    }
}
