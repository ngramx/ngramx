# Ngramx CLI

[![Tests](https://github.com/ngramx/ngramx/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/ngramx/ngramx/actions/workflows/tests.yml)
[![Release](https://github.com/ngramx/ngramx/actions/workflows/release.yml/badge.svg)](https://github.com/ngramx/ngramx/actions/workflows/release.yml)
[![codecov](https://codecov.io/gh/ngramx/ngramx/branch/main/graph/badge.svg)](https://codecov.io/gh/ngramx/ngramx)
[![semantic-release: angular](https://img.shields.io/badge/semantic--release-angular-e10079?logo=semantic-release)](https://github.com/semantic-release/semantic-release)
[![Release](https://img.shields.io/github/v/release/ngramx/ngramx)](https://github.com/ngramx/ngramx/releases)
[![License](https://img.shields.io/badge/License-Apache_2.0-blue.svg)](https://opensource.org/licenses/Apache-2.0)

A PHP-based CLI tool that orchestrates Docker-based development environments using a simple YAML configuration file.

## Features

- 🚀 Automated setup of Docker-based development environments
- 📝 Simple YAML configuration
- ⚡ Fast and reliable Docker Compose orchestration
- 🎨 Beautiful, colorful console output
- 🔧 Extensible command system

## Requirements

- PHP 8.2 or higher
- Docker and Docker Compose
- Composer (for development)

## Installation

Download the latest [release](https://github.com/ngramx/ngramx/releases/latest): grab `ngramx.phar` and `install.sh`, then run the installer locally.

```bash
curl -L https://github.com/ngramx/ngramx/releases/latest/download/ngramx.phar -o ngramx.phar
curl -L https://github.com/ngramx/ngramx/releases/latest/download/install.sh -o install.sh
chmod +x install.sh
./install.sh
```

This installs `ngramx` to `/usr/local/bin/ngramx`, enables shell completion (bash/zsh), and makes the CLI available system-wide.

## Quick Start

Create a `ngramx.yml` file in your project root:

```yaml
version: "1.0"

docker:
  compose_file: "docker-compose.yml"
  primary_service: "app"
  wait_for:
    - service: "db"
      timeout: 60

setup:
  pre_start:
    - command: "cp .env.example .env"
      description: "Create environment file"
      ignore_failure: true
      
  initialize:
    - command: "composer install"
      description: "Install PHP dependencies"
      timeout: 300

commands:
  test:
    command: "php artisan test"
    description: "Run test suite"
```

Then run:

```bash
ngramx up
```

*Note:* this process relies on an existing Docker container called `mcp-network`.

```
docker network create mcp-network
```

*Also note:* if changes are made to the underlying Docker image, this must be rebuilt:

```
# First, stop the environment
ngramx down
# Rebuild the image (outside of ngramx)
docker compose build --no-cache app
# Then start again via ngramx
ngramx up
```

## Commands

### `ngramx init`

Initialize Ngramx configuration and directory structure:

```bash
ngramx init                # Full initialization
ngramx init --skip-yaml    # Skip creating ngramx.yml
ngramx init --skip-claude  # Skip creating ~/.claude files
ngramx init --force        # Overwrite existing files
```

This command creates:

**Project-level files:**
- `.ngramx/` directory structure (tickets, specs, meetings)
- `.ngramx/README.md` with documentation
- `ngramx.yml` configuration file (unless `--skip-yaml`)

**User-level files (in `~/.claude/`):**
- `CLAUDE.md` - Instructions for Claude Code
- `rules/ngramx.md` - Ngramx workflow rules

The user-level files are automatically updated if templates change when re-running `ngramx init`. Use `--skip-claude` if you maintain your own `~/.claude` files.

### `ngramx init-github-actions`

Add caller workflows under `.github/workflows/` that invoke the shared automation from [`gigabyte-software/shared-workflows`](https://github.com/gigabyte-software/shared-workflows): CI auto-fix, auto-rebase, review-comment fixes, auto-merge, and the high-risk review gate.

```bash
ngramx init-github-actions
ngramx init-github-actions --ref v1 --ci-workflow-name "CI" --base-branch develop
ngramx init-github-actions --no-composer --force
ngramx init-github-actions --auto-merge-label ship-it --merge-method rebase
```

The generated `auto-merge.yml` enables native auto-merge when a PR is `risk:low` + `size:small` and Devin has cleared the current head (No Issues Found, or all current-head Devin threads resolved). It applies the `auto-merge` label as a marker (override with `--auto-merge-label`) and refuses to merge into any branch listed in `--protected-branches` (default: `prod,production,stage,staging,test,testing`). Merge method defaults to `squash` and can be `merge`, `squash`, or `rebase`. The caller also listens for `synchronize`, `edited`, `pull_request_review` (`submitted`), and `workflow_run` of `high-risk-review` so a new push waits for Devin again and Actions-token risk labels still re-run the gate. Do not use `pull_request_review_thread` (not a valid Actions trigger); after resolving Devin threads, nudge with a PR edit or label change.

`high-risk-review.yml` is a caller. On pull requests into `--base-branch` (default `main`) it runs the shared `high-risk-review` workflow. Claude reads the diff and applies `risk:low`, `risk:medium`, or `--risk-high-label` (default `risk:high`), using the same scale as the create-pr skill. `risk:high` turns off native auto-merge and removes the auto-merge label. The job is the status check `high-risk-review`: it passes immediately for every other risk, and it fails for `risk:high` until the pull request has one approval of the current head commit. The author's own approval counts. The caller also listens for `pull_request_review` (`submitted` and `dismissed`). GitHub ignores a `branches` filter on that event, so the job checks the pull request base ref itself. `pull_request` includes `edited`. Changing the base onto `--base-branch` classifies the diff again and replaces a skipped review run. A title or body edit keeps the result recorded on the pull request comment, and classifies when this commit has none. That run does not replace a push waiting to classify, and it does not write a label or comment after a newer commit has landed. Skipping it is not used, because a skipped required check is reported as success. An approval of the current commit re-runs the check and turns it green, and dismissing that approval turns it red again. A review keeps the existing label once that commit has already been classified. The classified commit is recorded on the workflow's own pull request comment, not by reading check runs.

GitHub rulesets cannot require an approval from a label on their own ([ruleset rules](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets) cover branches and file paths, not labels). After `high-risk-review.yml` is on the default branch, add a ruleset on that branch:

1. Leave "Require a pull request" approving-review count at 0, so low-risk pull requests can still merge with no review.
2. Require the status check `high-risk-review`.
3. Keep "Allow auto-merge" enabled. The auto-merge workflow still merges `risk:low` + `size:small` only after Devin has cleared the current head. It never qualifies a `risk:high` pull request, and this workflow also disables auto-merge when that label is applied.

Do not require the check before the workflow file is on the default branch. GitHub would then wait for a check that never runs.

The ngramx repository includes `.github/workflows/high-risk-review.yml` as the proof of concept. Roll the same file out by running `ngramx init-github-actions` in each client repository (use `--force` to replace an existing copy). `ANTHROPIC_API_KEY` must be available to Actions, which the other Claude workflows already use.

See `ngramx init-github-actions --help` for all options (`--repo`, `--ref`, `--php-version`, `--node-version`, `--auto-merge-label`, `--protected-branches`, `--merge-method`, etc.). After running, configure the repository secrets listed in the command output and confirm your CI workflow name matches `--ci-workflow-name`.

### `ngramx init-postmaclone-workflow`

Create `.github/workflows/postmaclone-produce.yml` for nightly factory produce (GitHub Actions instead of a lon1 droplet):

```bash
ngramx init-postmaclone-workflow --dataset earl-kendrick
ngramx init-postmaclone-workflow   # produce --all
```

Requires repository secret `OP_SERVICE_ACCOUNT_TOKEN` (1Password service account with **read and write** on Tech Team Vault — write is required for shared DB password rotation). Factory config should use `target.provider: remote` (scratch DB on DO Managed Database) and `shared` host + database + credentials (long-lived hosted DB refreshed after publish). See [Large DBs: factory produce](#large-dbs-factory-produce--consumer-prebuilt).

### `ngramx update`

Update Ngramx CLI to the latest version:

```bash
ngramx update           # Update to latest version
ngramx update --check   # Check for updates without installing
ngramx update --force   # Force update even if already latest
```

This command:
1. Checks GitHub for the latest release
2. Compares with your current version
3. Downloads and installs the update if available
4. Creates a backup before updating
5. If the [Gigabyte Harness](https://github.com/gigabyte-software/gigabyte-harness) (`harness`) is installed, runs `harness update` too (`--check` runs `harness update --check`). Nothing happens if it isn't installed. The harness is a per-user install, so under `sudo ngramx update` it is found in, and run as, the invoking user (`SUDO_USER`). It updates even if the CLI step fails (for example, no write permission to the PHAR).

**Note**: Only works when running as the installed PHAR.

### `ngramx up`

Start your development environment:

```bash
ngramx up
```

This will:
1. Run pre-start commands on host
2. Start Docker Compose services
3. Wait for services to be healthy
4. Run initialize commands in container

After a successful start, if `docker.app_url` uses a hostname that does not resolve (for example `http://dev.myproduct`, or `*.localhost` under WSL where the distro resolver ignores RFC 6761), Ngramx prints a suggested `/etc/hosts` line. The post-start HTTP probe connects to `*.localhost` URLs via `127.0.0.1` with the correct `Host` header, so verification still works without editing hosts. Ngramx does not write `/etc/hosts` itself (that needs `sudo`).

Options:
- `--no-wait` - Skip health checks
- `--skip-init` - Skip initialize commands
- `--avoid-conflicts` - Automatically avoid container name and port conflicts by generating a unique namespace and port offset
- `--postmaclone` - Run Postmaclone doctor first; if it passes, create a clone after the stack is up (same as `ngramx postmaclone --replace`). Blocking doctor failures or a later clone error only skip/warn — `up` still finishes and always writes `.ngramx.lock`
- `--anon` - Connect to the shared anonymized hosted DB (`postmaclone.shared`) before compose starts; on Codabyte this also runs automatically when `NGRAMX_TRUSTED_DB_EGRESS=1` is set
- `--no-host-mapping` - Do not expose container ports to the host (useful for running multiple instances)
- `--namespace <name>` - Use a custom container namespace prefix
- `--port-offset <n>` - Add offset to all exposed ports (e.g., `--port-offset 100` maps port 80 to 180)

**Running Multiple Instances:**

To run the same project multiple times (e.g., for different branches):

```bash
# Option 1: Auto-avoid conflicts (recommended)
ngramx up --avoid-conflicts

# Option 2: Manual namespace and port offset
ngramx up --namespace feature-x --port-offset 100

# Option 3: No host ports (access via Docker network only)
ngramx up --no-host-mapping

# Bring up the stack and bind a Postmaclone clone in one step
ngramx up --postmaclone
```

### `ngramx down`

Stop your development environment:

```bash
ngramx down           # Stop services, keep volumes
ngramx down --volumes # Stop services and remove volumes
```

### `ngramx rebuild`

Rebuild Docker images, recreate containers, and reset the database:

```bash
ngramx rebuild
```

This command:

1. Tears down existing containers (keeping volumes)
2. Rebuilds all Docker images from scratch
3. Starts containers and waits for services to be healthy
4. Runs your `fresh` command to reset the database

Use this when `Dockerfile`, `docker-compose.yml`, or any image-layer dependency changes, or when you want a completely clean environment.

**Requires:** a `fresh` command defined in `ngramx.yml` (see [Recommended commands](#recommended-commands)). If it's not defined, rebuild will warn and skip the database reset.

### `ngramx review`

Prepare the environment for reviewing a ticket by checking out its branch and resetting the database:

```bash
ngramx review GIG-1234           # Checks out the branch and runs `fresh`
ngramx review GIG-1234 --quick   # Checks out the branch and runs `clear` instead
ngramx review GIG-1234 --worktree # Reviews in an isolated worktree + parallel env
ngramx review GIG-1234 --worktree --anon  # Worktree against the shared anonymized hosted DB
ngramx review GIG-1234 --cursor   # Same as --worktree, then opens Cursor (or hooks.onReview)
ngramx review GIG-1234 -c         # Shorthand for --cursor
ngramx review GIG-1234 --editor zed   # Worktree, then opens Zed instead of the configured editor
ngramx review GIG-1234 --cleanup  # Tears down + removes that ticket's worktree env
ngramx review --cleanup           # Pick from a list (including "all")
ngramx review --cleanup --all     # Tears down + removes every worktree env
```

This command:

1. Fetches from `origin`
2. Finds branches containing the ticket number and checks one out (prompts if there are multiple)
3. Runs either `fresh` (default) or `clear` (with `--quick`) to sync the environment
4. Prints a clickable **Auth bypass** URL that signs the reviewer into the running app
5. Prints a clickable **TablePlus** URL for this environment's database
6. Prints any URLs from `.ngramx/tickets/<ticket>/completion.json` (falls back to legacy `completion.md`)

**Options:**

- `--quick` — Run the `clear` command instead of `fresh`. This skips the database reset and only installs deps and clears caches, so it's much faster. **Only use `--quick` on branches that don't change your database schema or seed data** — otherwise you'll be reviewing against stale data. When in doubt, use the default (`fresh`).
- `--worktree` / `-w` — Review in an **isolated git worktree with its own parallel dev environment** instead of checking the branch out in your main working directory. This lets you review (or fix) several tickets at once without your editor and Docker stack fighting over a single branch.
- `--cursor` / `-c` — Everything `--worktree` does, then opens the worktree in an editor. Implies `--worktree`. With no `onReview` hook this is still a **new Cursor window**. When `hooks.onReview` is configured, that hook runs instead, so `-c` follows your editor without a code change.
- `--editor <command>` — Everything `--worktree` does, then runs this command instead of `hooks.onReview`. A bare name expands to a window command: `zed`, `code`, `vscode`, or `cursor` (`cursor` keeps the built-in launcher, including its IPC retry). A full shell command runs as written. `{path}` and `$NGRAMX_PATH` are the worktree path. Implies `--worktree`.
- `--cleanup` — Stop the worktree's Docker stack (including its volumes) and remove the git worktree. Use this when you're done reviewing. The argument is matched the same way as `ngramx worktree --cleanup` (folder, namespace, ticket, list index, or any fragment of a worktree or branch name), and an ambiguous match asks which one you meant. **Omit the argument** (`ngramx review --cleanup`) to pick from a list, with "All worktrees" as an option, or pass `--all` to remove every worktree without being asked. (If a container left root-owned files behind, cleanup removes them via a short-lived helper container.)

**Auth bypass link:**

After a successful review (in place or `--worktree`), Ngramx prints a labelled, clickable URL:

```
➜ Auth bypass: https://gig-1234-myapp.localhost/login/magic/<token>
  Signs in as hello@gigabyte.software. Single-use, expires in 480 minutes, and is only created when APP_ENV is local.
```

Opening it logs the reviewer in through the app's existing identity magic-link route and lands them in the application. No email code, no password. The token is created inside the app container, only when `APP_ENV` is `local`, `dev`, `development`, or `testing`, and only for a user that already exists. It is single-use and expires after `auth.bypass.ttl_minutes` (default 8 hours, maximum 24). `--anon` does not mint a link, because that mode uses the shared hosted database.

Each `test_urls` entry in the ticket's `completion.json` is printed as its own magic link, with `?redirect=` set to that page. One click signs in and opens that exact screen. Each link has its own token, so opening one does not invalidate the others. The app has to be on a `gigabyte/laravel-identity` release that follows `redirect` (`IdentityService::intendedWebPath`). Until then, those lines stay as ordinary deep links and the separate Auth bypass line still signs in at the home page.

Projects on `gigabyte/laravel-identity` get this with no extra config: the default account is the seeded `hello@gigabyte.software` user, and the route is `config('identity.magic_link_route')`. Point `auth.bypass.email` at a different seeded user if yours is not that address. Apps without the identity package print nothing. Set `auth.bypass: false` to turn the link off, or set `auth.bypass.url` to a template (`{url}`, `{email}`, `{email_query}`) when the project signs people in some other way. See `ngramx.example.yml`.

**TablePlus link:**

After a successful review or worktree (in place or `--worktree`), Ngramx prints a clickable database URL when it can see one:

```
➜ TablePlus: postgresql://postgres:postgres@127.0.0.1:5432/earl_kendrick?env=local&name=gig-1234-earl-kendrick-core
  Opens this database in TablePlus.
```

Clicking it opens TablePlus on that database. The scheme is the one TablePlus registers for the engine (`postgresql://`, `mysql://`, or `mariadb://`). Install TablePlus locally for the link to open an app; without it the URL is still there to copy.

Credentials come from the project's `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, or `DATABASE_URL`). The host is `127.0.0.1` and the port is the database port Docker published, including a worktree port offset or a recorded port remap. `--no-host-mapping` publishes nothing, so no link is printed. When `ngramx postmaclone connect` (including `--anon`) is active, the link uses that session's IDE host, port, and credentials instead of the compose database. Projects with no published SQL database print nothing.

**How worktree mode works:**

- Creates a git worktree at `.ngramx/worktrees/<ticket>-<repo>/` (e.g. `.ngramx/worktrees/gig-178-ill-kendrick/`). The folder name is the ticket slug + repository name, so it reads clearly in the Cursor title bar.
- Brings up a **separate Docker stack** with its own namespace and an automatically-chosen port offset, so it never conflicts with your main `ngramx up` or other worktrees.
- Generates a ticket-prefixed dev URL like `http://gig-178-ill-kendrick.localhost:8080`. Windows/macOS browsers resolve `*.localhost` to loopback automatically; under WSL you may still want a `/etc/hosts` line for tools inside the distro (the `ngramx up` probe does not need one).
- Copies your **parent `.env`** into the worktree and patches `APP_URL` to the worktree URL. Other values (DB creds, etc.) are safe to share because each worktree gets its own namespaced containers and volumes.
- **Reuses your already-built Docker image** (re-tags the main checkout's image for the worktree's Compose project) instead of rebuilding from scratch. `vendor/` and `node_modules/` are installed from the lockfile when the project starts.
- Adds `/.ngramx/worktrees/` to `.git/info/exclude` and `.cursorignore` so the parent checkout neither tracks nor indexes the nested worktrees.
- **Makes git work inside the worktree's containers.** A linked git worktree's `.git` is a *file* pointing at the parent repo's git dir (`gitdir: …/.git/worktrees/<name>`), which lives outside the worktree's bind mount. Left alone, any `git` command inside the container fails with `fatal: not a git repository` — and if your entrypoint runs git under `set -e`, the container crash-loops (`Restarting 128`) forever. Ngramx detects the worktree and bind-mounts the parent repo's git dir into the build-context services (app + any worker/reverb) at the **same absolute path** the pointer references, so git resolves unchanged. It also sets `GIT_CONFIG_*` / `safe.directory=*` in those services so the mounted repo doesn't trip git's "dubious ownership" guard. This is injected into the generated `docker-compose.override.yml`, so it survives every regeneration.

When you're done, run `ngramx review <ticket> --cleanup` to stop the stack (and remove its volumes) and delete the worktree in one step.

#### Compose override files

Ngramx layers compose files in a fixed order, so machine-generated and human-authored changes never fight:

1. `docker-compose.yml` — your base file.
2. `docker-compose.override.yml` — **generated and regenerated by Ngramx** on every `ngramx up` / `ngramx review` (port offsets, namespace prefixes, the worktree git mount). **Never hand-edit this file** — your changes are silently overwritten on the next run.
3. `docker-compose.user.yml` — **optional, never touched by Ngramx.** Put local customisations (extra mounts, env vars, dev-only services) here. Ngramx layers it last whenever it exists, so it wins over the generated override and survives regeneration. Commit it (or `.gitignore` it) as your project prefers.

If a crash-looping container slips through, `ngramx up` (and therefore `ngramx review`) fails fast: it detects the `Restarting`/`Exited` state (or a climbing restart count), dumps the last ~50 log lines from the offending service, and exits non-zero instead of leaving the container looping silently.

**Requires:** `fresh` and (for `--quick`) `clear` defined in `ngramx.yml` — see [Recommended commands](#recommended-commands). If the relevant command isn't defined, review falls back to a generic Laravel reset (`optimize:clear` + `migrate:fresh --seed`).

### `ngramx worktree`

Start (or continue) your own work on a ticket in an isolated git worktree with its own parallel dev environment — the "author" counterpart to `ngramx review`:

```bash
ngramx worktree 2345              # Bare number — prefixed with default_team from ngramx.yml
ngramx worktree gig-1234          # Full ticket reference
ngramx worktree gig-1234 --quick  # Skips database reset (same semantics as review --quick)
ngramx worktree gig-1234 --anon   # Worktree against the shared anonymized hosted DB
ngramx worktree gig-1234 --cursor # Opens the worktree in a new Cursor window once ready
ngramx worktree gig-1234 -c       # Shorthand for --cursor
ngramx worktree gig-1234 --cleanup  # Tears down + removes that ticket's worktree env
ngramx worktree invoice --cleanup   # Matches on folder / namespace / branch text
ngramx worktree 2 --cleanup         # Index from `ngramx status`
ngramx worktree --cleanup           # Pick from a list (including "all")
ngramx worktree                    # On main: interactive picker (managed + Claude worktrees + tickets)
```

Claude Code can create worktrees under `.ngramx/worktrees/` via optional hooks (`ngramx claude-worktree create|remove`, typically wired once in `~/.claude/settings.json`); ngramx can adopt leftovers from `.claude/worktrees/`. See [docs/claude-code-integration.md](docs/claude-code-integration.md).

This command:

1. Fetches from `origin`
2. Searches remote branches for the ticket (canonical slug, hyphen-less spelling, then bare number)
3. Uses the matching branch, prompts if multiple, or creates a new `{team}-{number}` branch from `origin/<integration>` (usually `origin/main`) when none exists
4. Creates or reuses a worktree under `.ngramx/worktrees/` and brings up a parallel dev environment (same machinery as `review --worktree`)
5. Prints the application URL, a TablePlus database URL, the worktree path, and any URLs from `.ngramx/tickets/<ticket>/completion.json`

**Options:**

- `--quick` — Run the `clear` command instead of `fresh`. Same caveats as `review --quick`.
- `--cursor` / `-c` — Open the worktree in a **new Cursor window** once the environment is ready. Requires the `cursor` CLI on your PATH; degrades gracefully with a manual command hint if not found.
- `--cleanup` — Stop the worktree's Docker stack (including its volumes) and remove its git worktree. The argument is matched against, in order of specificity: the exact worktree folder or Docker namespace, a ticket reference (`2345`, `gig-2345`, `gig2345`, or a pasted branch name), the index shown by `ngramx status`, then any fragment of a worktree or branch name. When the argument matches more than one worktree you are asked which one, instead of being told to be more specific.

  **Omit the argument** (`ngramx worktree --cleanup`) and you pick from a list of the repository's worktrees, with "All worktrees" and "Cancel" as the last two entries — removing everything is a choice you make rather than the default. With no answer available (output piped, no TTY) the prompt takes its default, which is Cancel, so nothing is removed by accident.

- `--all` — With `--cleanup`, target every worktree without asking. This is how a script says "remove them all" out loud; `ngramx worktree --cleanup -n` (`--no-interaction`) does the same for existing automation.

**Projects with no dev environment.** When `ngramx.yml` sets `dev_environment: false` (see [Configuration](#basic-structure)), `ngramx worktree` creates the git worktree only: no Docker, ports, URLs or `.env` seeding. The editor and `onWorktreeCreate` hooks still run, and `--cleanup` just removes the checkout.

When you're done, run `ngramx worktree <ticket> --cleanup` (or `ngramx review <ticket> --cleanup`) to tear down the worktree environment.

### Event hooks

Ngramx can run host commands after lifecycle events. Configure them in any of:

1. **User-level** — `~/.ngramx.yaml` (or `~/.ngramx.yml`) — personal defaults for your machine
2. **Project-level** — `.ngramx/config.yaml` (or `.yml`) — shared project overrides
3. **Project `ngramx.yml`** — optional `hooks:` block (highest precedence)

Sources are **deep-merged**. Sibling event keys are kept; when the same event appears in more than one source, the later source's command list **replaces** the earlier one.

```yaml
# ~/.ngramx.yaml
hooks:
  onPreEnvironment:
    - command: "echo Preparing {folder}"
      description: "Pre-environment setup"
  onPostEnvironment:
    - command: "echo Environment ready at {url}"
      description: "Post-environment notification"
  onReview:
    - command: "zed {path}"
      description: "Open Zed"
  onWorktreeCreate:
    - "tmux new-window -c {worktree_path}"
  onEnvironmentUp:
    - command: "echo Stack ready at {url}"
```

| Event | Fires when |
|-------|------------|
| `onPreEnvironment` | `ngramx worktree` / `ngramx review --worktree` after the branch is checked out and configured, but before environment startup begins |
| `onPostEnvironment` | `ngramx worktree` / `ngramx review --worktree` after the environment has finished starting and is fully configured, but before the database reset |
| `onReview` | `ngramx review` finishes successfully (in place, or in a worktree). Also runs after `ngramx worktree` creates or reuses a worktree. Runs any shell command, not only an editor. Also runs for `-c` in place of the built-in Cursor launcher. `--editor` replaces this list for one run. |
| `onWorktreeCreate` | `ngramx worktree` / `ngramx review --worktree` finishes successfully (create or reuse). This is the worktree-creation hook. It runs as well as `onReview`. |
| `onWorktreeCleanup` | `ngramx worktree --cleanup` or `ngramx review --cleanup` has removed a worktree. Runs once per worktree that was actually removed. `{path}` is that directory, which no longer exists. |
| `onEnvironmentUp` | `ngramx up` finishes successfully |

#### Execution order

Worktree creation runs hooks in this sequence:

```
branch checkout → onPreEnvironment → environment startup →
onPostEnvironment → database reset → onReview → onWorktreeCreate
```

**Prefer `onPreEnvironment` over `onWorktreeCreate`** for workspace setup tasks like opening editor windows or creating TMUX sessions. This lets you start working immediately while the Docker environment spins up in the background, rather than waiting for the full stack to be ready.

**Migration example** — move TMUX window creation from the end to the start:

```yaml
# Before: runs after environment is fully up (slower)
hooks:
  onWorktreeCreate:
    - "tmux new-window -c {worktree_path}"

# After: runs immediately while environment starts (faster)
hooks:
  onPreEnvironment:
    - "tmux new-window -c {worktree_path}"
```

Use `onWorktreeCreate` only for tasks that require a fully running environment (database queries, HTTP requests to the app). Use `onPostEnvironment` for tasks that need the environment running but execute before the database reset.

**Migrating from `onWorktreeCreate`?** See the [hook migration guide](docs/hook-migration-guide.md) for step-by-step instructions on moving TMUX and editor setup to `onPreEnvironment`.

`onWorktreeCreate` is the creation hook. It already runs for both `ngramx worktree` and `ngramx review --worktree`. `onReview` is the command hook from GIG-3795: leave it unset and `-c` still opens Cursor. Set it in `~/.ngramx.yaml` and both `ngramx review` and `ngramx worktree` run it, including when you pass `-c`. `--editor zed` (or `code`, `cursor`, or a full command) overrides `onReview` for a single run on either command. `onReview` stays as the name to use; it is not renamed.

`onWorktreeCleanup` is separate. It runs after each worktree is removed, including when several are cleaned up at once. A failed removal does not run the hook for that worktree. The hook's own failure is ignored unless `ignore_failure` is set to `false`, and the directory is still gone. `{path}` and `$NGRAMX_PATH` are the path that was removed. The working directory of the hook is the repository, because the worktree directory no longer exists.

`{path}` is replaced with the worktree path as its own shell argument. The same value is `$NGRAMX_PATH`, which can sit inside quotes. Other placeholders are exported the same way (`{branch}` is `$NGRAMX_BRANCH`). A command that launches an editor from WSL and returns immediately:

```yaml
hooks:
  onReview:
    - command: 'cd /mnt/c && setsid /mnt/c/Users/rob/AppData/Local/Programs/Zed/bin/zed.exe --wsl rob@Ubuntu "$NGRAMX_PATH" >> ~/.local/share/zed/launch-win.log 2>&1 < /dev/null & disown'
      description: "Open Zed on Windows from WSL"
```

Placeholders: `{worktree_path}`, `{path}`, `{branch}`, `{ticket}`, `{ticket_slug}`, `{url}`, `{repository_path}`, `{folder}`, `{project_path}`. Values substituted into the command string are shell-escaped automatically so metacharacters in branch names or paths cannot break out of the intended command.

Hook entries may be a bare string or a mapping (`command`, optional `description`, `timeout`, `cwd`, `ignore_failure`). Failures are ignored by default (`ignore_failure: true`) so a broken editor launch cannot undo a successful worktree.

### `ngramx status`

The project overview — what this repository has running, everywhere:

```bash
ngramx status
ngramx status --services   # per-service health for the environment you are in
ngramx status --json       # machine-readable, for scripts and other tools
ngramx status --no-cloud   # this machine only, skipping the Codabyte lookup
```

Prints:

- **Project** — where the main checkout lives, its branch, whether its
  environment is up, and the URL when it is.
- **Worktrees** — every worktree under `.ngramx/worktrees/` with a stable
  index, its branch, whether its environment is up, and the URL to view that
  app (its own `<ticket>.localhost` origin and port where it has one).

```
▸ Project

  path         /home/rob/projects/terrablock
  branch       main
  environment  stopped

▸ Worktrees (3)

    #   worktree              branch                status   url
    1   gig-2478-terrablock   gig-2478-invoice      stopped  —
    2   gig-2895-terrablock   gig-2895-audit        running  https://gig-2895-terrablock.localhost:8643
  ❯ 3   gig-2896-terrablock   gig-2896-show-url     running  https://gig-2896-terrablock.localhost:8743
```

Run it from anywhere in the project — the repo root, a subfolder, or inside one
of the worktrees. It always reports on the whole repository, and marks (`❯`) the
environment you are standing in. `ngramx worktree --list` prints the same view.

The per-service health table (service, running state, health) is still there
behind `--services`, and reports on the environment in the current directory.

#### Coding-agent runs

An environment worked on by a coding agent gets an extra `agent` column, read
from a `.ngramx-agent.json` file the agent runner leaves in the worktree:

```
    #   worktree              branch                status   agent      url
    1   cor-301-ngramx        cor-301               running  started    https://cor-301-ngramx.localhost:8443
    2   cor-299-ngramx        cor-299               stopped  succeeded  —
```

The column only appears once something has actually recorded a run, so it costs
nothing if you are not using one.

`started` means the runner recorded a beginning and no ending. It deliberately
does **not** say `running`: nothing keeps a file honest, and a run killed by a
reboot never gets to update its own record. Whether an agent is alive right now
is only knowable from the runner that owns the process.

Any tool can write the file. All fields are optional:

```json
{
  "source": "codabyte",
  "runId": "b3f1…",
  "sessionId": "8c2a…",
  "ticket": "cor-301",
  "issue": "COR-301",
  "issueUrl": "https://linear.app/…/COR-301",
  "startedAt": "2026-08-26T09:00:00+00:00",
  "endedAt": "2026-08-26T09:24:00+00:00",
  "outcome": "succeeded",
  "prUrl": "https://github.com/ngramx/ngramx/pull/42"
}
```

Two rules for whoever writes it. Record only facts that cannot go stale — never
a `running` flag, for the reason above. And write atomically (temp file, then
rename), because `ngramx status` may read it mid-write.

#### Cloud runs

`ngramx status` can also report the environments a [Codabyte](#ngramx-codabyte-login)
server is running for this repository, so one command covers both machines:

```
▸ Cloud (Codabyte)

    environment           branch                status   agent
    cor-410-ngramx        cor-410               running  running
    cor-388-ngramx        cor-388               stopped  interrupted
```

Here `running` in the agent column *is* trustworthy — the server derives it from
the live process rather than from a file. `interrupted` is the one state neither
source can report alone: a run that started, never recorded an ending, and has
no live process behind it. In practice, the server was redeployed mid-task.

Switch it on with an API key; the host defaults to the same one
`ngramx codabyte login` uses:

| Variable | Default |
| --- | --- |
| `NGRAMX_CODABYTE_API_KEY` | (unset — the section is hidden without it) |
| `NGRAMX_CODABYTE_API_URL` | `https://$NGRAMX_CODABYTE_HOST` |

The lookup never gets in the way of the local answer: a two-second timeout, no
retries, and any failure costs one dim `unavailable — …` line rather than an
error. `--no-cloud` skips it entirely. Repositories with no `origin` remote are
skipped too — there would be no name the server knows them by.

Requires a Codabyte deployment serving `GET /v1/runs`.

#### `--json`

For tools that drive Ngramx rather than read its output. Scraping the pretty
overview is not viable — it is ANSI-coloured, column-padded, and its wording
changes between releases — so this is the stable contract instead:

```json
{
  "schema": 1,
  "repository": { "name": "ngramx", "path": "/home/rob/projects/ngramx" },
  "project": { "name": "ngramx", "branch": "main", "running": false, "url": null,
               "namespace": null, "isCurrent": true, "portOffset": null, "agent": null },
  "worktrees": [
    { "name": "cor-301-ngramx", "path": "…", "branch": "cor-301", "running": true,
      "url": "https://cor-301-ngramx.localhost:8443", "namespace": "ngramx-cor-301-ngramx",
      "isCurrent": false, "portOffset": 1000,
      "agent": { "source": "codabyte", "issue": "COR-301", "outcome": null, "state": "started" } }
  ]
}
```

`schema` is the envelope version: check it and degrade rather than guess. New
keys may be added within a version; existing keys will not change meaning
without a bump. `cloud` is present only when a Codabyte lookup was attempted, so
"nothing running there" stays distinguishable from "we never asked". Errors are
reported in the same envelope (`{"schema": 1, "error": "…"}`) with a non-zero
exit code, so a parser is never handed prose. Works with `--services` too.

### `ngramx show-url` (alias: `ngramx url`)

Print the URL the current environment is reachable on — one plain line, ready to pipe:

```bash
ngramx show-url
ngramx url            # same thing
open "$(ngramx url)"
```

The URL follows the environment that is actually running:

- The web port is found wherever it is published — including on a proxy service
  (`nginx`, `caddy`) rather than the configured `primary_service` — and the port
  offset or per-port remap recorded in `.ngramx.lock` is applied to it.
- The port is omitted when it is the scheme's own default (`:80` for http,
  `:443` for https), and printed otherwise.
- Run from inside a worktree under `.ngramx/worktrees/`, it prints **that
  worktree's** URL (its own `<ticket>.localhost` hostname where the app answers
  to one, plus its offset port) rather than the shared canonical host.

Projects that serve more than one URL (see [Multiple endpoints](#multiple-endpoints-endpoints))
can list them all:

```bash
ngramx show-url --all           # name<TAB>url per line, primary first
ngramx show-url --endpoint pwa  # one named endpoint
ngramx show-url --json          # {"primary": "...", "pwa": "..."}
```

### `ngramx shell`

Open an interactive bash shell inside the primary service container:

```bash
ngramx shell
```

This command:
1. Reads the `primary_service` from your `ngramx.yml` configuration
2. Opens an interactive bash shell in that container
3. Allows you to run commands, debug, or explore the container environment

Perfect for:
- Debugging issues in the container
- Running ad-hoc commands
- Exploring the container's filesystem
- Interactive development

### `ngramx codabyte login`

Log in to the Codabyte server and land directly inside the container that runs
Claude Code — one command instead of `ssh` followed by `docker exec`:

```bash
ngramx codabyte login
```

Commands in the `codabyte` group can be typed with a space, as above, or with a
colon (`ngramx codabyte:login`) to match `n8n:export` and friends. `ngramx
codabyte` on its own lists what the group contains.

This command:
1. SSHes to `codabyte.gigabyte.software` as `forge`
2. Runs `docker exec` into the `coding-agent` container as the `node` user
3. Starts an interactive bash shell in `/workspace`, where the cloned repos and
   ticket worktrees live, with a prompt that names the host so you can tell a
   remote shell from a local one

Other forms:

```bash
ngramx codabyte login -- claude --version   # run one command in the container and exit
ngramx codabyte login -- tail -f /workspace/logs/global.log
ngramx codabyte login --root                # shell in as root (e.g. to run `ngramx update`)
ngramx codabyte login --server              # stop on the server, outside the container
ngramx codabyte login --server -- docker ps # inspect the stack from the host
ngramx codabyte login --dry-run             # print the ssh command instead of running it
```

Anything after `--` is forwarded verbatim, so quoting is preserved through both
the SSH and container hops.

Codabyte pushes open agent branches with the **CodaByteBot** GitHub App. The app
must be installed on each GitHub organisation that owns target repositories (for
example `ngramx` as well as `gigabyte-software`), or agent runs finish locally
but fail to publish.

The defaults match the current deployment. Override them per-invocation with
`--host`, `--ssh-user`, `--port`, `--container`, `--container-user` and
`--workdir`, or per-machine with the matching environment variables:

| Variable | Default |
| --- | --- |
| `NGRAMX_CODABYTE_HOST` | `codabyte.gigabyte.software` |
| `NGRAMX_CODABYTE_SSH_USER` | `forge` |
| `NGRAMX_CODABYTE_PORT` | (ssh default) |
| `NGRAMX_CODABYTE_CONTAINER` | `coding-agent` |
| `NGRAMX_CODABYTE_CONTAINER_USER` | `node` |
| `NGRAMX_CODABYTE_WORKDIR` | `/workspace` |

Authentication is plain SSH, so it uses whatever key or agent your `ssh` already
uses for that host — Ngramx stores no credentials of its own.

### `ngramx secure`

Generate browser-trusted SSL certificates for your local development environment using [mkcert](https://github.com/FiloSottile/mkcert):

```bash
ngramx secure
```

This command:
1. Checks that `mkcert` is installed (prints platform-specific install instructions if not)
2. Installs the local CA into your system trust store (one-time setup)
3. Reads `docker.app_url` from your `ngramx.yml` to determine the hostname
4. Generates a trusted certificate and key in the SSL directory

The generated certificates replace any existing self-signed certs, so browsers will no longer show security warnings for your local HTTPS URLs.

**Installing mkcert:**

| Platform | Command |
|---|---|
| macOS | `brew install mkcert && mkcert -install` |
| Windows (Chocolatey) | `choco install mkcert && mkcert -install` |
| Windows (Scoop) | `scoop install mkcert && mkcert -install` |
| Linux | `sudo apt install libnss3-tools && brew install mkcert && mkcert -install` |

**Configuration:**

By default, certificates are written to `docker/nginx/ssl/`. You can override this with the optional `docker.ssl_path` key in `ngramx.yml`:

```yaml
docker:
  compose_file: "docker-compose.yml"
  primary_service: "app"
  app_url: "https://myapp.localhost"
  ssl_path: "docker/nginx/ssl"  # optional, this is the default
```

**When to run:** Once per project clone. The generated certificates are typically gitignored and don't need to be regenerated unless you change the hostname.

### `ngramx postmaclone`

Create a short-lived, **anonymized** database clone for bug root-cause analysis — without giving agents (or humans) production credentials or raw PII.

Anonymization is **opt-in by column**: only columns listed under `postmaclone.tables` are rewritten. Every other column is left unchanged.

```bash
# Create clone (prefer prebuilt when configured; else backup → anonymize → .env bind)
ngramx postmaclone
ngramx postmaclone --from-prod        # skip prebuilt; full local anonymize pipeline
ngramx postmaclone --from ./backups/prod.dump
ngramx postmaclone --from 'postgresql://readonly:…@host/db'
ngramx postmaclone --replace          # destroy existing clone, then create fresh

# Emit anonymization SQL only (no provision)
ngramx postmaclone --sql --from ./backups/prod.dump -o anonymize.sql

ngramx postmaclone connect            # shared hosted DB (SSH tunnel + .env on laptops)
ngramx postmaclone disconnect         # stop tunnel, restore .env
ngramx postmaclone status
ngramx postmaclone doctor             # check op CLI + S3 env (no auto-install)
ngramx postmaclone down               # destroy ephemeral clone (do not rely on TTL)

# Factory (separate postmaclone.yml — no app checkout):
ngramx postmaclone produce --all
ngramx postmaclone produce --dataset earl-kendrick
```

**Agent contract:** `postmaclone` → investigate/fix → `postmaclone down` per bug. Do not share one long-lived clone across agents — mutations from one session poison the next. TTL (`target.ttl_hours`, default 4h) is only a safety net. The anonymized Spaces bucket is an **artifact store**: each session **copies** the object to `.ngramx/cache` and restores into a **fresh** ephemeral target — never attach multiple agents to one restored DB.

**Targets:** Neon (Postgres, needs `NEON_API_KEY`), Docker (MySQL/MariaDB/Postgres), or `remote` (DO/Neon cluster via `target.remote` host + database + credentials, legacy `target.remote.url`, or `POSTMACLONE_REMOTE_URL`). `provider: auto` (the default) picks `remote` for large artifacts when remote connection config is set, Neon for Postgres when `NEON_API_KEY` is present, otherwise Docker. **Sources:** published **prebuilt** (preferred for large DBs), local dump, S3 prod backup, or a connection string (dumped/read only — never anonymized in place).

#### Large DBs: factory produce + consumer prebuilt

Downloading and anonymizing multi‑GB Forge dumps on every laptop is untenable. Use the dedicated **[postmaclone-factory](https://github.com/gigabyte-software/postmaclone-factory)** repo (`postmaclone.yml`, not an app checkout) and a **scheduled GitHub Actions** job (or lon1 host) in the **same DO region** as Spaces:

1. Job: `ngramx postmaclone produce --all` — refuse if the raw backup prefix has no object newer than 24 hours → pull prod dump → restore **remote scratch DB** (DO Managed Database; not the ~14GB GHA runner disk) → anonymize → dump (optional `include_tables` / `exclude_tables`) → upload to a **separate anonymized bucket** + `latest.json` → refresh **shared hosted DB**. Produce logs each stage and ~10% ticks on download, sanitize, anonymize (per table), and gzip so GitHub Actions is not silent for hours.
2. App `ngramx.yml`: `postmaclone.shared` (hosted DB, primary) and/or `postmaclone.prebuilt` (artifact escape hatch) — consumer restores locally when needed, **skips anonymize**

#### Shared hosted DB: `postmaclone connect`

For day-to-day dev against the nightly anonymized database on the DO Managed cluster (no local restore):

```bash
ngramx postmaclone connect              # resolve op:// creds, SSH tunnel via Codabyte, patch .env
ngramx postmaclone connect --foreground  # passphrase-protected SSH keys (blocks until Ctrl-C)
ngramx postmaclone disconnect           # stop tunnel, restore .env
ngramx up --anon                        # connect during bring-up; ngramx down disconnects automatically
```

**Browse without a project checkout** — SSH tunnel only (no `.env` / compose changes). Uses factory `engines.*.anon` credentials from `postmaclone.yml` (walk-up, `POSTMACLONE_FACTORY_CONFIG`, or `~/.config/ngramx/postmaclone.yml`):

```bash
ngramx postmaclone tunnel --psql          # 127.0.0.1:15432 → shared Postgres cluster
ngramx postmaclone tunnel --mysql         # 127.0.0.1:13306 → shared MySQL cluster
ngramx postmaclone tunnel --psql --tunnel-disconnect
ngramx postmaclone tunnel --psql --foreground   # passphrase SSH keys
ngramx postmaclone tunnel --psql --database my_app_anon   # probe / default schema name
ngramx postmaclone tunnel --psql --local-port 15433     # when 15432 is already in use
```

A minimal `tunnel_profile: true` file (engines + optional `connect:` only) is enough; copy `postmaclone.tunnel.example.yml` to `~/.config/ngramx/postmaclone-tunnel.yml` if you do not keep a factory clone checked out. That filename is tunnel-only — `postmaclone produce` still requires a full factory `postmaclone.yml`.

- **Local developers** without a static IP: traffic goes `localhost → SSH (Codabyte) → DO Managed DB`. TablePlus/DBeaver use `127.0.0.1:<local-port>` from `ngramx postmaclone status`. Run `ssh-add` once per session if your key has a passphrase. If `OP_SERVICE_ACCOUNT_TOKEN` is set locally but you are not on a whitelisted IP, set `NGRAMX_FORCE_TUNNEL=1` to keep using the Codabyte SSH hop.
- **Codabyte / cortex-coder**: set `NGRAMX_TRUSTED_DB_EGRESS=1` and `OP_SERVICE_ACCOUNT_TOKEN` on the `coding-agent` container; `ngramx up` connects directly (droplet IP whitelisted on the cluster).
- **Config**: per-app `postmaclone.shared.database` plus shared `engines.postgres.anon.credentials` op refs (see `ngramx.example.yml`). Factory `postmaclone.yml` holds the same engine credentials for produce.

Bootstrap the workflow in a factory repo:

```bash
ngramx init-postmaclone-workflow --dataset earl-kendrick
# or: ngramx init-postmaclone-workflow   # --all datasets
```

Set repository secret `OP_SERVICE_ACCOUNT_TOKEN` (1Password service account with **read** on Tech Team Vault; **write** only if you enable rotation). Factory `target.provider: remote` uses a scratch DB on the DO cluster (`postmaclone-scratch` credentials + database name in YAML); `shared` uses `postmaclone-anon` credentials + the hosted database name. `shared.password_rotation_days` defaults to **7** (`0` disables). Produce only runs `ALTER ROLE` / `op item edit` when the `ROTATE_DATABASE_PASSWORD` env is `true` (GitHub Actions variable or secret; factory workflows default it to `false`). Rotation timestamps live in `{anonymized-bucket}/_postmaclone/credential-rotations.json` keyed by the password op ref.

`shared.ping_pong: true` builds in the idle slot (`target.remote.database` / `shared.database`) and writes `shared_database` to `latest.json` after the artifact is uploaded, instead of wiping the live copy and reloading the dump. `ngramx postmaclone connect` follows that pointer when `prebuilt.path` can read `latest.json`. `--from-artifact` keeps an existing `shared_database` and only republishes the dump — it does not wipe the other slot.

Do **not** `GRANT` the consumer (`postmaclone_anon`) on both databases. Agents have that password, and the next produce restores raw prod into idle. Scratch needs `GRANT` + `GRANT OPTION` on both slots so produce can `REVOKE` anon from idle before restore and `GRANT` it only after that copy is anonymized. Anon stays on the current live database only.

Keep prod-read and anon-write credentials separate (`op://` refs). Local Docker remains fine for small artifacts; large restores should use in-region `remote` scratch + shared hosted DB.

```yaml
# App ngramx.yml — consumer (prebuilt preferred)
postmaclone:
  engine: postgres
  prebuilt:
    source: s3
    path: "spaces://weathered-brook-anonymized-backups/earl-kendrick/"
    file: "earl_kendrick_anon.sql.gz"   # or omit file to follow latest.json
    max_age_hours: 36
    region: lon1
    endpoint: "https://lon1.digitaloceanspaces.com"
    credentials:
      key: "op://Tech Team Vault/ngramx-anon-backup-read/username"
      secret: "op://Tech Team Vault/ngramx-anon-backup-read/password"
  target:
    provider: auto
    ttl_hours: 4
```

Forge dumps land in a **shared** daily folder (`database-backups/all/YYYYMMDDHHMMSS/`) with one object per project (e.g. `earl_kendrick_prod.sql.gz`). Configure the dump basename for *this* project; Postmaclone only auto-picks the newest dated folder — never which dump inside it.

```yaml
# Full local pipeline (small DBs / --from-prod)
postmaclone:
  engine: postgres
  seed: 42
  backup:
    source: s3
    # Option A: trailing "/" + file basename
    path: "spaces://weathered-brook-object-storage/database-backups/all/"
    file: "earl_kendrick_prod.sql.gz"
    # Option B: single-line glob (equivalent)
    # path: "spaces://weathered-brook-object-storage/database-backups/all/*/earl_kendrick_prod.sql.gz"
    region: lon1
    endpoint: "https://lon1.digitaloceanspaces.com"
    # 1Password secret references (safe to commit — not the raw key)
    credentials:
      key: "op://Tech Team Vault/ngramx-db-backup-read-access/username"
      secret: "op://Tech Team Vault/ngramx-db-backup-read-access/password"
  target:
    provider: auto
    ttl_hours: 4
  tables:
    users:
      email: uniqueSafeEmail
      first_name: firstName
      # Chain formatters + literals (either form):
      # address_line_1: "{{numberBetween(1, 999)}} {{firstName}} Street"
      # address_line_1: 'numberBetween(1, 999) + " " + firstName + " Street"'
      # omit non-PII columns — they stay as-is
```

Faker values may be a single formatter (`firstName`, `uniqueSafeEmail`), a `{{formatter}}` template mixed with literal text, or a ` + `-joined expression of formatters and quoted strings. Formatter args work on simple calls, templates, and concat (`numerify("###")`, `{{numerify("###")}}`, `numberBetween(1, 999)`). Set `unique: true` on the column rule to uniquify the whole composed string.

Special formatters (not FakerPHP methods):

- `password` — bcrypt hash of `postmaclone.test_password` (default `password`)
- `clear` — empty string; use for OAuth tokens, API keys, and other secrets so clones cannot call live services
- `emailOrName` — `safeEmail` when the current cell contains `@`, otherwise a first + last name

`consistent: true` memoizes the replacement for each original value in a single run so the same email or name stays aligned across tables (for example `users.email` and `core_contacts.email`).

Missing tables and columns are skipped with a warning. Per-row JSON or UPDATE failures are also warnings; JSON cells that cannot be rewritten become `{}`. Pass `--strict` to fail the run instead.

#### JSON columns

Decode the cell, rewrite selected paths or keys, then encode it again. Structure and unlisted keys stay intact.

```yaml
tables:
  xero_tokens:
    access_token: clear
    refresh_token: clear
  xero_invoices:
    json:
      json:
        Contact.Name: company
        Contact.EmailAddress: uniqueSafeEmail
        LineItems.*.Description: sentence
    original_json:
      json:
        email: uniqueSafeEmail
        name: name
      recursive: true          # also match those keys at any depth
  campaign_distributions:
    emails:
      json_array: uniqueSafeEmail
```

`json` paths use `.` and `*` (every array element or object value at that level). `recursive: true` matches the listed keys anywhere in the document. `json_array` rewrites each scalar element of a JSON array.


**Spaces credentials (1Password):** put `op://` refs under `postmaclone.backup.credentials` in `ngramx.yml` (safe to commit). Item: **Tech Team Vault** → `ngramx-db-backup-read-access`. Plaintext keys in YAML are rejected.

```bash
ngramx postmaclone doctor   # auth + restore checks (prod roles/ACLs are stripped; clone login owns data)
ngramx postmaclone          # resolves refs via `op read` when a session (or service account) is available
```

| Who | How to authenticate |
|-----|---------------------|
| Human on **WSL** (typical for us) | Install [op](https://developer.1password.com/docs/cli/get-started/) **inside the distro**. Once: `op account add` (sign-in address `gigabytesoftware.1password.com`). Each new shell/tmux pane: ngramx runs `op signin` for you on interactive commands (connect, doctor reads, etc.), or run `eval $(op signin)` yourself. ngramx **never** reads your 1Password password — op prompts on `/dev/tty` directly. |
| Human on macOS / native Linux | Prefer **1Password app → Developer → Integrate with 1Password CLI**, or the same `op account add` / `eval $(op signin)` flow. |
| Agent / CI | Ask an admin for a [service account](https://developer.1password.com/docs/service-accounts/) with **read and write** on Tech Team Vault (write required for nightly shared DB password rotation), then `export OP_SERVICE_ACCOUNT_TOKEN=…` (non-interactive; no `op signin`). |
| Skip 1Password | Export `POSTMACLONE_S3_KEY` / `POSTMACLONE_S3_SECRET` (or `AWS_*`), or use `--from ./local.dump` / a connection URL. |

When `credentials` `op://` refs are present in YAML they are preferred over `POSTMACLONE_S3_*` / `AWS_*` so read vs write keys stay distinct. Env vars remain the fallback when no refs are configured.

**Docker target networking:** Postmaclone does **not** write `docker-compose.override.yml`. It stops the compose `db` service, attaches the clone to the project network with DNS alias `db` (so hardcoded `DB_HOST=db` keeps working), and updates mounted `.env` credentials only. Host-side tools use `127.0.0.1` and the published port. Bring the stack up (`ngramx up`) before a standalone `postmaclone` so the network exists.

`ngramx postmaclone down` and `ngramx down` remove the clone and start the real `db` service again; `ngramx down` also restores `.env` and tears down compose with `--remove-orphans`.

### Custom Commands

Run custom commands directly by name:

```bash
# Run a custom command
ngramx test

# List all available commands
ngramx list
```

Define custom commands in your `ngramx.yml`:

```yaml
commands:
  test:
    command: "php artisan test"
    description: "Run test suite"
    success: "All tests passed"
  
  migrate:
    command: "php artisan migrate"
    description: "Run database migrations"
```

Your custom commands will appear alongside built-in commands and support tab completion!

### Parallel commands

If you want a single user command to fan out into several sub-commands that run concurrently, provide a list under `command:` instead of a string. Each entry runs inside the container at the same time and every sub-command must succeed for the command itself to succeed.

```yaml
commands:
  validate:
    command:
      - "composer validate --strict"
      - "vendor/bin/phpstan analyse src tests --level=8"
      - "vendor/bin/phpunit"
    description: "Run composer, phpstan and phpunit in parallel"
    timeout: 180
```

While the commands run, Ngramx shows a live panel with one row per sub-command in the form `<label>: <last log line>`. Labels are auto-derived from the first token of each command (e.g. `vendor/bin/phpstan analyse …` → `phpstan`); duplicate labels get `#2`, `#3` suffixes. Rows disappear as each sub-command finishes, and once they're all done the panel is cleared and the command reports completion.

If any sub-command fails or times out, every sub-command still runs to completion; Ngramx then prints a per-command status summary, shows the tail of the failed command's output, and the overall command exits with a non-zero status.

The list form is only supported for entries under `commands:`. Setup steps in `setup.pre_start` / `setup.initialize` continue to run sequentially, one `command:` string per entry.

#### Sequential lists (`parallel: false`)

The parallel default is only safe for **independent** sub-commands. When steps have ordering dependencies — install deps, then migrate, then clear caches — running them concurrently races. For example, on the database cache/session driver, `php artisan cache:clear` issues `delete from "cache"` and intermittently fails with `relation "cache" does not exist` because a concurrent `migrate:fresh` is mid-flight dropping and recreating tables; likewise an asset build can fail against half-installed dependencies.

Set `parallel: false` to run the list **one step at a time, in declaration order, stopping at the first failure**:

```yaml
commands:
  fresh:
    command:
      - "composer install --no-interaction"
      - "npm install && npm run build"
      - "php artisan migrate:fresh --seed --force"
      - "php artisan optimize:clear"
    description: "Install deps, build assets, rebuild the database, clear caches"
    parallel: false
    timeout: 600
```

Each step is printed as `[n/total] <command>` with its output streamed live; if a step fails, the remaining steps are skipped and the command exits non-zero. `parallel` only applies to the list form (it's an error to set it on a single-string `command:`).

### Recommended commands

Ngramx expects two lifecycle commands to be defined in every project so that `ngramx rebuild` and `ngramx review` can drive your environment consistently. If either is missing, Ngramx prints a warning on every invocation.

```yaml
commands:
  clear:
    command: "composer install && php artisan optimize:clear"
    description: "Fast sync after switching branches (install deps, clear caches — no DB changes)"

  fresh:
    command: "composer install && php artisan migrate:fresh --seed && php artisan optimize:clear"
    description: "Reset database from scratch (drop tables, re-migrate, re-seed, install deps, clear caches)"
```

- **`fresh`** is the default for `ngramx review` and is what `ngramx rebuild` runs after containers are back up. It does a full database reset so you always get a known-good state.
- **`clear`** is used by `ngramx review --quick`. It deliberately does **not** run migrations or seed data — it only installs deps and clears caches. Use it when you're reviewing branches that don't touch the database. If a branch has schema or seed changes, stick with the default `fresh`, since running migrations alone won't re-seed the new data.

## n8n Workflow Management

Ngramx CLI provides commands to manage n8n workflows, including exporting, importing, and normalizing credentials across different n8n instances.

### Prerequisites

All n8n commands require configuration in your `.env` file:

```env
NGRAMX_N8N_HOST=http://localhost
NGRAMX_N8N_PORT=5678
NGRAMX_N8N_API_KEY=your-api-key-here
```

The commands will prompt you for any missing values on first run.

### `ngramx n8n:export`

Export workflows from a running n8n instance to JSON files:

```bash
ngramx n8n:export              # Export all workflows
ngramx n8n:export --force      # Overwrite existing files
```

**What it does:**
1. Connects to the n8n instance specified in `.env`
2. Fetches all workflows via the n8n API
3. Saves each workflow as a JSON file in the directory specified by `n8n.workflows_dir` in `ngramx.yml`

**Configuration:**

Add to your `ngramx.yml`:

```yaml
n8n:
  workflows_dir: "./.n8n"  # Directory to save exported workflows
```

**Output:**
- Each workflow is saved as `{workflow-name}.json` in the workflows directory
- Files are skipped if they already exist (unless `--force` is used)

### `ngramx n8n:import`

Import workflows from JSON files into a running n8n instance:

```bash
ngramx n8n:import              # Import all workflows from workflows directory
ngramx n8n:import --force     # Overwrite existing workflows with same name
```

**What it does:**
1. Reads all `.json` files from the workflows directory
2. For each workflow:
   - If a workflow with the same name exists: updates it (unless `--force` is needed)
   - If no workflow exists: creates a new one
3. Cleans workflow data to remove read-only fields before sending to API

**Configuration:**

Uses the same `n8n.workflows_dir` configuration as export.

**Output:**
- Shows progress for each workflow being imported
- Reports any errors encountered during import

### `ngramx n8n:normalise`

Normalize workflow credentials by mapping them to credentials in a target n8n instance. This is essential when moving workflows between environments where credential names or IDs differ.

```bash
# Basic usage - validate and patch credentials
ngramx n8n:normalise workflow.json

# Output to file
ngramx n8n:normalise workflow.json --output patched-workflow.json

# Use credential mapping file
ngramx n8n:normalise workflow.json --map credentials.map.json

# Dry run - see what would change without modifying
ngramx n8n:normalise workflow.json --dry-run

# Validation only - don't patch, just check
ngramx n8n:normalise workflow.json --no-patch

# JSON report for CI/CD
ngramx n8n:normalise workflow.json --report json

# Non-strict mode - don't exit on errors
ngramx n8n:normalise workflow.json --no-strict
```

**What it does:**

1. **Extracts credentials** from the workflow JSON file
   - Identifies all credential references in workflow nodes
   - Builds a set keyed by `type:name` (e.g., `postgres:prod-db`)
   - Tracks which nodes use each credential (for helpful error messages)

2. **Fetches credentials** from the target n8n instance
   - Lists all credentials from the target n8n via API
   - Builds a lookup map: `(type, name) → [credentials]`

3. **Validates** credentials
   - Checks if all required credentials exist in target
   - Detects duplicate credentials (same type:name on target)
   - Reports missing credentials with node context
   - Exits with error code if strict mode is enabled (default)

4. **Patches credential IDs** into the workflow JSON
   - Updates credential IDs in workflow nodes to match target instance
   - Preserves credential names (useful for diffing and human readability)
   - Uses mapped credential names if `--map` is provided

5. **Outputs** the patched workflow
   - Writes to file (if `--output` specified) or stdout
   - Provides human-friendly or JSON reports

**Output Behavior:**

- **When using `--output <file>`**: Report is displayed in the console, and the patched workflow JSON is written to the specified file
- **When outputting to stdout** (no `--output`): Report is suppressed, and only the clean patched workflow JSON is written to stdout (perfect for piping/redirection)
- **When using `--no-patch`**: Only the validation report is shown (no workflow JSON output)
- **When using `--dry-run`**: Report is shown, but no workflow JSON is written

**Examples:**

```bash
# Output clean JSON to stdout (report suppressed) - good for piping
ngramx n8n:normalise workflow.json > patched.json

# Output to file with report in console
ngramx n8n:normalise workflow.json --output patched.json

# Validation only - just see the report
ngramx n8n:normalise workflow.json --no-patch
```

**Options:**

- `workflow` (required): Path to workflow JSON file
- `--map, -m <file>`: Path to credential mapping JSON file (see below)
- `--output, -o <file>`: Output file path (default: stdout, suppresses report)
- `--dry-run`: Show what would change without writing output
- `--no-patch`: Only validate, don't patch credentials (shows report only)
- `--report <format>`: Report format - `json` or `text` (default: `text`)
- `--no-strict`: Don't exit on missing/duplicate credentials (strict mode is on by default)

**Credential Mapping (`--map`)**

The `--map` option allows you to map credential names from your workflow to different credential names in the target n8n instance. This is essential when credential names differ between environments.

**Map File Format:**

The map file is a JSON object where:
- **Key**: Source credential key in format `type:name` (from workflow)
- **Value**: Target credential key in format `type:name` (in target n8n)

**Example `credentials.map.json`:**

```json
{
  "postgres:prod-db": "postgres:prod-db-v2",
  "stripeApi:billing": "stripeApi:stripe-prod",
  "httpBasicAuth:api-auth": "httpBasicAuth:api-auth-prod",
  "slackApi:notifications": "slackApi:slack-prod"
}
```

**How Mapping Works:**

1. **Name Resolution**: When a credential is found in the workflow, the command first checks if a mapping exists for that credential key
2. **Target Lookup**: If a mapping exists, it looks up the mapped credential name in the target n8n instance instead of the original name
3. **ID Patching**: The workflow nodes are updated with the credential ID from the mapped credential, while the original credential name is preserved in the workflow JSON

**Example Usage:**

**Scenario**: Your workflow references `postgres:prod-db`, but the target n8n instance has it named `postgres:prod-db-v2`.

**Without mapping:**
```bash
ngramx n8n:normalise workflow.json
# ❌ Error: MISS postgres:prod-db used by: Read Customers, Upsert Customer
```

**With mapping:**
```bash
# credentials.map.json
{
  "postgres:prod-db": "postgres:prod-db-v2"
}

ngramx n8n:normalise workflow.json --map credentials.map.json
# ✅ Success: Maps postgres:prod-db → postgres:prod-db-v2 → finds credential ID
# ✅ Patches workflow: Updates credential ID, keeps name as "prod-db"
```

**Example Output (Text Format):**

```
normalise: target http://localhost:5678
found 7 credential refs in workflow

OK   postgres:prod-db (id 12) used by: Read Customers, Upsert Customer
OK   slackApi:slack-notifications (id 44) used by: Notify Ops
MISS stripeApi:billing used by: Charge Card

error: 1 missing credential
hint: create credential "billing" of type "stripeApi" in target n8n, or provide --map
```

**Important Notes:**

- The workflow credential **name remains unchanged**; only the credential **ID** is updated
- The **original workflow file is never modified**; output goes to a new file or stdout
- Mapping is one-way: source → target
- If a mapped credential doesn't exist in the target, it will be reported as missing
- Mappings can help disambiguate duplicate credentials by explicitly specifying which target credential to use
- Strict mode (default) exits with error code if any credentials are missing or duplicated
- Use `--report json` for CI/CD integration and programmatic parsing
- When outputting to stdout (no `--output`), the report is suppressed to keep JSON clean for piping

## Configuration

### Basic Structure

```yaml
version: "1.0"  # Required

docker:
  compose_file: "docker-compose.yml"  # Required: Path to docker-compose file
  primary_service: "app"              # Required: Main service to run commands in
  wait_for:                           # Optional: Services to wait for
    - service: "db"
      timeout: 60
    - service: "app"                  # Real readiness, not just "running"
      timeout: 300
      healthcheck: true               # Prefer the container's Docker healthcheck if defined
      ready_command: "php artisan --version"  # Must exit 0 inside the container
      ready_log: "is ready!"          # Regex matched against the container logs

setup:
  pre_start:    # Optional: Commands to run on host before docker-compose up
    - command: "cp .env.example .env"
      description: "Create environment file"
      ignore_failure: true
    # Declared `secrets` are exported into these host commands so `$NOVA_LICENSE_KEY`
    # (and the rest) expand even when they live only in `.env`.
      
  initialize:   # Optional: Commands to run in container after services start
    - command: "composer install"
      description: "Install dependencies"
      timeout: 300
      retry: 2

commands:       # Optional: Custom commands
  test:
    command: "php artisan test"
    description: "Run test suite"
```

### Projects without a dev environment

Tooling that has no Docker stack of its own (for example the orchestrator itself) can opt out:

```yaml
version: "1.0"
dev_environment: false   # Optional, default true
```

With `dev_environment: false` the `docker`, `setup` and `commands` sections must be omitted. `ngramx up` and `ngramx down` print a notice and exit 0; `shell`, `logs`, `rebuild`, `show-url`, `secure` and `review` (without `--worktree`) print it and exit 1. `ngramx worktree` still creates and removes worktrees, without any environment. The Gigabyte harness opens such worktrees with an agent and a local shell, and no `ngramx shell` pane.

### Command Properties

- `command` (required): The command to execute. Host `pre_start` commands receive
  every declared `secrets` value in their environment (shell first, then `.env`).
- `description` (required): Human-readable description
- `timeout` (optional, default: 600): Timeout in seconds
- `retry` (optional): Number of times to re-run the command after a failure.
  **Leave it out and ngramx decides for you** — see [Automatic retries](#automatic-retries)
  below. Set it to force retries on *any* failure, or to `0` to never retry.
- `ignore_failure` (optional, default: false): Continue even if command fails
- `success` (optional): Text printed to stdout when a custom `commands:` entry
  completes successfully. When omitted, ngramx prints the default
  `Command completed successfully (Xs)` line.

### Automatic retries

Commands fail for two very different reasons, and ngramx treats them
differently rather than blindly re-running everything:

- **The command is unhappy** — a failing test, a bad migration, a syntax error.
  Reported immediately. Re-running it would only triple the wait before you see
  the same failure.
- **The environment was not ready** — the container had just been recreated, a
  sibling step was still installing dependencies, the database socket was not
  accepting connections yet, a bind mount had gone stale. Retried automatically
  (twice by default, waiting 3s then 6s), because these almost always pass on
  the next attempt.

This applies to single commands, sequential lists (`parallel: false`),
`setup.initialize` steps, and parallel groups. Parallel groups additionally
retry *any* failure, because sub-commands racing each other surface as whatever
error the not-yet-finished dependency happens to produce — and only the
sub-commands that failed are re-run, never the ones that already succeeded.

If the failure says the container itself is unusable — it has exited, or it is
holding a bind mount whose source directory was deleted and recreated, which
leaves every command with a working directory that resolves to nothing — ngramx
recreates the primary service once, waits for it to be ready, and then retries.
Retrying inside a container in that state can never succeed.

Setting `retry:` explicitly overrides the classification: that command is
retried that many times whatever the reason it failed, and `retry: 0` disables
retries for it entirely.

### Readiness Probes (`wait_for`)

Before running post-up commands (`fresh`, `clear`, custom commands) and during
`review` / `review --worktree`, Ngramx waits for each `wait_for` service to be
**genuinely ready** — not merely "running". A container often reports `running`
within a couple of seconds while its entrypoint is still installing
dependencies, running migrations, or building assets for minutes. Firing
`docker compose exec` at it during that window fails with errors like
`service "app" is not running` or races migrations.

Each `wait_for` entry supports:

- `service` (required): Compose service name to wait for.
- `timeout` (required): Per-service readiness budget in seconds.
- `healthcheck` (optional, default: false): Prefer the container's Docker
  healthcheck (`.State.Health.Status == healthy`) when one is defined.
- `ready_command` (optional): A command that must exit `0` inside the container,
  e.g. `php artisan --version`. Retried with backoff until it succeeds.
- `ready_log` (optional): A regular expression matched against the container's
  recent logs, e.g. `is ready!`.

Probes are evaluated in priority order: `healthcheck` → `ready_command` →
`ready_log`. When none are configured, Ngramx auto-uses a Docker healthcheck if
the container declares one, otherwise it falls back to the weak "running" signal
and warns that readiness is not actually being verified.

```yaml
wait_for:
  - service: app
    timeout: 300
    healthcheck: true
    ready_command: "php artisan --version"
    ready_log: "is ready!"
```

**Crash-loop detection:** while waiting, if a target (or any other) container
enters `Restarting`/`Exited`/`Dead` or its restart count climbs, Ngramx aborts
immediately, dumps the last ~50 log lines from that container, and exits
non-zero — instead of hanging or firing exec commands at a dead container.

The legacy `wait_for: [{ service, timeout }]` shape continues to work unchanged.

### Multiple endpoints (`endpoints`)

Some repositories serve more than one browser-facing URL: a Laravel app plus a
PWA on a Vite dev server, or an apache container with `www`, `api`, `supplier`
and `customer` vhosts. `docker.app_url` stays the **primary** URL; declare the
rest under `docker.endpoints`:

```yaml
docker:
  app_url: "http://earl-kendrick.localhost"
  # Env vars kept pointed at the primary URL. Placeholders: {url} {scheme}
  # {host} {port} {origin}, and {url.<name>} etc. for any endpoint
  # ({url.primary} is app_url). {port} is always numeric.
  env:
    REVERB_HOST: "{host}"
    REVERB_PORT: "{port}"
  endpoints:
    api: "http://api.earl-kendrick.localhost"      # shorthand: url only
    pwa:
      url: "http://localhost:5173"
      service: pwa                                  # compose service serving it (default: primary_service)
      file: ".env"                                  # env file to write into (default: .env)
      env:
        VITE_API_BASE_URL: "{url.primary}"
        EK_PWA_PORT: "{port}"
```

What Ngramx does with them:

- **Ports** — every endpoint follows the same port offset / per-port remap as
  the primary, so a parallel stack's PWA on `5173` is reported (and reachable)
  on `5373`.
- **Worktrees** — each endpoint gets its own origin, `<name>.<ticket>.localhost`
  (the primary keeps `<ticket>.localhost`). Host-routed apps get a vhost alias
  added on the vhost serving that endpoint's canonical host; https endpoints
  are added to the worktree's mkcert certificate.
- **Env seeding** — `docker.env` and each endpoint's `env` are written into the
  named env file before the stack starts (compose interpolates `${VAR}` from
  `.env`; Vite bakes `VITE_*` in at boot) and again after the worktree
  hostnames are decided. Only the listed keys are touched. A missing file is
  copied from the parent checkout or the neighbouring `.example`. Endpoint
  services whose env changed post-start are recreated so they pick it up.
- **Output** — `up` lists every endpoint; `show-url --all|--endpoint|--json`
  prints them; hooks receive `{url.<name>}` placeholders; completion.json
  `test_urls` are rewritten onto the endpoint they were written against
  (a `:5173` PWA link follows the PWA into the worktree, not the Laravel app).

Endpoint names are DNS labels (lowercase letters, digits, hyphens); `primary`
is reserved.

### Agent instructions and skills (`agents`)

Ngramx distributes a short, generic index of skills into each project.
`ngramx sync-agents` — also run as part of `ngramx up` — regenerates that
index and the skill files from the bundled templates.

Generated files live in the agent folders and are gitignored. Hand-written
rules and skills in those same folders stay version-controlled. Top-level
`AGENTS.md` is project-owned: Ngramx does not write it, and a previously
dumped managed block is removed on the next sync.

```yaml
agents:
  # Where the short skill index is written.
  # Valid: cursor_rules, claude_md, copilot_instructions
  # `agents_md` is still accepted and ignored, so older configs keep loading.
  # Default: [cursor_rules, claude_md]
  targets:
    - cursor_rules          # .cursor/rules/ngramx.mdc (gitignored)
    - claude_md             # .claude/rules/ngramx.md (gitignored)
    - copilot_instructions  # .github/copilot-instructions.md (gitignored)

  # Where skill folders are copied, under an ngramx- prefix.
  # Valid: cursor, claude
  # Default: [cursor, claude]
  skills:
    - cursor                # .cursor/skills/ngramx-<name>/SKILL.md
    - claude                # .claude/skills/ngramx-<name>/SKILL.md
```

- Omit the whole `agents:` block to accept the defaults.
- The index is a list of one-line skill summaries. The instructions themselves
  live in the generated skill files.
- `.gitignore` gains a managed block that ignores only those generated paths.
  A hand-written `.cursor/rules/review.mdc` or `.cursor/skills/my-skill/` is
  not ignored.
- Unknown values are rejected at load time, so a typo fails fast rather than
  silently skipping a target.

## Tab Completion

Tab completion is automatically installed by the install script. To set it up manually, see [COMPLETION.md](COMPLETION.md).

## Development

### Docker Development Environment (Recommended)

Ngramx CLI uses itself for development! Simply run:

```bash
# Start the development environment
./bin/ngramx up

# Run tests
./bin/ngramx test

# Run static analysis
./bin/ngramx phpstan

# Fix code style
./bin/ngramx cs-fix

# Build the PHAR
./bin/ngramx build

# Run all validation checks
./bin/ngramx validate

# Open a shell in the container
./bin/ngramx shell
```

All PHP dependencies, extensions (including Xdebug for coverage), and tools are pre-configured in the Docker container.

### Local Development (Without Docker)

If you prefer to develop without Docker:

**Requirements:**
- PHP 8.2 or 8.3
- Composer
- PHP extensions: mbstring, xml, curl
- Xdebug (optional, for code coverage)

```bash
# Install dependencies
composer install

# Run tests
composer test

# Run static analysis
composer phpstan

# Fix code style
composer cs-fix
```

### Building from Source

See [BUILD.md](BUILD.md) for detailed instructions on building the PHAR.

### Release

See [RELEASE.md](RELEASE.md) for details on how releases work.

## Contributing

Contributions are welcome! Please read [CONTRIBUTING.md](CONTRIBUTING.md) for details on our development workflow.

**Quick start for contributors:**
```bash
./bin/ngramx up      # Start dev environment
./bin/ngramx test    # Run tests
./bin/ngramx validate # Run all checks
```

This project follows PSR-12 coding standards and uses PHP 8.2+ features. See [dev-docs](dev-docs/) for additional documentation.

## License

See [LICENSE](LICENSE) file for details.
