<?php

use Asciito\Facturama\Data\CfdiRequest;
use Asciito\Facturama\Data\Csd;
use Asciito\Facturama\Data\Issuer;
use Asciito\Facturama\Data\Receiver;
use Asciito\Facturama\Facturama;

/*
| One call per implemented operation of the spec, by operationId, with made
| up and valid arguments: tests/ContractTest.php checks the request each one
| sends against the spec and feeds it the answer the spec documents. The two
| refused operations (CsdsLite_GetAll, CsdsLite_Get) are left out, and so are
| the calls the spec does not have (GET /cfdi, POST /cif). bin/spec docs marks
| every operation here as tested. Written by hand; ContractTest keeps it
| complete. Nothing is built until a call runs: bin/spec reads the keys
| without the autoloader.
*/

$csd = fn () => new Csd(rfc: 'EKU9003173C9', certificate: 'Y2VydA==', privateKey: 'a2V5', privateKeyPassword: '12345678a');

$cfdi = fn () => new CfdiRequest(
    cfdiType: 'I',
    nameId: '1',
    folio: '000123',
    date: '2026-11-26T12:00:00',
    expeditionPlace: '64000',
    issuer: new Issuer(rfc: 'EKU9003173C9', name: 'ESCUELA KEMPER URGATE', fiscalRegime: '626'),
    receiver: new Receiver(rfc: 'URE180429TM6', name: 'UNIVERSIDAD ROBOTICA ESPAÑOLA', fiscalRegime: '601', taxZipCode: '65000', cfdiUse: 'G03'),
    serie: 'F',
    paymentForm: '03',
    paymentMethod: 'PUE',
);

$customer = ['Rfc' => 'URE180429TM6', 'Name' => 'UNIVERSIDAD ROBOTICA ESPAÑOLA', 'Email' => 'compras@example.com'];
$product = ['Unit' => 'Pieza', 'Name' => 'Lona', 'Description' => 'Lona grande', 'Price' => 150.0];
$branchOffice = ['Name' => 'Matriz', 'Description' => 'Sucursal matriz'];

return [
    // Account
    'SuscriptionPlan_Get' => fn (Facturama $facturama) => $facturama->account()->subscriptionPlan(),
    'TaxEntity_GetInfo' => fn (Facturama $facturama) => $facturama->account()->taxEntity(),
    'TaxEntity_Update' => fn (Facturama $facturama) => $facturama->account()->updateTaxEntity(
        ['Rfc' => 'EKU9003173C9', 'TaxName' => 'ESCUELA KEMPER URGATE', 'FiscalRegime' => '626', 'Email' => 'contacto@example.com'],
    ),
    'TaxEntity_UploadImageLogo' => fn (Facturama $facturama) => $facturama->account()->uploadLogo('aW1hZ2U=', 'png'),
    'TaxEntity_UploadCsd' => fn (Facturama $facturama) => $facturama->account()->uploadCsd('Y2VydA==', 'a2V5', '12345678a'),
    'TaxEntity_UploadFiel' => fn (Facturama $facturama) => $facturama->account()->uploadFiel('Y2VydA==', 'a2V5', '12345678a'),
    'TaxEntity_GetBillingData' => fn (Facturama $facturama) => $facturama->account()->billingData(),

    // BranchOffices
    'BranchOffice_Get' => fn (Facturama $facturama) => $facturama->branchOffices()->all(),
    'BranchOffice_Post' => fn (Facturama $facturama) => $facturama->branchOffices()->create($branchOffice),
    'BranchOffice_Put' => fn (Facturama $facturama) => $facturama->branchOffices()->update('bo-1', $branchOffice),
    'Serie_Get' => fn (Facturama $facturama) => $facturama->branchOffices()->series('bo-1'),
    'Serie_Post' => fn (Facturama $facturama) => $facturama->branchOffices()->createSerie('bo-1', 'F', 'Facturas', 1),
    'Serie_Delete' => fn (Facturama $facturama) => $facturama->branchOffices()->deleteSerie('bo-1', 'F'),

    // Catalogs
    'Catalogs_ProductsOrServices' => fn (Facturama $facturama) => $facturama->catalogs()->productsOrServices('lona'),
    'Catalogs_Units' => fn (Facturama $facturama) => $facturama->catalogs()->units('pieza'),
    'Catalogs_FiscalRegimens' => fn (Facturama $facturama) => $facturama->catalogs()->fiscalRegimens('EKU9003173C9'),
    'Catalogs_CfdiUses' => fn (Facturama $facturama) => $facturama->catalogs()->cfdiUses('URE180429TM6'),
    'Catalogs_PaymentForms' => fn (Facturama $facturama) => $facturama->catalogs()->paymentForms(),
    'Catalogs_PaymentMethods' => fn (Facturama $facturama) => $facturama->catalogs()->paymentMethods(),
    'Catalogs_PostalCode' => fn (Facturama $facturama) => $facturama->catalogs()->postalCodes('64000'),
    'Catalogs_RelationTypes' => fn (Facturama $facturama) => $facturama->catalogs()->relationTypes(),
    'Catalogs_Currencies' => fn (Facturama $facturama) => $facturama->catalogs()->currencies(),
    'CatalogsForeignTrade_States' => fn (Facturama $facturama) => $facturama->catalogs()->states('MEX'),
    'CatalogsForeignTrade_Municipalities' => fn (Facturama $facturama) => $facturama->catalogs()->municipalities('NLE'),
    'CatalogsForeignTrade_Localities' => fn (Facturama $facturama) => $facturama->catalogs()->localities('NLE'),
    'CatalogsForeignTrade_Neighborhodds' => fn (Facturama $facturama) => $facturama->catalogs()->neighborhoods('64000'),
    'Catalogs_Countries' => fn (Facturama $facturama) => $facturama->catalogs()->countries('Mex'),
    'Catalogs_CfdiTypes' => fn (Facturama $facturama) => $facturama->catalogs()->cfdiTypes(),
    'Catalogs_NameIds' => fn (Facturama $facturama) => $facturama->catalogs()->nameIds(),
    'Catalogs_GetCatalogCartaPorteClaveUnidadPeso' => fn (Facturama $facturama) => $facturama->catalogs()->cartaPorteWeightUnits(),
    'Catalogs_GetCatalogCartaPorteTipoEmbalaje' => fn (Facturama $facturama) => $facturama->catalogs()->cartaPortePackagingTypes(),
    'Catalogs_GetCatalogCartaPorteMaterialPeligroso' => fn (Facturama $facturama) => $facturama->catalogs()->cartaPorteHazardousMaterials('1005'),
    'CatalogsPayroll_Banks' => fn (Facturama $facturama) => $facturama->catalogs()->banks(),

    // Cfdis
    'CfdisLitev4_CreateCfdiLite' => fn (Facturama $facturama) => $facturama->cfdis()->create($cfdi()),
    'CfdisLite_Get' => fn (Facturama $facturama) => $facturama->cfdis()->find('cfdi-1'),
    'Cfdi_GetInvoiceByFormat' => fn (Facturama $facturama) => $facturama->cfdis()->pdf('cfdi-1'),
    'CfdisLite_Delete' => fn (Facturama $facturama) => $facturama->cfdis()->cancel('cfdi-1', '02'),
    'Cfdi_GetAccuseByFormat' => fn (Facturama $facturama) => $facturama->cfdis()->cancellationAck('cfdi-1'),
    'Cfdi_GetStatus' => fn (Facturama $facturama) => $facturama->cfdis()->status(
        '0c8a6e2f-7b1d-4e5a-9c3b-2f6d8e1a4b7c', 'EKU9003173C9', 'URE180429TM6', '1160.00',
    ),
    'CfdisLitev4_GetInvoiceDetails' => fn (Facturama $facturama) => $facturama->cfdis()->details('cfdi-1'),
    'CfdisLitev4_GetInvoiceXml' => fn (Facturama $facturama) => $facturama->cfdis()->detailsXml('cfdi-1'),
    'Cfdi_SendEmail' => fn (Facturama $facturama) => $facturama->cfdis()->sendByEmail('cfdi-1', 'compras@example.com'),

    // Csds
    'CsdsLite_Post' => fn (Facturama $facturama) => $facturama->csds()->register($csd()),
    'CsdsLite_Put' => fn (Facturama $facturama) => $facturama->csds()->update($csd()),
    'CsdsLite_Delete' => fn (Facturama $facturama) => $facturama->csds()->delete('EKU9003173C9'),

    // Customers
    'Customer_ValidateCustomer' => fn (Facturama $facturama) => $facturama->customers()->validate(
        'URE180429TM6', 'UNIVERSIDAD ROBOTICA ESPAÑOLA', '65000', '601',
    ),
    'Client_GetPaginated' => fn (Facturama $facturama) => $facturama->customers()->paginate(['start' => 0, 'length' => 10, 'search' => 'robotica']),
    'Client_Get' => fn (Facturama $facturama) => $facturama->customers()->find('c-1'),
    'Client_Put' => fn (Facturama $facturama) => $facturama->customers()->update('c-1', $customer),
    'Client_Delete' => fn (Facturama $facturama) => $facturama->customers()->delete('c-1'),
    'Client_GetByKeyword' => fn (Facturama $facturama) => $facturama->customers()->search('robotica'),
    'Client_Post' => fn (Facturama $facturama) => $facturama->customers()->create($customer),
    'Client_ValidateRfc' => fn (Facturama $facturama) => $facturama->customers()->rfcStatus('URE180429TM6'),

    // Products
    'Product_GetPaginated' => fn (Facturama $facturama) => $facturama->products()->paginate(['start' => 0, 'length' => 10, 'search' => 'lona']),
    'Product_GetByKeyword' => fn (Facturama $facturama) => $facturama->products()->search('lona'),
    'Product_Post' => fn (Facturama $facturama) => $facturama->products()->create($product),
    'Product_Get' => fn (Facturama $facturama) => $facturama->products()->find('p-1'),
    'Product_Put' => fn (Facturama $facturama) => $facturama->products()->update('p-1', $product),
    'Product_Delete' => fn (Facturama $facturama) => $facturama->products()->delete('p-1'),

    // Retentions
    'Retencionesv2_Post' => fn (Facturama $facturama) => $facturama->retentions()->create(['FechaExp' => '2026-11-26T12:00:00', 'CveRetenc' => '14']),
    'Retenciones_Get' => fn (Facturama $facturama) => $facturama->retentions()->find('r-1'),
    'Retenciones_Delete' => fn (Facturama $facturama) => $facturama->retentions()->cancel('r-1', ['motive' => '02']),
    'Retenciones_DownloadByFormat' => fn (Facturama $facturama) => $facturama->retentions()->download('r-1', 'pdf'),

    // WebCfdis
    'Cfdisv3_Post' => fn (Facturama $facturama) => $facturama->webCfdis()->create(['ExpeditionPlace' => '64000', 'CfdiType' => 'I']),
    'Cfdi_Get' => fn (Facturama $facturama) => $facturama->webCfdis()->find('cfdi-1'),
    'Cfdi_Delete' => fn (Facturama $facturama) => $facturama->webCfdis()->cancel('cfdi-1', ['type' => 'issued', 'motive' => '02']),
];
