<?php

declare(strict_types=1);

namespace SynModule;

/**
 * The configuration provider for the SynModule module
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
    public function __invoke() : array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'templates'    => $this->getTemplates(),
        ];
    }

    /**
     * Returns the container dependencies
     */
    public function getDependencies() : array
    {
        return [
            'invokables' => [
            ],
            'factories'  => [
                Handler\DriverHandler::class => Handler\Factory\DriverHandlerFactory::class,
                Handler\TaxiHandler::class => Handler\Factory\TaxiHandlerFactory::class,
                
                Model\DriverTable::class => Model\Factory\DriverTableFactory::class,
                Model\TaxiTable::class => Model\Factory\TaxiTableFactory::class,
            ],
        ];
    }

    /**
     * Returns the templates configuration
     */
    public function getTemplates() : array
    {
        return [
            'paths' => [
                'syn-module'    => [__DIR__ . '/../templates/'],
            ],
        ];
    }
}
