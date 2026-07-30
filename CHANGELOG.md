# Changelog

All notable changes to `sghimire/mobile-file-access` are documented in this file.

## [1.0.0] - 2026-07-28

Initial release.

### Added

- Generic native "save file" / "open file" support for NativePHP Mobile apps, powered by the Storage Access Framework (Android) and `UIDocumentPickerViewController` (iOS).
- Save arbitrary bytes to a user-chosen location with a suggested file name; read any user-picked file back as base64, including from cloud-backed providers reachable through the system Files app.
- No storage permissions required on either platform — the document picker grants per-file access on the user's behalf.
- Laravel facade (`FileAccess`) and fluent, chainable builders in PHP and JS, plus a `file-access.d.ts` type declaration file.
- `FileSaved`, `SaveCancelled`, `FilePicked`, and `PickCancelled` Laravel events — usable with `Event::listen()` or bound directly to a Livewire method via `#[OnNative]`.
- Native Kotlin (Android) and Swift (iOS) bridge implementation.
- MIT LICENSE and README with full usage documentation.
