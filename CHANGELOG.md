# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-11-27

### Added
- `LidioClient` with `startHostedPayment()`, `getHostedPaymentStatus()`, `notifications()` and a generic `call()`.
- `Config` for test and production environments, API key with or without the `MxS2S` prefix.
- `HostedPaymentRequest` builder with validation: `Customer`, `Address`, `BasketItem`, `CardOptions`,
  `PaymentInstrument`, `ThreeDSecureMode`.
- `PaymentStatusResponse` with `isPaid()`, `isPending()`, `isFailed()`, `isFraudCheckPending()` and `matchesOrder()`.
- `NotificationParser` with `ParametersHash` signature verification (JSON and `DATA=` form bodies).
- `ReturnParameters`, `OrderId` and `Amount` helpers.
- cURL transport with TLS verification always enabled; pluggable `HttpClientInterface`.
- Example shop with popup and full-page payment, return page and notification endpoint.
