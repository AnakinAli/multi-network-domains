<?php

namespace App\Gateways;

class Api2Gateway extends AbstractNetworkGateway
{
    protected function networkKey(): string
    {
        return 'api_2';
    }
}
