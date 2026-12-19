<?php

namespace Anil\GlideLaravel\Tests\Responses;

use Anil\GlideLaravel\Responses\LaravelResponseFactory;

use Mockery;
use PHPUnit\Framework\TestCase;

class LaravelResponseFactoryTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function testCreateInstance()
    {
        $this->assertInstanceOf(
            LaravelResponseFactory::class,
            new LaravelResponseFactory()
        );
    }

    public function testCreate()
    {
        $cache = Mockery::mock('League\Flysystem\FilesystemOperator', function ($mock) {
            $mock->shouldReceive('mimeType')->andReturn('image/jpeg')->once();
            $mock->shouldReceive('fileSize')->andReturn(0)->once();
            $mock->shouldReceive('lastModified')->andReturn(1700000000)->once();
            $mock->shouldReceive('readStream');
        });

        $factory = new LaravelResponseFactory();
        $response = $factory->create($cache, '');

        $this->assertInstanceOf('Symfony\Component\HttpFoundation\StreamedResponse', $response);
        $this->assertEquals('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertEquals('0', $response->headers->get('Content-Length'));
        $this->assertStringContainsString(gmdate('D, d M Y H:i', strtotime('+1 years')), $response->headers->get('Expires'));
        $this->assertEquals('max-age=31536000, public', $response->headers->get('Cache-Control'));
        $this->assertEquals('Tue, 14 Nov 2023 22:13:20 GMT', $response->headers->get('Last-Modified'));
    }

    public function testCreateReturnsNotModified()
    {
        $lastModified = 1700000000;
        $cache = Mockery::mock('League\Flysystem\FilesystemOperator', function ($mock) use ($lastModified) {
            $mock->shouldReceive('mimeType')->andReturn('image/jpeg');
            $mock->shouldReceive('fileSize')->andReturn(0);
            $mock->shouldReceive('lastModified')->andReturn($lastModified);
            $mock->shouldReceive('readStream');
        });

        $request = \Symfony\Component\HttpFoundation\Request::create('/');
        $request->headers->set('If-Modified-Since', gmdate('D, d M Y H:i:s', $lastModified).' GMT');

        $response = (new LaravelResponseFactory($request))->create($cache, '');

        $this->assertSame(304, $response->getStatusCode());
    }

    public function testLegacyClassIsStillAvailable()
    {
        $this->assertInstanceOf(
            LaravelResponseFactory::class,
            new \League\Glide\Responses\LaravelResponseFactory()
        );
    }
}
