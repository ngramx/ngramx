# GIG-4965: ngramx worktree: use an existing branch when given its exact name

## Summary

`ngramx worktree feat/retire-nova-flux` slugged the argument as a ticket, missed the existing branch and created a fresh one from the integration branch. An argument that is exactly an existing local or `origin/` branch name is now used as if `--branch=<name>` had been passed.

## Requirements

- Exact existing branch name (local or origin) is used and reports "Using the requested branch".
- Ticket-style arguments (`4964`, `gig-4964`) behave as before; a ticket matching no branch still creates a new branch.
- A test covers an exact branch-name argument.

## Changes

- `WorktreeCommand`: before the ticket search, treat a non-ticket-shaped argument that exactly names an existing branch as the pinned branch. The worktree folder is still derived by slugging (slashes become dashes).
- `GitRepositoryService::remoteTrackingBranchExists()` made public (exact-match check); also used for the `--branch` "known branch" check.
- Tests for exact remote and local branch names.
