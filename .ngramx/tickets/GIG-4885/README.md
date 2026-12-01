# GIG-4885: Support projects with no dev environment

## Summary

Add a top-level `dev_environment: false` option to `ngramx.yml` for projects that have no Docker dev environment (e.g. cortex-coder, the orchestrator itself). The Gigabyte harness uses it to open such projects with just an agent.

## Requirements

- ngramx parameter declaring there is no dev environment.
- Gigabyte harness lists projects with that parameter and opens them without the `ngramx shell` pane.

## Changes

- `ConfigValidator`/`ConfigLoader`/`NgramxConfig`: `dev_environment` (bool, default true); `docker` is optional when false, and `docker`/`setup`/`commands` are rejected alongside it.
- `ngramx up`/`down` print a notice and exit 0; shell, logs, rebuild, show-url, secure, review and worktree print it and exit 1.
- Harness (separate repo, gigabyte-harness): `no_dev_env` helper; project opens an agent tab in the project folder with the general layout (no app shell pane, no "+ new worktree" tab); worktree cleanup refused.
