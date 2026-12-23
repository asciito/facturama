<?php

/*
| The SDK method of every unique operation of spec/openapi.json:
| operationId => [resource class in src/Resources/, method]. Written by hand;
| bin/spec scaffold reads it to place the shell of an operation that has no
| method yet, and StructureTest checks that each method exists.
*/

return [
    'CfdisLitev4_CreateCfdiLite' => ['Cfdis', 'create'],
    'CfdisLite_Get' => ['Cfdis', 'find'],
    'CfdisLite_Delete' => ['Cfdis', 'cancel'],
    'Cfdi_GetInvoiceByFormat' => ['Cfdis', 'pdf'],
    'Cfdi_GetAccuseByFormat' => ['Cfdis', 'cancellationAck'],
    'Cfdi_GetStatus' => ['Cfdis', 'status'],
    'CfdisLitev4_GetInvoiceDetails' => ['Cfdis', 'details'],
    'CfdisLitev4_GetInvoiceXml' => ['Cfdis', 'detailsXml'],
    'Cfdi_SendEmail' => ['Cfdis', 'sendByEmail'],

    'CsdsLite_Post' => ['Csds', 'register'],
    'CsdsLite_Put' => ['Csds', 'update'],
    'CsdsLite_Delete' => ['Csds', 'delete'],
    'CsdsLite_GetAll' => ['Csds', 'all'],
    'CsdsLite_Get' => ['Csds', 'find'],

    'Cfdisv3_Post' => ['WebCfdis', 'create'],
    'Cfdi_Get' => ['WebCfdis', 'find'],
    'Cfdi_Delete' => ['WebCfdis', 'cancel'],

    'Customer_ValidateCustomer' => ['Customers', 'validate'],
    'Client_ValidateRfc' => ['Customers', 'rfcStatus'],
    'Client_GetPaginated' => ['Customers', 'paginate'],
    'Client_GetByKeyword' => ['Customers', 'search'],
    'Client_Get' => ['Customers', 'find'],
    'Client_Post' => ['Customers', 'create'],
    'Client_Put' => ['Customers', 'update'],
    'Client_Delete' => ['Customers', 'delete'],

    'Product_GetPaginated' => ['Products', 'paginate'],
    'Product_GetByKeyword' => ['Products', 'search'],
    'Product_Get' => ['Products', 'find'],
    'Product_Post' => ['Products', 'create'],
    'Product_Put' => ['Products', 'update'],
    'Product_Delete' => ['Products', 'delete'],

    'Retencionesv2_Post' => ['Retentions', 'create'],
    'Retenciones_Get' => ['Retentions', 'find'],
    'Retenciones_Delete' => ['Retentions', 'cancel'],
    'Retenciones_DownloadByFormat' => ['Retentions', 'download'],

    'SuscriptionPlan_Get' => ['Account', 'subscriptionPlan'],
    'TaxEntity_GetInfo' => ['Account', 'taxEntity'],
    'TaxEntity_Update' => ['Account', 'updateTaxEntity'],
    'TaxEntity_UploadImageLogo' => ['Account', 'uploadLogo'],
    'TaxEntity_UploadCsd' => ['Account', 'uploadCsd'],
    'TaxEntity_UploadFiel' => ['Account', 'uploadFiel'],
    'TaxEntity_GetBillingData' => ['Account', 'billingData'],

    'BranchOffice_Get' => ['BranchOffices', 'all'],
    'BranchOffice_Post' => ['BranchOffices', 'create'],
    'BranchOffice_Put' => ['BranchOffices', 'update'],
    'Serie_Get' => ['BranchOffices', 'series'],
    'Serie_Post' => ['BranchOffices', 'createSerie'],
    'Serie_Delete' => ['BranchOffices', 'deleteSerie'],

    'Catalogs_ProductsOrServices' => ['Catalogs', 'productsOrServices'],
    'Catalogs_Units' => ['Catalogs', 'units'],
    'Catalogs_FiscalRegimens' => ['Catalogs', 'fiscalRegimens'],
    'Catalogs_CfdiUses' => ['Catalogs', 'cfdiUses'],
    'Catalogs_PaymentForms' => ['Catalogs', 'paymentForms'],
    'Catalogs_PaymentMethods' => ['Catalogs', 'paymentMethods'],
    'Catalogs_PostalCode' => ['Catalogs', 'postalCodes'],
    'Catalogs_RelationTypes' => ['Catalogs', 'relationTypes'],
    'Catalogs_Currencies' => ['Catalogs', 'currencies'],
    'CatalogsForeignTrade_States' => ['Catalogs', 'states'],
    'CatalogsForeignTrade_Municipalities' => ['Catalogs', 'municipalities'],
    'CatalogsForeignTrade_Localities' => ['Catalogs', 'localities'],
    'CatalogsForeignTrade_Neighborhodds' => ['Catalogs', 'neighborhoods'],
    'Catalogs_Countries' => ['Catalogs', 'countries'],
    'Catalogs_CfdiTypes' => ['Catalogs', 'cfdiTypes'],
    'Catalogs_NameIds' => ['Catalogs', 'nameIds'],
    'Catalogs_GetCatalogCartaPorteClaveUnidadPeso' => ['Catalogs', 'cartaPorteWeightUnits'],
    'Catalogs_GetCatalogCartaPorteTipoEmbalaje' => ['Catalogs', 'cartaPortePackagingTypes'],
    'Catalogs_GetCatalogCartaPorteMaterialPeligroso' => ['Catalogs', 'cartaPorteHazardousMaterials'],
    'CatalogsPayroll_Banks' => ['Catalogs', 'banks'],
];
