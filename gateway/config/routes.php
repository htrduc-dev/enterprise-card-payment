<?php

declare(strict_types=1);

use Mezzio\Application;
use Mezzio\MiddlewareFactory;
use Psr\Container\ContainerInterface;


/**
 * FastRoute route configuration
 *
 * @see https://github.com/nikic/FastRoute
 *
 * Setup routes with a single request method:
 *
 * $app->get('/', App\Handler\HomePageHandler::class, 'home');
 * $app->post('/album', App\Handler\AlbumCreateHandler::class, 'album.create');
 * $app->put('/album/{id:\d+}', App\Handler\AlbumUpdateHandler::class, 'album.put');
 * $app->patch('/album/{id:\d+}', App\Handler\AlbumUpdateHandler::class, 'album.patch');
 * $app->delete('/album/{id:\d+}', App\Handler\AlbumDeleteHandler::class, 'album.delete');
 *
 * Or with multiple request methods:
 *
 * $app->route('/contact', App\Handler\ContactHandler::class, ['GET', 'POST', ...], 'contact');
 *
 * Or handling all request methods:
 *
 * $app->route('/contact', App\Handler\ContactHandler::class)->setName('contact');
 *
 * or:
 *
 * $app->route(
 *     '/contact',
 *     App\Handler\ContactHandler::class,
 *     Mezzio\Router\Route::HTTP_METHOD_ANY,
 *     'contact'
 * );
 */
return static function (Application $app, MiddlewareFactory $factory, ContainerInterface $container): void {
    $app->get('/', App\Handler\HomePageHandler::class, 'home');
    $app->get('/api/ping', App\Handler\PingHandler::class, 'api.ping');
    //$app->get('/test-page', App\Handler\TextPageHander::class, 'test-page');
    //$app->route('/test-page', App\Handler\TextPageHander::class, ['GET', 'POST'], 'test-page');
    
    $app->post('/api/check-settlement', App\Handler\CheckSettlementHandler::class, 'api.check-settlement');
    $app->post('/api/apply-settlement', App\Handler\ApplySettlementHandler::class, 'api.apply-settlement');
    
    $app->post('/syn/driver', SynModule\Handler\DriverHandler::class, 'syn.driver');
    $app->post('/syn/taxi', SynModule\Handler\TaxiHandler::class, 'syn.taxi');
    
    $app->post('/web-app/cp-register', WebApp\Handler\CPRegisterHandler::class, 'web-app.cp-register');
    
    $app->get('/taxi/scan-card', TaxiModule\Handler\ScanCardHandler::class, 'taxi.scan-card');
    
    $app->post('/taxi/send-otp', TaxiModule\Handler\SendOtpHandler::class, 'taxi.send-otp');
    
    $app->post('/taxi/tokenization', TaxiModule\Handler\TokenizationHander::class, 'taxi.tokenization');
    $app->post('/taxi/tokenization-payment', TaxiModule\Handler\TokenizationPaymentHandler::class, 'taxi.tokenization-payment');
    $app->post('/taxi/token-check', TaxiModule\Handler\TokenCheckHandler::class, 'taxi.token-check');
    $app->post('/taxi/token-otp', TaxiModule\Handler\TokenOtpHandler::class, 'taxi.token-otp');
    $app->post('/taxi/token-pin', TaxiModule\Handler\TokenPinHandler::class, 'taxi.token-pin');
    
    $app->post('/taxi/card-number', TaxiModule\Handler\CardNumberHandler::class, 'taxi.card-number');
    $app->post('/taxi/client-card', TaxiModule\Handler\ClientCardHandler::class, 'taxi.client-card');
    $app->post('/taxi/info-card', TaxiModule\Handler\InfoCardHandler::class, 'taxi.info-card');
    $app->post('/taxi/client-remove-card', TaxiModule\Handler\ClientRemoveCardHandler::class, 'taxi.client-remove-card');
    
    
    $app->post('/taxi/change-card-pin-request', TaxiModule\Handler\ChangeCardPinReqHandler::class, 'taxi.change-card-pin-request');
    $app->post('/taxi/change-card-pin-finish', TaxiModule\Handler\ChangeCardPinFinHandler::class, 'taxi.change-card-pin-finish');
    
    $app->post('/taxi/create-qr-payment', TaxiModule\Handler\CreateQrPaymentHandler::class, 'taxi.create-qr-payment');
    $app->post('/taxi/verify-qr-payment', TaxiModule\Handler\VerifyQrPaymentHandler::class, 'taxi.verify-qr-payment');
    $app->post('/taxi/finish-qr-payment', TaxiModule\Handler\FinishQrPaymentHandler::class, 'taxi.finish-qr-payment');
    $app->post('/taxi/cancel-qr-payment', TaxiModule\Handler\CancelQrPaymentHandler::class, 'taxi.cancel-qr-payment');
    
    
    $app->post('/taxi/check-card', TaxiModule\Handler\CheckCardHandler::class, 'taxi.check-card');
    $app->post('/taxi/qr-driver', TaxiModule\Handler\QrDriverHandler::class, 'taxi.qr-driver');
    //$app->post('/taxi/client-payment', TaxiModule\Handler\ClientPaymentHandler::class, 'taxi.client-payment');
    $app->post('/taxi/info-driver', TaxiModule\Handler\InfoDriverHandler::class, 'taxi.info-driver');
    $app->post('/taxi/client-trans-history', TaxiModule\Handler\ClientTransHistoryHandler::class, 'taxi.client-trans-history');
    $app->post('/taxi/query-trans', TaxiModule\Handler\QueryTransHandler::class, 'taxi.query-trans');
    
    $app->post('/taxi/voucher-check', TaxiModule\Handler\VoucherCheckHandler::class, 'taxi.voucher-check');
    $app->post('/taxi/voucher-trans', TaxiModule\Handler\VoucherTransHandler::class, 'taxi.voucher-trans');
    
    
    $app->post('/merchant/hold-voucher', Merchant\Handler\HoldVoucherHandler::class, 'merchant.hold-voucher');
};
