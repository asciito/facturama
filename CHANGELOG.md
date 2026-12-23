# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the versions follow [Semantic Versioning](https://semver.org).

## [Unreleased]

## [1.0.1] - 2026-12-23

### Fixed

- A related document of a payment complement with no taxes no longer sends an empty `Taxes` node, as a document not subject to tax (`TaxObject` `01`) goes.

## [1.0.0] - 2026-12-23

### Added

- Every operation of the Facturama API: CFDI 4.0, CSD, customers, products, retentions, SAT catalogs, account and branch offices. The two that answer with a private key are refused on purpose.
- `LaravelTransport` and `Psr18Transport`, and the `Transport` interface to bring your own.
- Exceptions by kind of error, and retries of what is safe to retry.

[Unreleased]: https://github.com/asciito/facturama/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/asciito/facturama/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/asciito/facturama/releases/tag/v1.0.0
