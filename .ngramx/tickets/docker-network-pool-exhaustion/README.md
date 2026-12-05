# docker-network-pool-exhaustion: Recover When Docker Runs Out Of Network Subnets

## Summary

Worktree environments failed to start with `all predefined address pools have been fully subnetted`.
`docker compose up` now prunes unused Docker networks and retries once when it hits that error.

## Requirements

A giftaco worktree (`ngramx-gift-39-giftaco`) failed to start because Docker could not create its
`bagisto` network:

```
Network ngramx-gift-39-giftaco_bagisto Error Error response from daemon: all predefined address pools have been fully subnetted
```

Find the cause and, if ngramx can avoid it, change ngramx.

### Findings

- Docker's default address pools (`172.17-31.0.0/16` plus `192.168.0.0/16` in `/20`s) fit about 31 bridge networks.
- The host had 30 bridge networks, and 26 of them had no containers attached.
- Networks outlive their containers whenever a stack is torn down by anything other than
  `docker compose down`: the Claude `WorktreeRemove` hook (which deliberately does not stop Docker),
  `docker container prune`, and other projects that are not managed by ngramx.

## Changes

- Added `Ngramx\Docker\NetworkPoolReclaimer`. It detects the pool-exhaustion error and runs
  `docker network prune --force`, which only removes networks that no container (running or stopped) uses.
- `DockerCompose::up()` and `upWithBuild()` prune and retry once on that error, and report how many
  networks they removed. If nothing could be pruned, or the retry also fails, the error explains how to
  stop stale stacks or configure smaller `default-address-pools`.
- Added unit tests for the reclaimer and for the retry path, using a fake `docker-compose` on `PATH`.
