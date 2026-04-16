# Changelog

All notable changes to `devoton/qrcode` should be documented in this file.

The format follows a simple Keep a Changelog style and the package should use semantic versioning whenever practical.

## [0.1.0] - 2026-04-16

### Added

- Initial Laravel package structure with auto-discovery support.
- Native PHP QR engine pipeline for byte-mode encoding.
- Reed-Solomon error correction with GF(256) support.
- Native QR matrix generation, masking, SVG rendering, and PNG rendering.
- Fluent builder API, facade, config publishing, and package container binding.
- Snapshot, conformance, intermediate-state, and integration test coverage.
- Package README, contribution guidance, and publication-oriented metadata.

### Changed

- Replaced runtime dependency on an external QR backend with the native package engine.

### Notes

- This initial release focuses on a strong byte-mode native pipeline with production-oriented automated validation.
