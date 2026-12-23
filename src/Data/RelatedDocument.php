<?php

namespace Asciito\Facturama\Data;

/**
 * The invoice a payment pays (DoctoRelacionado): its balance before and
 * after the payment and the taxes of the part paid. The taxes of a related
 * document carry no IsFederalTax.
 */
final readonly class RelatedDocument
{
    /**
     * @param  list<Tax>  $taxes
     */
    public function __construct(
        public string $uuid,
        public int $partialityNumber,
        public float $previousBalanceAmount,
        public float $amountPaid,
        public float $impSaldoInsoluto,
        public string $taxObject,
        public array $taxes = [],
        public ?string $serie = null,
        public ?string $folio = null,
        public string $currency = 'MXN',
        public float $equivalenceDocRel = 1.0,
    ) {}

    /**
     * The Taxes node is left out when there are no taxes, as a document not
     * subject to tax (01) goes.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'Uuid' => $this->uuid,
            'Serie' => $this->serie,
            'Folio' => $this->folio,
            'Currency' => $this->currency,
            'EquivalenceDocRel' => $this->equivalenceDocRel,
            'PartialityNumber' => $this->partialityNumber,
            'PreviousBalanceAmount' => $this->previousBalanceAmount,
            'AmountPaid' => $this->amountPaid,
            'ImpSaldoInsoluto' => $this->impSaldoInsoluto,
            'TaxObject' => $this->taxObject,
            'Taxes' => $this->taxes === [] ? null : array_map(
                fn (Tax $tax) => array_diff_key($tax->toArray(), ['IsFederalTax' => true]),
                $this->taxes,
            ),
        ], fn (mixed $value) => $value !== null);
    }
}
