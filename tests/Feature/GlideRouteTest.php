<?php

declare(strict_types=1);

namespace Anil\GlideLaravel\Tests\Feature;

use Anil\GlideLaravel\Responses\LaravelResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use League\Glide\ServerFactory;
use Orchestra\Testbench\TestCase;

class GlideRouteTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/glide-laravel-'.uniqid();
        mkdir($this->dir.'/source', 0777, true);
        mkdir($this->dir.'/cache', 0777, true);

        $image = imagecreatetruecolor(100, 50);
        imagepng($image, $this->dir.'/source/test.png');

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ([$this->dir.'/source', $this->dir.'/cache'] as $folder) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($folder);
        }
        rmdir($this->dir);
    }

    protected function defineRoutes($router): void
    {
        /** @var Router $router */
        $router->get('img/{path}', function (Request $request, string $path) {
            $server = ServerFactory::create([
                'source' => $this->dir.'/source',
                'cache' => $this->dir.'/cache',
                'driver' => 'gd',
                'response' => new LaravelResponseFactory($request),
            ]);

            return $server->getImageResponse($path, $request->query());
        })->where('path', '.*');
    }

    public function testServesResizedImage(): void
    {
        $response = $this->get('/img/test.png?w=40');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('max-age=31536000', $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->headers->get('Last-Modified'));

        $size = getimagesizefromstring($response->streamedContent());
        $this->assertSame(40, $size[0]);
    }

    public function testReturnsNotModifiedForConditionalRequest(): void
    {
        $first = $this->get('/img/test.png?w=40');
        $lastModified = $first->headers->get('Last-Modified');
        $first->streamedContent();

        $this->get('/img/test.png?w=40', ['If-Modified-Since' => $lastModified])
            ->assertStatus(304);
    }
}
