<?php

namespace Asciito\Facturama\Data;

/**
 * One payment of a payment complement and the invoices it pays.
 */
final readonly class Payment
{
    /**
     * @param  list<RelatedDocument>  $relatedDocuments
     */
    public function __construct(
        public string $date,
        public string $paymentForm,
        public float $amount,
        public array $relatedDocuments,
        public string $currency = 'MXN',
        public ?string $operationNumber = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'Date' => $this->date,
            'PaymentForm' => $this->paymentForm,
            'Currency' => $this->currency,
            'Amount' => $this->amount,
            'OperationNumber' => $this->operationNumber,
            'RelatedDocuments' => array_map(fn (RelatedDocument $document) => $document->toArray(), $this->relatedDocuments),
        ], fn (mixed $value) => $value !== null);
    }
}
