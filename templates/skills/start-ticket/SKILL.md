---
name: start-ticket
description: >-
  Start work on a Linear ticket: create the branch, set up the ticket folder,
  fetch ticket data. Use when the user says "start work on", "pick up", "begin",
  or references a ticket ID like GIG-1234, COR-99, VF-42.
---

# Start Work on a Ticket

## Branch naming

Create a branch named `[ticket-id]-[short-title-in-kebab-case]`, e.g. `gig-1599-pwa-rebranding-app-name-logo-favicon`.

- Use the lowercase ticket identifier as the prefix (e.g. `gig-1599`, `core-42`, `cor-223`).
- Follow the prefix with a short, kebab-cased description drawn from the ticket title.
- If there is no ticket, agree a short identifier with the user before branching (for example `chore-logging-tidy`).

Branch from the project's default integration branch (typically `origin/main`).

## Feature branch upstream

**Never** create the branch with `git checkout -b <branch> origin/main` or `git switch -c <branch> origin/main`. Git then sets upstream to `origin/main`, and a bare `git push` updates `main`.

Use one of:

```bash
git fetch origin
git checkout -b [ticket-id]-[short-title] origin/main --no-track
```

or update local `main` and run `git checkout -b [ticket-id]-[short-title]` with no start-point.

First publish with `git push -u origin HEAD` only.

## Set up the ticket folder

Create `.ngramx/tickets/[ticket-id]/` at the repo root with:

### README.md

```markdown
# [ticket-id]: [ticket title]

## Summary

[Brief summary of what is in this ticket.]

## Requirements

[Description from the ticket / the user's brief.]

## Changes

[Running log of the changes being made.]
```

### ticket.json

If the ticket exists in Linear, fetch the ticket data using the Linear MCP and save it as `ticket.json`. Omit for non-Linear work.

## Linear status — do not mutate via MCP

**Never** change Linear issue status with the Linear MCP (`save_issue` state/status writes). The central state machine owns status.

When you begin authoring work (not a passive review):

- Prefer `ngramx worktree <ticket>` (writes `.ngramx/worktree-mode = author` and emits `work.started`), or
- Run `ngramx linear emit work.started <ticket>` once from an author checkout.

Installed Claude/Cursor hooks (`ngramx sync-agents`) then emit `agent.started` / heartbeats / debounced `agent.finished` while you work. Review checkouts stay silent until an explicit re-prompt claims the ticket.

Soft-skips when `NGRAMX_STATE_TOKEN` is unset. Reading the ticket (fetch title/description into `ticket.json`) is fine.

## Workflow

1. Fetch the ticket from Linear (if applicable) to understand requirements. Do **not** write status.
2. Announce work via `ngramx worktree` / `ngramx linear emit work.started` when authoring (skip for non-Linear work).
3. Create and checkout the branch from `origin/main` **with `--no-track`** (see Feature branch upstream above).
4. Create the `.ngramx/tickets/[ticket-id]/` folder with `README.md` and `ticket.json`.
5. Commit the ticket folder as the first commit on the branch.
6. Summarise the ticket requirements back to the user and confirm the approach before starting implementation.
