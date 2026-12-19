<?php

declare(strict_types=1);

namespace Anil\GlideLaravel\Responses;

use DateTimeImmutable;
use Exception;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Glide\Responses\ResponseFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaravelResponseFactory implements ResponseFactoryInterface
{
    /**
     * Cache lifetime of generated images, in seconds (one year).
     */
    protected const MAX_AGE = 31536000;

    /**
     * @param  Request|null  $request  Request used to answer conditional requests with "304 Not Modified".
     */
    public function __construct(protected ?Request $request = null)
    {
    }

    /**
     * Create the response.
     *
     * @param  FilesystemOperator  $cache  The cache file system.
     * @param  string  $path  The cached file path.
     *
     * @throws FilesystemException
     * @throws Exception
     */
    public function create(FilesystemOperator $cache, string $path): StreamedResponse
    {
        $stream = $cache->readStream($path);

        $response = new StreamedResponse();
        $response->headers->set('Content-Type', $cache->mimeType($path));
        $response->headers->set('Content-Length', (string) $cache->fileSize($path));
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);
        $response->setExpires(new DateTimeImmutable('+'.self::MAX_AGE.' seconds'));
        $response->setLastModified((new DateTimeImmutable())->setTimestamp($cache->lastModified($path)));

        if ($this->request !== null) {
            $response->isNotModified($this->request);
        }

        $response->setCallback(static function () use ($stream): void {
            if (! is_resource($stream)) {
                return;
            }

            if (ftell($stream) !== 0) {
                rewind($stream);
            }

            fpassthru($stream);
            fclose($stream);
        });

        return $response;
    }
}
