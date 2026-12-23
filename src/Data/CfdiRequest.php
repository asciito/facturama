<?php

namespace Asciito\Facturama\Data;

/**
 * The body of POST /api-lite/4/cfdis (CfdiLiteBindingModel). Facturama
 * recognizes a repeated CFDI by folio and date, so both are fixed once and
 * sent the same on every retry.
 */
final readonly class CfdiRequest
{
    /**
     * @param  list<Item>  $items
     */
    public function __construct(
        public string $cfdiType,
        public string $nameId,
        public string $folio,
        public string $date,
        public string $expeditionPlace,
        public Issuer $issuer,
        public Receiver $receiver,
        public array $items = [],
        public ?string $serie = null,
        public ?string $paymentForm = null,
        public ?string $paymentMethod = null,
        public string $currency = 'MXN',
        public string $exportation = '01',
        public ?string $logoUrl = null,
        public ?PaymentComplement $paymentComplement = null,
        public ?GlobalInformation $globalInformation = null,
        public ?Relation $relations = null,
    ) {}

    /**
     * A payment CFDI sends no Items, PaymentForm, PaymentMethod nor Currency:
     * Facturama writes its fixed concept, the XXX currency and the totals.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $isPayment = $this->paymentComplement !== null;

        return array_filter([
            'NameId' => $this->nameId,
            'CfdiType' => $this->cfdiType,
            'Serie' => $this->serie,
            'Folio' => $this->folio,
            'Date' => $this->date,
            'ExpeditionPlace' => $this->expeditionPlace,
            'PaymentForm' => $isPayment ? null : $this->paymentForm,
            'PaymentMethod' => $isPayment ? null : $this->paymentMethod,
            'Currency' => $isPayment ? null : $this->currency,
            'Exportation' => $this->exportation,
            'LogoUrl' => $this->logoUrl,
            'GlobalInformation' => $this->globalInformation?->toArray(),
            'Relations' => $this->relations?->toArray(),
            'Issuer' => $this->issuer->toArray(),
            'Receiver' => $this->receiver->toArray(),
            'Items' => $isPayment ? null : array_map(fn (Item $item) => $item->toArray(), $this->items),
            'Complemento' => $this->paymentComplement?->toArray(),
        ], fn (mixed $value) => $value !== null);
    }
}
