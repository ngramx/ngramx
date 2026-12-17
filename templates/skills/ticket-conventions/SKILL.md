---
name: ticket-conventions
description: >-
  Record ticket work in .ngramx/tickets and commit completion.json before opening a pull request. Use when working a tracked issue or preparing its completion record.
---

# Ticket and PR conventions

## Linear issue status — do not mutate via MCP

- **Never** change Linear issue status with the Linear MCP (`save_issue` state/status). The cortex-coder state machine is the only automated writer; local surfaces use `ngramx linear emit` / `ngramx linear hook` / `ngramx worktree` / `ngramx review`.
- Do **not** "fix" status on every prompt. Reading a ticket is fine; writing status fights the state machine and review-mode checkouts.
- After you **create or update a pull request**, leave Linear status alone — PR/CI/Devin facts drive resting state.
- **Review mode:** `.ngramx/worktree-mode = review` (from `ngramx review`) keeps Claude/Cursor/git hooks silent. An explicit re-prompt in that checkout claims the ticket (`agent.started`) and moves resting state toward `In Progress (agent)`.

## Ticket folder

Every ticket gets a `.ngramx/tickets/[ticket-id]/` directory at the repo root containing:

- `README.md` — ticket title, short summary, requirements, and running notes. Use this template:

  ```markdown
  # [ticket-id]: [ticket title]

  ## Summary

  [Brief summary of what is in this ticket.]

  ## Requirements

  [Description from the ticket / the user's brief.]

  ## Changes

  [Running log of the changes being made.]
  ```

- `ticket.json` — raw Linear ticket data (if the ticket exists in Linear). Omit for non-Linear work.
- `completion.json` — see below.

## Completion record

When work on the ticket is complete, add `.ngramx/tickets/[ticket-id]/completion.json`. **Commit and push this file before opening the PR** — automated reviewers inspect the head commit at PR-open time, so a follow-up commit that only adds `completion.json` triggers false "missing completion.json" comments. Use `pr_url: ""` until `gh pr create` returns the URL, then update and push. This file **must** be valid JSON matching this exact schema — do not use markdown, do not add extra keys, do not omit required fields:

```json
{
  "title": "GIG-123: Invoice PDF Export With Custom Templates",
  "description": "Adds PDF export to the invoice detail page with support for custom Blade templates.",
  "pr_url": "https://github.com/org/repo/pull/42",
  "linear_url": "https://linear.app/team/issue/GIG-123",
  "test_urls": [
    {
      "label": "Invoice detail",
      "url": "https://app.localhost/invoices/INV-0042?bypass=hello@example.com"
    }
  ],
  "test_plan": [
    {
      "description": "PDF download from the invoice detail page",
      "status": "active",
      "steps": [
        "Navigate to an invoice with line items",
        "Click Actions → Download PDF",
        "Verify the PDF contains the correct invoice data"
      ]
    }
  ]
}
```

| Field | Required | Description |
|-------|----------|-------------|
| `title` | Yes | PR title including ticket ID, e.g. `GIG-123: Short Title In Title Case`. |
| `description` | Yes | One or two sentences describing what the ticket resolves or what the changes are. |
| `pr_url` | Yes | Full URL of the GitHub pull request. Before the PR exists, use `""`, then set the real URL immediately after create and push. |
| `linear_url` | No | Full URL of the Linear ticket. Set to `null` or omit for non-Linear work. |
| `test_urls` | Yes | Array of `{ "label", "url" }` objects. Deep-links into the running application at routes that demonstrate the change. Use the local development URL. Include bypass tokens if the project requires them. |
| `test_plan` | Yes | Array of test blocks. Each has `description` (one sentence), `status` (`"active"` or `"stale"`), and `steps` (ordered array of testing instructions). When creating a PR, all blocks are `"active"`. When updating a PR after review feedback, existing blocks become `"stale"` and new blocks are added as `"active"`. |

## Hard rules

- **Never open draft PRs.** CI and automated review should run against the PR from the moment it is created.
- **Never open a PR without `completion.json` already committed and pushed** on the branch head.
- **Never add a `cursor/` (or any other tool-specific) prefix to branch names.** The branch name should describe the work, not the tool that produced it.
- One ticket = one branch = one PR.
