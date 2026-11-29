<?php

declare(strict_types=1);

namespace App\Kernel\Runtime;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Developer preview of the public page layout. Exists only in local and testing environments.
 */
final readonly class RuntimePreviewController
{
    public function __construct(private Application $app, private ViewFactory $views) {}

    public function __invoke(): View
    {
        if (! $this->app->environment(['local', 'testing'])) {
            throw new NotFoundHttpException;
        }

        return $this->views->make('runtime.preview');
    }
}
