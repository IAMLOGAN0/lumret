<?php

declare(strict_types=1);

namespace App\Kernel\Runtime;

use JsonException;
use Psr\Log\LoggerInterface;

/**
 * Resolves the hashed URL of the public runtime entry script from the Vite manifest.
 * Returns null when no build exists: public pages then render without enhancement instead of failing.
 */
final class RuntimeAssets
{
    private ?string $resolved = null;

    private bool $loaded = false;

    public function __construct(
        private readonly string $manifestPath,
        private readonly string $entry,
        private readonly string $baseUrl,
        private readonly LoggerInterface $logger,
    ) {}

    public function entryScriptUrl(): ?string
    {
        if (! $this->loaded) {
            $this->loaded = true;
            $this->resolved = $this->resolve();
        }

        return $this->resolved;
    }

    private function resolve(): ?string
    {
        if (! is_file($this->manifestPath)) {
            $this->logger->warning('Runtime bundle manifest not found; public pages render without enhancement');

            return null;
        }

        try {
            $manifest = json_decode((string) file_get_contents($this->manifestPath), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->logger->error('Runtime bundle manifest is not valid JSON');

            return null;
        }

        $file = is_array($manifest) && is_array($manifest[$this->entry] ?? null) ? ($manifest[$this->entry]['file'] ?? null) : null;

        if (! is_string($file) || preg_match('#^assets/[A-Za-z0-9._-]+\.js$#', $file) !== 1) {
            $this->logger->error('Runtime bundle manifest has no valid entry', ['entry' => $this->entry]);

            return null;
        }

        return rtrim($this->baseUrl, '/').'/'.$file;
    }
}
