<?php

namespace Asciito\Facturama\Data;

/**
 * The payment complement (Complemento) of a payment CFDI.
 */
final readonly class PaymentComplement
{
    /**
     * @param  list<Payment>  $payments
     */
    public function __construct(
        public array $payments,
    ) {}

    /**
     * @return array{Payments: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'Payments' => array_map(fn (Payment $payment) => $payment->toArray(), $this->payments),
        ];
    }
}
