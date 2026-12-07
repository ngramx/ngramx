# GIG-4929: Update the Gigabyte Harness from `ngramx update`

## Summary

`ngramx update` also updates the Gigabyte Harness when it is installed.

## Requirements

The Harness now has `version` and `update` commands and uses semantic versioning. `ngramx update` should check whether the Harness is installed and update it too.

## Changes

- Added `Ngramx\Update\HarnessUpdater`: finds `harness` on `PATH` and runs `harness update` (`--check` is passed through; exit 10 means "update available").
- `SelfUpdateCommand` runs it after the CLI step, including when the CLI is already up to date.
- Tests in `tests/Unit/Update/HarnessUpdaterTest.php`; README updated.
- Fix: under `sudo` the harness was not found (root's `PATH`). `HarnessUpdater` now looks in `SUDO_USER`'s `~/.local/bin` and runs `sudo -u <user> -H harness update`; the harness step also runs when the CLI step fails.
- Fix: the harness step runs before the CLI step. The CLI step replaces the running PHAR, and lazily autoloaded classes (e.g. `ExecutableFinder`) then crash with 'internal corruption of phar'.
