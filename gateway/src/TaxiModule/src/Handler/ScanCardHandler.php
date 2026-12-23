<?php
namespace TaxiModule\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;
use TaxiModule\Model\CardInfoTable;

class ScanCardHandler implements RequestHandlerInterface
{
    
    private $cardInfoTable;
    
    public function __construct(CardInfoTable $cardInfoTable)
    {
        $this->cardInfoTable        = $cardInfoTable;
    }
    
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $id = 1087;
        
        $infoData = $this->cardInfoTable->getData($id);
        
        return new JsonResponse($infoData);
    }
}

