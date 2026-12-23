<?php

declare(strict_types=1);

namespace TaxiModule;

/**
 * The configuration provider for the TaxiModule module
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
                Handler\ScanCardHandler::class => Handler\Factory\ScanCardHandlerFactory::class,
                Handler\TokenizationHander::class => Handler\Factory\TokenizationHanderFactory::class,
                Handler\ClientCardHandler::class => Handler\Factory\ClientCardHandlerFactory::class,
                Handler\CheckCardHandler::class => Handler\Factory\CheckCardHandlerFactory::class,
                Handler\TokenizationPaymentHandler::class => Handler\Factory\TokenizationPaymentHandlerFactory::class,
                Handler\ClientRemoveCardHandler::class => Handler\Factory\ClientRemoveCardHandlerFactory::class,
                Handler\QrDriverHandler::class => Handler\Factory\QrDriverHandlerFactory::class,
                Handler\ClientPaymentHandler::class => Handler\Factory\ClientPaymentHandlerFactory::class,
                Handler\InfoDriverHandler::class => Handler\Factory\InfoDriverHandlerFactory::class,
                Handler\ClientTransHistoryHandler::class => Handler\Factory\ClientTransHistoryHandlerFactory::class,
                Handler\VoucherCheckHandler::class => Handler\Factory\VoucherCheckHandlerFactory::class,
                Handler\VoucherTransHandler::class => Handler\Factory\VoucherTransHandlerFactory::class,
                Handler\CardNumberHandler::class => Handler\Factory\CardNumberHandlerFactory::class,
                Handler\TokenCheckHandler::class => Handler\Factory\TokenCheckHandlerFactory::class,
                Handler\TokenOtpHandler::class => Handler\Factory\TokenOtpHandlerFactory::class,
                Handler\TokenPinHandler::class => Handler\Factory\TokenPinHandlerFactory::class,
                Handler\ChangeCardPinReqHandler::class => Handler\Factory\ChangeCardPinReqHandlerFactory::class,
                Handler\ChangeCardPinFinHandler::class => Handler\Factory\ChangeCardPinFinHandlerFactory::class,
                Handler\SendOtpHandler::class => Handler\Factory\SendOtpHandlerFactory::class,
                Handler\CreateQrPaymentHandler::class => Handler\Factory\CreateQrPaymentHandlerFactory::class,
                Handler\VerifyQrPaymentHandler::class => Handler\Factory\VerifyQrPaymentHandlerFactory::class,
                Handler\FinishQrPaymentHandler::class => Handler\Factory\FinishQrPaymentHandlerFactory::class,
                Handler\InfoCardHandler::class              => Handler\Factory\InfoCardHandlerFactory::class,
                Handler\CancelQrPaymentHandler::class       => Handler\Factory\CancelQrPaymentHandlerFactory::class,
                Handler\QueryTransHandler::class            => Handler\Factory\QueryTransHandlerFactory::class,
                
                Model\CardInfoTable::class          => Model\Factory\CardInfoTableFactory::class,
                Model\ClientCardTable::class        => Model\Factory\ClientCardTableFactory::class,
                Model\CompanyTable::class           => Model\Factory\CompanyTableFactory::class,
                Model\CompanyConfigTable::class     => Model\Factory\CompanyConfigTableFactory::class,
                Model\CardPayTransTable::class      => Model\Factory\CardPayTransTableFactory::class,
                Model\VoucherTable::class           => Model\Factory\VoucherTableFactory::class,
                Model\VoucherCheckTable::class      => Model\Factory\VoucherCheckTableFactory::class,
                Model\VoucherTransTable::class      => Model\Factory\VoucherTransTableFactory::class,
                Model\PartnerStaffTable::class      => Model\Factory\PartnerStaffTableFactory::class,
                Model\OtpTable::class               => Model\Factory\OtpTableFactory::class,
                Model\QrGeneratorTable::class       => Model\Factory\QrGeneratorTableFactory::class,
                
                Service\QrGeneratorService::class               => Service\Factory\QrGeneratorServiceFactory::class,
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
                'taxi-module'    => [__DIR__ . '/../templates/'],
            ],
        ];
    }
}
