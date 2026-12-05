<?php

namespace App\Support;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

class FrontendAssets
{
    private array $hashes = [];

    private ?string $version = null;

    public function __construct(
        private readonly string $basePath,
        private readonly string $publicPath,
    ) {}

    public function url(string $path): string
    {
        return asset($path).'?v='.substr($this->hash($this->publicPath.'/'.$path), 0, 16);
    }

    public function version(): string
    {
        if ($this->version !== null) {
            return $this->version;
        }

        // Hash contents, not build timestamps. Uploads and other user data do
        // not participate in the frontend version or trigger update notices.
        $files = new Filesystem;
        $paths = [];
        foreach ([
            'public/css' => $this->publicPath.'/css',
            'public/js' => $this->publicPath.'/js',
            'resources/views' => $this->basePath.'/resources/views',
            'resources/css' => $this->basePath.'/resources/css',
            'resources/js' => $this->basePath.'/resources/js',
        ] as $prefix => $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            foreach ($files->allFiles($directory) as $file) {
                $relativePath = str_replace('\\', '/', $file->getRelativePathname());
                $paths[$prefix.'/'.$relativePath] = $file->getPathname();
            }
        }

        $manifest = $this->publicPath.'/build/manifest.json';
        if (is_file($manifest)) {
            $paths['public/build/manifest.json'] = $manifest;
        }

        ksort($paths, SORT_STRING);
        $context = hash_init('sha256');
        foreach ($paths as $relativePath => $path) {
            hash_update($context, $relativePath."\0".$this->hash($path)."\n");
        }

        return $this->version = hash_final($context);
    }

    private function hash(string $path): string
    {
        if (isset($this->hashes[$path])) {
            return $this->hashes[$path];
        }

        $hash = is_file($path) ? hash_file('sha256', $path) : false;
        if ($hash === false) {
            throw new RuntimeException('Cannot version frontend asset: '.$path);
        }

        return $this->hashes[$path] = $hash;
    }
}
