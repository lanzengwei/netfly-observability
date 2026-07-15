<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Listener;

use Hyperf\Event\Annotation\Listener;
use Hyperf\Event\Contract\ListenerInterface;
use Netfly\HyperfObservability\Helper\LogHelper;

/**
 * @Listener
 */
class ExceptionListener implements ListenerInterface
{
    public function listen(): array
    {
        return ['Hyperf\\ExceptionHandler\\Event\\ExceptionEvent'];
    }

    public function process(object $event): void
    {
        if (property_exists($event, 'throwable')) {
            $e = $event->throwable;
            LogHelper::error('exception captured', ['component' => 'exception', 'exception' => ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]]);
        }
    }
}
