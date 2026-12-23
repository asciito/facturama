<?php

/*
| Recorded sandbox answers that do not match their schema in the spec =>
| why, one line. Only a real sandbox answer whose error is the spec's, not
| the validator's, goes here. Written by hand; tests/SchemaTest.php fails when
| an entry matches its schema again.
*/

return [
    'catalog-cfdi-types' => 'The sandbox adds NameId to each CatalogViewModel.',
    'catalog-name-ids' => 'The sandbox adds Type to each CatalogViewModel.',
    'cfdi-cancel' => 'CancelationStatusLite lacks IsCancelable, ExpirationDate, AcuseStatus and AcuseStatusDetails, which the sandbox answers.',
    'cfdi-cancel-bad-motive' => 'CancelationStatusLite lacks IsCancelable, ExpirationDate, AcuseStatus and AcuseStatusDetails, which the sandbox answers.',
    'cfdi-find' => 'The tax of CfdiInfoModel lacks Base, which the sandbox answers.',
    'cfdi-find-cancelled' => 'The tax of CfdiInfoModel lacks Base, which the sandbox answers.',
    'cfdi-status' => 'CancelationViewModel lacks IsCancelable, which the sandbox answers.',
    'client-paginate' => 'The sandbox wraps the page in {recordsTotal, recordsFiltered, data}; the spec documents a plain list.',
    'customer-validate' => 'ValidationResponse lacks IsValid, which the sandbox answers.',
    'customer-validate-bad-rfc' => 'ValidationResponse lacks IsValid, which the sandbox answers.',
    'customer-validate-mismatch' => 'ValidationResponse lacks IsValid, which the sandbox answers.',
    'product-paginate' => 'The sandbox wraps the page in {recordsTotal, recordsFiltered, data}; the spec documents a plain list.',
    'tax-entity' => 'The sandbox answers Csd and Fiel as empty objects; the spec requires Csd.PrivateKey, Fiel.Certificate and Fiel.PrivateKey.',
    'tax-entity-billing-data' => 'The sandbox answers an empty list; the spec documents a BillingData object.',
];
