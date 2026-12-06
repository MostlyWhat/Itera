<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

// The production router (scripts/wasmer/router.php) in the PHP built-in web
// server, as on Wasmer Edge. It must send the gzip copy of a Vite asset with
// a one-year cache, and send all other requests to Laravel.

beforeEach(function () {
    $this->root = sys_get_temp_dir().'/itera-router-'.uniqid();
    File::ensureDirectoryExists($this->root.'/public/build/assets');
    File::ensureDirectoryExists($this->root.'/storage/framework');
    File::copy(base_path('scripts/wasmer/router.php'), $this->root.'/router.php');

    $script = str_repeat('console.log("Itera");', 200);
    File::put($this->root.'/public/build/assets/app-abc123.js', $script);
    File::put($this->root.'/public/build/assets/app-abc123.js.gz', gzencode($script, 9));
    File::put($this->root.'/public/build/assets/photo-abc123.png', 'png');
    File::put($this->root.'/public/index.php', '<?php echo "laravel";');

    $this->port = random_int(20000, 40000);
    // The same arguments as main-args in wasmer.toml.
    $this->server = new Process([PHP_BINARY, '-t', $this->root.'/public', '-S', "127.0.0.1:{$this->port}", $this->root.'/router.php'], $this->root);
    $this->server->start();

    $this->url = "http://127.0.0.1:{$this->port}";

    // Wait until the server answers.
    for ($try = 0; $try < 50; $try++) {
        try {
            Http::timeout(1)->get($this->url.'/');
            break;
        } catch (Throwable) {
            usleep(100_000);
        }
    }
});

afterEach(function () {
    $this->server->stop();
    File::deleteDirectory($this->root);
});

test('a browser that accepts gzip gets the gzip copy of a Vite asset with a one-year cache', function () {
    $response = Http::withOptions(['decode_content' => false])
        ->withHeaders(['Accept-Encoding' => 'gzip, br'])
        ->get($this->url.'/build/assets/app-abc123.js');

    expect($response->status())->toBe(200)
        ->and($response->header('Content-Encoding'))->toBe('gzip')
        ->and($response->header('Content-Type'))->toBe('text/javascript; charset=utf-8')
        ->and($response->header('Cache-Control'))->toBe('public, max-age=31536000, immutable')
        ->and($response->header('Vary'))->toBe('Accept-Encoding')
        ->and(gzdecode($response->body()))->toStartWith('console.log("Itera");');
});

test('a browser without gzip gets the plain Vite asset', function () {
    $response = Http::withOptions(['decode_content' => false])
        ->withHeaders(['Accept-Encoding' => 'identity'])
        ->get($this->url.'/build/assets/app-abc123.js');

    expect($response->status())->toBe(200)
        ->and($response->header('Content-Encoding'))->toBe('')
        ->and($response->body())->toStartWith('console.log("Itera");');
});

test('another public file goes to the built-in server as before', function () {
    $response = Http::get($this->url.'/build/assets/photo-abc123.png');

    expect($response->status())->toBe(200)
        ->and($response->body())->toBe('png')
        ->and($response->header('Cache-Control'))->not->toBe('public, max-age=31536000, immutable');
});

test('a page request goes to Laravel', function () {
    expect(Http::get($this->url.'/login')->body())->toBe('laravel');
});
