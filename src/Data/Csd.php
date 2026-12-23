<?php

namespace Asciito\Facturama\Data;

/**
 * The CSD of an issuer as Facturama stores it: the certificate and the
 * private key in base64 and the key's password. It is only sent, never kept.
 */
final readonly class Csd
{
    public function __construct(
        public string $rfc,
        public string $certificate,
        #[\SensitiveParameter]
        public string $privateKey,
        #[\SensitiveParameter]
        public string $privateKeyPassword,
    ) {}

    /**
     * A dump never shows the private key nor its password.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['privateKey' => '***', 'privateKeyPassword' => '***'] + get_object_vars($this);
    }

    /**
     * @return array{Rfc: string, Certificate: string, PrivateKey: string, PrivateKeyPassword: string}
     */
    public function toArray(): array
    {
        return [
            'Rfc' => $this->rfc,
            'Certificate' => $this->certificate,
            'PrivateKey' => $this->privateKey,
            'PrivateKeyPassword' => $this->privateKeyPassword,
        ];
    }
}
