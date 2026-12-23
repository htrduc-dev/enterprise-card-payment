<?php

declare(strict_types=1);

namespace App;

use App\Listener\MonologListener;
use Laminas\Stratigility\Middleware\ErrorHandler;

/**
 * The configuration provider for the App module
 *
 * @see https://docs.laminas.dev/laminas-component-installer/
 */
class ConfigProvider
{
    /**
     * Returns the configuration array
     *
     * To add a bit of a structure, each section is defined in a separate
     * method which returns an array with its configuration.
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'templates'    => $this->getTemplates(),
        ];
    }

    /**
     * Returns the container dependencies
     */
    public function getDependencies(): array
    {
        return [
            'invokables' => [
                Handler\PingHandler::class => Handler\PingHandler::class,
            ],
            'factories'  => [
                Handler\HomePageHandler::class              => Handler\HomePageHandlerFactory::class,
                Handler\CheckSettlementHandler::class       => Handler\Factory\CheckSettlementHandlerFactory::class,
                Handler\ApplySettlementHandler::class       => Handler\Factory\ApplySettlementHandlerFactory::class,
                
                Model\SettlementTable::class                => Model\Factory\SettlementTableFactory::class,
                
                MyLog\MySyslogUdp::class                    => MyLog\Factory\MySyslogUdpFactory::class,
                Listener\MonologListener::class             => Listener\MonologListenerFactory::class,
                
            ],
            'delegators' => [
                ErrorHandler::class => [
                    ListenerDelegator::class,
                ],
            ],
        ];
    }

    /**
     * Returns the templates configuration
     */
    public function getTemplates(): array
    {
        return [
            'paths' => [
                'app'    => ['templates/app'],
                'error'  => ['templates/error'],
                'layout' => ['templates/layout'],
            ],
        ];
    }
}
