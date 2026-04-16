# Release Notes Guide

Lightweight checklist for publishing `devoton/qrcode`.

## Branch Strategy

- `main`: stable branch, source of production releases.
- `feature/...`: short-lived branches for work in progress.
- `beta` or `next`: optional integration branch for pre-release validation before merging to `main`.

Typical flow:

1. Branch from `main` into `feature/your-change`.
2. Develop and run package tests on that branch.
3. Merge into `beta` or `next` if you want a broader validation phase.
4. Tag from `main` when the version is ready to publish.

## Versioning

Do not hardcode the package version in `composer.json`. Let Git tags define the published version.

Examples:

- `v0.1.1` for a patch release
- `v1.0.0` for the first stable release
- `v1.5.0-beta.1` for a beta build before the final `v1.5.0`

## Release Checklist

1. Update [CHANGELOG.md](c:/laragon/www/gestion/packages/devoton/qrcode/CHANGELOG.md).
2. Review [README.md](c:/laragon/www/gestion/packages/devoton/qrcode/README.md) for any API or configuration changes.
3. Run formatting:

```bash
vendor/bin/pint --dirty --format agent
```

4. Run package-focused tests:

```bash
php artisan test --compact packages/devoton/qrcode/tests/Feature/DevOtonQrCodePackageTest.php packages/devoton/qrcode/tests/Unit/DevOtonQrCodeNativeFoundationTest.php packages/devoton/qrcode/tests/Unit/DevOtonQrCodeNativePipelineTest.php packages/devoton/qrcode/tests/Unit/DevOtonQrCodeConformanceTest.php packages/devoton/qrcode/tests/Unit/DevOtonQrCodeCodewordSnapshotTest.php packages/devoton/qrcode/tests/Unit/DevOtonQrCodeIntermediateSnapshotTest.php
```

5. If needed, run the full project suite:

```bash
php artisan test --compact
```

6. Tag the release and publish GitHub release notes.

## Suggested GitHub Release Template

```md
## DevOton QR Code vX.Y.Z

### Highlights
- 
- 

### Added
- 

### Changed
- 

### Fixed
- 

### Internal
- 

### Upgrade Notes
- 
```

## Suggested Release Title

```text
devoton/qrcode vX.Y.Z
```

## Publishing Notes

- Keep the release title identical to the package version.
- Summarize what changed, what matters for adopters, and any upgrade notes.
- Link back to the repository home page and changelog.
- Use semantic version tags such as `v0.1.1`, `v1.0.0`, or `v1.5.0-beta.1`.
