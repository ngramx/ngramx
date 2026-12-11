# GIG-5132: Add ngramx linear emit client, worktree mode, and strip LLM status writes

## Summary

Thin local client for the central Linear state machine (plan §5.3 + Phase 4): `ngramx linear emit` / `status`, durable author/review worktree mode, offline event spool, and skill templates that stop LLMs from mutating Linear status.

## Requirements

- `ngramx linear emit <event>` and `ngramx linear status <ticket>` POST to `NGRAMX_STATE_URL` (default `https://cortex.coder.gigabyte.software/api/linear-state/events`) with `NGRAMX_STATE_TOKEN` from env, `~/.config/ngramx/config.json`, or `op://` via `OpSecretReader`.
- Always non-blocking / fast-fail (~2s), safe to detach from hooks so git/Claude/harness UX never waits on the network.
- Local spool at `~/.cache/ngramx/linear-events.jsonl` that flushes pending events on the next invocation (event_id / dedupe friendly; no duplicate storms).
- Worktree mode marker on disk:
  - `ngramx worktree <ticket>` writes `.ngramx/worktree-mode = author` and emits `work.started`.
  - `ngramx review <ticket>` writes `.ngramx/worktree-mode = review` and never emits `work.started` / `agent.*` unless explicit re-prompt / `--claim`.
- Update `sync-agents` skill templates (`ngramx-start-ticket`, `ngramx-ticket-conventions`, `ngramx-create-pr`) to forbid LLMs calling Linear MCP to change ticket status.
- Unit/integration coverage for mode gating and spool flush.

## Changes

- Added `Ngramx\LinearState` client: `StateConfig`, `StateClient`, `EventSpool`, `EventEmitter`, `WorktreeMode` (token from env / `~/.config/ngramx/config.json` / `op://`, ~2s fast-fail, JSONL spool with eventId dedupe).
- Wired `ngramx linear emit` and `ngramx linear status` (`linear` command group).
- `ngramx worktree` writes `.ngramx/worktree-mode=author` and emits `work.started`; `ngramx review` writes `review` and only emits `agent.started` with `--claim`.
- Stripped Linear MCP status writes from `templates/skills/{start-ticket,ticket-conventions,create-pr,update-pr}`.
- Unit tests for mode gating, spool flush/dedupe, config resolution, and emit CLI.
- Review/CI fixes: prefer normalized ticket arg for issue keys; keep 401/403/408 in spool; spool on failed op:// (2s fast `op read`); drain+lock spool; walk up for worktree-mode; exclude via linked-worktree common git dir; skip persisting review mode on in-place main checkout; PHPStan `json_encode` casts in tests.
- CI fix: when `homeDirectory` is injected, ignore `XDG_CONFIG_HOME` / `XDG_CACHE_HOME` so fixture config is read under the test home on GitHub Actions.
