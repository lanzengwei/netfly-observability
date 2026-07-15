<?php

declare(strict_types=1);

namespace Netfly\HyperfObservability\Support;

use Hyperf\Context\ApplicationContext;
use Psr\Container\ContainerInterface;

class Container
{
    public static function get(): ContainerInterface
    {
        return ApplicationContext::getContainer();
    }
}
