# Security

## Supported versions

Only the latest `1.x` release gets security fixes.

## Reporting a vulnerability

Report it in private with [Report a vulnerability](https://github.com/asciito/facturama/security/advisories/new), never in a public issue or pull request. Say which version you use, how to reproduce it and what it exposes, without real credentials, certificates or fiscal data.

You will get an answer in the advisory, and credit when the fix is published if you want it.

## What the package does with your secrets

- It does not store nor log anything. The credential and the CSD live in memory only while you hold their objects.
- `Config`, `Csd` and `Request` hide their secrets when dumped, and no exception keeps the request or the credential.
- It never returns a private key nor a password. The two operations of Facturama that answer with a stored CSD are not implemented on purpose, and `account()->taxEntity()` drops the `Csd` and `Fiel` of the answer.
- It always calls Facturama over HTTPS.

Your part: keep the credential out of your code, do not serialize a `Config` or a `Csd` (their properties are readable), and remember that the `body` of an exception may carry fiscal data of your customers.
