<?php

namespace Asciito\Facturama\Data;

/**
 * The plan of the Facturama account and the folios it has left. Facturama
 * sends CurrentFolios as text; it is read as a number.
 */
final readonly class SubscriptionPlan
{
    public function __construct(
        public string $plan,
        public int $currentFolios,
        public string $expirationDate,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            plan: (string) $data['Plan'],
            currentFolios: (int) $data['CurrentFolios'],
            expirationDate: (string) $data['ExpirationDate'],
        );
    }
}
