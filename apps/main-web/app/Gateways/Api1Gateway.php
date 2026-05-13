<?php

namespace App\Gateways;

class Api1Gateway extends AbstractNetworkGateway
{
    protected function networkKey(): string
    {
        return 'api_1';
    }
}
