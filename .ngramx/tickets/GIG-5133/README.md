# GIG-5133: Install Claude, Cursor, and git hooks for local linear state emits

## Summary

Install opt-outable, non-destructive Claude/Cursor/git hooks via `ngramx sync-agents` / `ngramx init` that call the GIG-5132 emit client (`ngramx linear hook` / emit helpers). Author sessions acquire/release leases with debounce; review checkouts stay silent unless an explicit re-prompt claims the ticket.

## Requirements

- Via `sync-agents` / `init` (opt-outable, never destructive to existing hooks):
  - Claude Code / Cursor hooks calling `ngramx linear hook <event>` for SessionStart, prompt/tool activity, notification, and stop — only when worktree mode is `author` (or explicit re-prompt in review).
  - Debounce ~60–90s grace on Stop before releasing a lease; ignore trivial read-only turns unless >~10s or files are modified.
  - Plain git `post-commit` / `pre-push` on a ticket branch when mode ≠ `review` emit `work.started` once per branch (local cache).
  - Document review-mode silence and re-prompt → `In Progress (agent)`.
- Acceptance: author sessions lease via emit client; review silent on checkout/chat alone; debounced Stop; git hooks installable/skippable without clobbering.

Depends on GIG-5132 (merged). Spec: Linear State Machine architecture plan.

## Changes

- Ticket folder created; branch `gig-5133-install-claude-cursor-and-git-hooks-for-local` from `origin/main`.
- Added `ngramx linear hook` (`HookCommand` + `HookHandler` + `HookStateStore` + `TicketKeyResolver`) with 75s Stop debounce, trivial-turn filter, review-mode silence / re-prompt claim.
- `AgentHooksSynchronizer` merge-installs `.claude/settings.local.json` + `.cursor/hooks.json`; `GitHooksInstaller` prepends marked `post-commit` / `pre-push` (stdin drained for the ngramx call so LFS/original hooks still see refs).
- Wired through `agents.hooks` (default claude/cursor/git), `sync-agents --no-hooks`, `init --skip-hooks`; implicit per-command sync does not touch hooks.
- Documented review-mode / re-prompt behaviour in start-ticket + ticket-conventions skills.
- Bugbot/PHPStan follow-up: agent hooks require explicit `author` mode (fixes in-place review); git hooks prepend + honour `core.hooksPath` / broader shell shebangs / never chmod empty existing hooks; locked hook-state CAS for stop flush; flush-stop uses Stop-captured ticket after branch switch; lease cleared only after `agent.finished`; HookCommand soft-catches store failures (always exit 0).
