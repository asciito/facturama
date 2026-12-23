<?php

namespace Asciito\Facturama;

use Asciito\Facturama\Resources\Account;
use Asciito\Facturama\Resources\BranchOffices;
use Asciito\Facturama\Resources\Catalogs;
use Asciito\Facturama\Resources\Cfdis;
use Asciito\Facturama\Resources\Csds;
use Asciito\Facturama\Resources\Customers;
use Asciito\Facturama\Resources\Products;
use Asciito\Facturama\Resources\Retentions;
use Asciito\Facturama\Resources\WebCfdis;
use Asciito\Facturama\Transport\Transport;

/**
 * The entry to the Facturama Multiemisor API: one resource per group of calls,
 * sent through the Transport you choose.
 */
final class Facturama
{
    private readonly Client $client;

    public function __construct(Transport $transport, Config $config)
    {
        $this->client = new Client($transport, $config);
    }

    public function csds(): Csds
    {
        return new Csds($this->client);
    }

    public function cfdis(): Cfdis
    {
        return new Cfdis($this->client);
    }

    public function customers(): Customers
    {
        return new Customers($this->client);
    }

    public function catalogs(): Catalogs
    {
        return new Catalogs($this->client);
    }

    public function account(): Account
    {
        return new Account($this->client);
    }

    public function webCfdis(): WebCfdis
    {
        return new WebCfdis($this->client);
    }

    public function products(): Products
    {
        return new Products($this->client);
    }

    public function retentions(): Retentions
    {
        return new Retentions($this->client);
    }

    public function branchOffices(): BranchOffices
    {
        return new BranchOffices($this->client);
    }
}
