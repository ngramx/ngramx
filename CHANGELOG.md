# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

# [2.67.0](https://github.com/ngramx/ngramx/compare/v2.66.2...v2.67.0) (2026-12-08)


### Features

* use an existing branch when ngramx worktree is given its exact name (GIG-4965) ([2f4d487](https://github.com/ngramx/ngramx/commit/2f4d487ef52469d95e64b5960bbdab79edb4cad7))

## [2.66.2](https://github.com/ngramx/ngramx/compare/v2.66.1...v2.66.2) (2026-12-07)


### Bug Fixes

* update the harness before replacing the running PHAR (GIG-4929) ([cf75259](https://github.com/ngramx/ngramx/commit/cf7525913d4326ef8f8ecbf791e2b8c0cb212649))

## [2.66.1](https://github.com/ngramx/ngramx/compare/v2.66.0...v2.66.1) (2026-12-07)


### Bug Fixes

* run the harness update as the invoking user under sudo (GIG-4929) ([e947d29](https://github.com/ngramx/ngramx/commit/e947d29de36f5d2a4e284ce0d5bb996734281155))

# [2.66.0](https://github.com/ngramx/ngramx/compare/v2.65.0...v2.66.0) (2026-12-07)


### Features

* update the Gigabyte Harness from ngramx update (GIG-4929) ([7890886](https://github.com/ngramx/ngramx/commit/789088629332a6b01c61cff6c50a0e2cb8673267))

# [2.65.0](https://github.com/ngramx/ngramx/compare/v2.64.1...v2.65.0) (2026-12-07)


### Features

* **GIG-4885:** add dev_environment: false option for projects with no dev environment ([3e5681e](https://github.com/ngramx/ngramx/commit/3e5681e7c25b9c9bb62605b36d231efb7d05b6a2))
* **GIG-4885:** let ngramx worktree create and clean up worktrees without a dev environment ([a983b48](https://github.com/ngramx/ngramx/commit/a983b48df7d5a51a385e4ab5a7fa97e7a7d3ba33))

## [2.64.1](https://github.com/ngramx/ngramx/compare/v2.64.0...v2.64.1) (2026-12-05)


### Bug Fixes

* prune unused Docker networks and retry when address pools are exhausted ([#79](https://github.com/ngramx/ngramx/issues/79)) ([7e0fc73](https://github.com/ngramx/ngramx/commit/7e0fc73593baecd24cb8037e89b60525d3395823))

# [2.64.0](https://github.com/ngramx/ngramx/compare/v2.63.0...v2.64.0) (2026-11-27)


### Features

* require repo label on Linear tickets from create-linear-tickets skill ([620b69f](https://github.com/ngramx/ngramx/commit/620b69fbca0ddc0aa0c5595c4b248955ce61033d))

# [2.63.0](https://github.com/ngramx/ngramx/compare/v2.62.3...v2.63.0) (2026-11-26)


### Features

* docs(GIG-4838): document hook timing migration for worktree creation ([#77](https://github.com/ngramx/ngramx/issues/77)) ([cccda45](https://github.com/ngramx/ngramx/commit/cccda450db068518d3695a9a46b5cd16ec24cdab)), closes [#70](https://github.com/ngramx/ngramx/issues/70)

## [2.62.3](https://github.com/ngramx/ngramx/compare/v2.62.2...v2.62.3) (2026-11-26)


### Bug Fixes

* **GIG-4858:** detect web container from the running stack and always reload nginx ([c07a6ce](https://github.com/ngramx/ngramx/commit/c07a6ce37924fe7f280f704f5bf6427fc4683e4e))
* **GIG-4858:** isolate worktree stacks from shared external Docker networks ([9828d7c](https://github.com/ngramx/ngramx/commit/9828d7c67aa771bfb9d78c5e92f44de1e8b983e3))

## [2.62.2](https://github.com/ngramx/ngramx/compare/v2.62.1...v2.62.2) (2026-11-25)


### Bug Fixes

* recover from host port clashes on every start path ([6e2657b](https://github.com/ngramx/ngramx/commit/6e2657b2c8de5bde9606d9b304f41d7f076c01b2))

## [2.62.1](https://github.com/ngramx/ngramx/compare/v2.62.0...v2.62.1) (2026-11-24)


### Bug Fixes

* restore parent auth.json after pre_start and before Docker starts ([e469a1f](https://github.com/ngramx/ngramx/commit/e469a1f2ffa30e145cd18a243546dd925b6d9b48))

# [2.62.0](https://github.com/ngramx/ngramx/compare/v2.61.0...v2.62.0) (2026-11-19)


### Features

* **commands:** add optional success text for custom commands ([cd50334](https://github.com/ngramx/ngramx/commit/cd50334c7b7ded760c5183b0d59936ee823c98b4))

# [2.61.0](https://github.com/ngramx/ngramx/compare/v2.60.7...v2.61.0) (2026-11-13)


### Features

* Add pre-environment and post-environment hooks for worktree creation ([#70](https://github.com/ngramx/ngramx/issues/70)) ([2eb23d7](https://github.com/ngramx/ngramx/commit/2eb23d75334f4c9ae67a877bfb18e154047f8cde))

## [2.60.7](https://github.com/ngramx/ngramx/compare/v2.60.6...v2.60.7) (2026-11-10)


### Bug Fixes

* force-move locked Claude worktrees on adopt ([a6c62e3](https://github.com/ngramx/ngramx/commit/a6c62e3be8276079e520b82904c3fe6d1edc8462))

## [2.60.6](https://github.com/ngramx/ngramx/compare/v2.60.5...v2.60.6) (2026-11-10)


### Bug Fixes

* improve worktree output layout with stacked card design ([5d95074](https://github.com/ngramx/ngramx/commit/5d9507442e1e78427f27c75b587b85ffe91d4b4c))
* remove unused methods from EnvironmentOverviewRenderer ([882693a](https://github.com/ngramx/ngramx/commit/882693af9141ec91148f6e1ad37a09f6607944ce))
* use lowercase field labels in worktree card layout ([779ac04](https://github.com/ngramx/ngramx/commit/779ac042d842c70145273ddeb2dd4f6203eccd77))

## [2.60.5](https://github.com/ngramx/ngramx/compare/v2.60.4...v2.60.5) (2026-11-10)


### Bug Fixes

* automatically unlock Claude worktrees before adoption ([e3b9891](https://github.com/ngramx/ngramx/commit/e3b9891ba8785460128485e7052707145034f4f3))
* ensure .ngramx/worktrees exists before moving Claude worktrees ([988bec0](https://github.com/ngramx/ngramx/commit/988bec0ff9a8e0bc942c98ea84c0a1485248761f))
* include git error output in worktree adoption failure message ([a634b99](https://github.com/ngramx/ngramx/commit/a634b99b2b08f26e0b5ad7c08ec197020928199a))
* offer Claude worktree adoption earlier and streamline picker ([#69](https://github.com/ngramx/ngramx/issues/69)) ([2ec6f9d](https://github.com/ngramx/ngramx/commit/2ec6f9d3ea21f18568eb9d385702dd28e2df9620))
* provide helpful message when Claude worktree is locked ([afa9ff8](https://github.com/ngramx/ngramx/commit/afa9ff867ec83f80de833f73b9286190d996fd23))

## [2.60.4](https://github.com/ngramx/ngramx/compare/v2.60.3...v2.60.4) (2026-11-10)


### Bug Fixes

* offer Claude worktree adoption earlier and streamline picker ([#68](https://github.com/ngramx/ngramx/issues/68)) ([1e04bcb](https://github.com/ngramx/ngramx/commit/1e04bcb8ef171b40b34e95d54f899c2be849b45d))

## [2.60.3](https://github.com/ngramx/ngramx/compare/v2.60.2...v2.60.3) (2026-11-10)


### Bug Fixes

* offer Claude worktree adoption earlier and streamline picker ([#67](https://github.com/ngramx/ngramx/issues/67)) ([da1a310](https://github.com/ngramx/ngramx/commit/da1a310055e2532e22ed162b857afbd726cc8e00))
* update test for streamlined picker message ([576ca84](https://github.com/ngramx/ngramx/commit/576ca849fef23d617ebdf454c76c544d98ade2af))

## [2.60.2](https://github.com/ngramx/ngramx/compare/v2.60.1...v2.60.2) (2026-11-09)


### Bug Fixes

* **postmaclone:** remove 600s timeout from MySQL wipe ([068167c](https://github.com/ngramx/ngramx/commit/068167ce6ae38776438367dc90e7c51d24aeb6a5))

## [2.60.1](https://github.com/ngramx/ngramx/compare/v2.60.0...v2.60.1) (2026-11-09)


### Bug Fixes

* **postmaclone:** parse faker formatter arguments on simple method calls ([a9998d2](https://github.com/ngramx/ngramx/commit/a9998d28bd8358154780e73d64847727d979e375))

# [2.60.0](https://github.com/ngramx/ngramx/compare/v2.59.0...v2.60.0) (2026-11-07)


### Bug Fixes

* satisfy PHPStan on Claude worktree test stubs ([f92fb73](https://github.com/ngramx/ngramx/commit/f92fb73e1b1a9f99f3036d5b0e6773d5275793d1))


### Features

* ship Claude worktree hooks as ngramx CLI commands ([e00d22a](https://github.com/ngramx/ngramx/commit/e00d22a333922d0eff05579d6d23d6cdd0e4e511))

# [2.59.0](https://github.com/ngramx/ngramx/compare/v2.58.10...v2.59.0) (2026-11-07)


### Bug Fixes

* reuse adopted Claude worktrees instead of creating a second checkout ([44a36ee](https://github.com/ngramx/ngramx/commit/44a36eebd903998d9f3ad75f689597a8a665fbd9))
* satisfy phpstan for worktree picker ticket selection ([674d800](https://github.com/ngramx/ngramx/commit/674d8006c457f7d70dd14cb07dbf3701a4934894))
* update worktree integration-branch test for picker ([cc487ee](https://github.com/ngramx/ngramx/commit/cc487eeb3112abb5b0d812eb4512bb06c0f13a7b))


### Features

* integrate Claude Code worktrees with ngramx lifecycle ([8dc26c3](https://github.com/ngramx/ngramx/commit/8dc26c32d730554716a7feeecfe0e5e94afe603d))

## [2.58.10](https://github.com/ngramx/ngramx/compare/v2.58.9...v2.58.10) (2026-11-06)


### Bug Fixes

* **postmaclone:** bind APP_DATABASE_* keys in .env so connect actually switches Symfony projects ([bbc9007](https://github.com/ngramx/ngramx/commit/bbc900709dd5264b94d6737c64ab79ce414d5237))

## [2.58.9](https://github.com/ngramx/ngramx/compare/v2.58.8...v2.58.9) (2026-11-04)


### Bug Fixes

* **postmaclone:** fence anon off idle while raw data is restored ([5cb0979](https://github.com/ngramx/ngramx/commit/5cb09790ee078c23497f1527e30e7f628cbffff2))
* **postmaclone:** keep ping-pong latest.json valid and skip retry restore ([35898d5](https://github.com/ngramx/ngramx/commit/35898d5c75bd1019ef803b7321f368ca792ead2a))
* **postmaclone:** ping-pong shared slots instead of reloading anon ([d91d1a3](https://github.com/ngramx/ngramx/commit/d91d1a3407015e99b241abf60bc418d1d197d57b))

## [2.58.8](https://github.com/ngramx/ngramx/compare/v2.58.7...v2.58.8) (2026-10-31)


### Bug Fixes

* **postmaclone:** finish remaining columns when a strict retry fails ([a70a489](https://github.com/ngramx/ngramx/commit/a70a489bb62bbb014a83178eb82a6741f6e2870f))
* **postmaclone:** keep other columns when one UPDATE value is illegal ([cacac16](https://github.com/ngramx/ngramx/commit/cacac16d3ceef8753d1af4bdcf8d531f790c82de))

## [2.58.7](https://github.com/ngramx/ngramx/compare/v2.58.6...v2.58.7) (2026-10-31)


### Bug Fixes

* **postmaclone:** upload artifacts over 5GB with S3 multipart ([66cc5cf](https://github.com/ngramx/ngramx/commit/66cc5cf7b2a238a67030294ad3021cc2fee6d359))

## [2.58.6](https://github.com/ngramx/ngramx/compare/v2.58.5...v2.58.6) (2026-10-31)


### Bug Fixes

* **postmaclone:** count restore progress on gzip file bytes ([49ec5fa](https://github.com/ngramx/ngramx/commit/49ec5fa9f12a83b182e3c470f05ab951e576d7ec))
* **postmaclone:** kill dump pipeline on timeout and keep gzip errors ([05ae3c6](https://github.com/ngramx/ngramx/commit/05ae3c6be251d908d5d2d93d6faf54983c3c967f))
* **postmaclone:** stream mysqldump through gzip so Hydra produce fits on lon1 ([c494ea3](https://github.com/ngramx/ngramx/commit/c494ea39c4f1ded346e6b2a753f8d0040704f9e4))

## [2.58.5](https://github.com/ngramx/ngramx/compare/v2.58.4...v2.58.5) (2026-10-22)


### Bug Fixes

* copy parent auth.json over the worktree file before up ([4987f1a](https://github.com/ngramx/ngramx/commit/4987f1a382f0419619cd6c7e9c5f9e3a77429919))
* restore parent auth.json before worktree compose up ([26b2bfe](https://github.com/ngramx/ngramx/commit/26b2bfe3f9a51fc67043cbf9f1fbf872eb84457b))

## [2.58.4](https://github.com/ngramx/ngramx/compare/v2.58.3...v2.58.4) (2026-10-22)


### Bug Fixes

* drop redundant is_array check on getenv ([890d765](https://github.com/ngramx/ngramx/commit/890d7651d3a2517927b6f0d25599271ec7223bf9))
* export declared secrets into host pre_start commands ([3cb4b52](https://github.com/ngramx/ngramx/commit/3cb4b5291557794207e6c4138d29fe2aca3cb618))
* restore parent auth.json after failed or skipped worktree up ([a493190](https://github.com/ngramx/ngramx/commit/a493190c3e598ff4da225dbfc1c174985193899c))

## [2.58.3](https://github.com/ngramx/ngramx/compare/v2.58.2...v2.58.3) (2026-10-22)


### Bug Fixes

* keep the recorded risk when a pull request title changes ([3d1c243](https://github.com/ngramx/ngramx/commit/3d1c2438790f8fcdc1930aaa7de03ae4befaedc1))
* limit the high-risk review trigger to the base branch ([84d32aa](https://github.com/ngramx/ngramx/commit/84d32aa58671b0b1bf0baf669e2214c8c98766e2))
* re-run high-risk-review when a pull request review changes ([3e7ff98](https://github.com/ngramx/ngramx/commit/3e7ff98aa47e00233f66af179ae9e4e24f7b4b37))
* rerun high-risk review when a pull request is retargeted ([b3c8371](https://github.com/ngramx/ngramx/commit/b3c8371ba67006b9e97b14aab9de58d215217446))

## [2.58.2](https://github.com/ngramx/ngramx/compare/v2.58.1...v2.58.2) (2026-10-19)


### Bug Fixes

* **postmaclone:** page anonymize SELECTs so large MySQL tables do not OOM ([762846f](https://github.com/ngramx/ngramx/commit/762846f2e3db4cb02eaa17b55aac75e9295a4152))

## [2.58.1](https://github.com/ngramx/ngramx/compare/v2.58.0...v2.58.1) (2026-10-19)


### Bug Fixes

* **worktree:** re-point remapped ports when compose-up recovery retries ([b656729](https://github.com/ngramx/ngramx/commit/b656729e910fe94c784c82456fe361b5fc56d924))
* **worktree:** remap host ports Docker Desktop cannot publish on WSL ([932de53](https://github.com/ngramx/ngramx/commit/932de53d128b522cf987aa0774aee4339db37ac2))

# [2.58.0](https://github.com/ngramx/ngramx/compare/v2.57.0...v2.58.0) (2026-10-18)


### Features

* run review and cleanup hooks from ngramx worktree ([a14f126](https://github.com/ngramx/ngramx/commit/a14f126754514d3e74ad16c24f3a745f76d41e91))

# [2.57.0](https://github.com/ngramx/ngramx/compare/v2.56.0...v2.57.0) (2026-10-17)


### Features

* run any command from the post-review hook ([bcef078](https://github.com/ngramx/ngramx/commit/bcef07887717f43afc87bb41e4ffcfae84aa5694))

# [2.56.0](https://github.com/ngramx/ngramx/compare/v2.55.0...v2.56.0) (2026-10-16)


### Features

* open a configurable editor after ngramx review ([614e287](https://github.com/ngramx/ngramx/commit/614e2874f1b17ff0fffb0cf9ee6c95592bf426a8))

# [2.55.0](https://github.com/ngramx/ngramx/compare/v2.54.0...v2.55.0) (2026-10-16)


### Features

* call the shared high-risk review workflow ([895967c](https://github.com/ngramx/ngramx/commit/895967c9258ca4e9148f042243a6c30a0231778a))

# [2.54.0](https://github.com/ngramx/ngramx/compare/v2.53.1...v2.54.0) (2026-10-15)


### Features

* flag outbound communications as high-risk in create-pr ([037df73](https://github.com/ngramx/ngramx/commit/037df73215613f0b714494df9f41ca3fd8464aa5))

## [2.53.1](https://github.com/ngramx/ngramx/compare/v2.53.0...v2.53.1) (2026-10-14)


### Bug Fixes

* fetch semantic-release git notes before publish ([66c96f8](https://github.com/ngramx/ngramx/commit/66c96f80ebbf2f4f4511774d119cfec0cea64513))
* fetch semantic-release git notes before publish ([bff9277](https://github.com/ngramx/ngramx/commit/bff9277e2241db0cfc607dc672fcafad39b7af03))

# [2.53.0](https://github.com/ngramx/ngramx/compare/v2.52.1...v2.53.0) (2026-10-14)


### Bug Fixes

* postmaclone tunnel review — separate config discovery and error messages ([5acf1a5](https://github.com/ngramx/ngramx/commit/5acf1a5dac2cb9ae3c82d0a7baf9523d0bd7a454))


### Features

* add standalone postmaclone tunnel for shared anonymized DBs ([72e5c70](https://github.com/ngramx/ngramx/commit/72e5c702f89cd47586a66ae3e8a63d49078945b7))

## [2.52.1](https://github.com/ngramx/ngramx/compare/v2.52.0...v2.52.1) (2026-10-14)


### Bug Fixes

* allow Hydra restore tables without primary keys on managed MySQL ([d3ad9fc](https://github.com/ngramx/ngramx/commit/d3ad9fc26d4dd79d064d3adfae69de449a418954))

# [2.52.0](https://github.com/ngramx/ngramx/compare/v2.51.0...v2.52.0) (2026-10-13)


### Features

* wipe factory scratch before shared anon refresh ([ae12c09](https://github.com/ngramx/ngramx/commit/ae12c091e2c5405336a2d333e2363291a3bf1e2e))
* wipe factory scratch before shared anon refresh ([094ec26](https://github.com/ngramx/ngramx/commit/094ec26f8a907d21f405234415a22df51b8524e1))

# [2.51.0](https://github.com/ngramx/ngramx/compare/v2.50.0...v2.51.0) (2026-10-11)


### Features

* open the review database when another Postgres holds port 5432 ([b03d791](https://github.com/ngramx/ngramx/commit/b03d7911b12e15c34d5eaeb35ed18478cb61ecf2))

# [2.50.0](https://github.com/ngramx/ngramx/compare/v2.49.0...v2.50.0) (2026-10-11)


### Features

* print each review test URL as its own magic link ([1070864](https://github.com/ngramx/ngramx/commit/107086450249739b8f19838ead516406be9d7d48))

# [2.49.0](https://github.com/ngramx/ngramx/compare/v2.48.3...v2.49.0) (2026-10-10)


### Features

* print a TablePlus database link from ngramx review ([f0da70e](https://github.com/ngramx/ngramx/commit/f0da70e554494d707935cabc0f82b3e889a849b3))

## [2.48.3](https://github.com/ngramx/ngramx/compare/v2.48.2...v2.48.3) (2026-10-09)


### Bug Fixes

* give reviewers a local login link from ngramx review ([22a5b7e](https://github.com/ngramx/ngramx/commit/22a5b7ef36ad4826438147c587412075d8f30675))

## [2.48.2](https://github.com/ngramx/ngramx/compare/v2.48.1...v2.48.2) (2026-10-06)


### Bug Fixes

* state that only fix and feat commits on main publish a release ([d006762](https://github.com/ngramx/ngramx/commit/d006762ba7e84a3cefdd709388508d8eda04b8fe))

## [2.48.1](https://github.com/ngramx/ngramx/compare/v2.48.0...v2.48.1) (2026-09-24)


### Bug Fixes

* install worktree dependencies from the lockfile ([5955657](https://github.com/ngramx/ngramx/commit/5955657be7401e6162b277525caaac55c3c2c26b))

# [2.48.0](https://github.com/ngramx/ngramx/compare/v2.47.5...v2.48.0) (2026-09-24)


### Bug Fixes

* address Bugbot review on shared DB connect ([6d9b047](https://github.com/ngramx/ngramx/commit/6d9b047b5dde47c2cbc771b09f47e2024fd3c725))
* **postmaclone:** codabyte auto-connect and connect review follow-ups ([26ac462](https://github.com/ngramx/ngramx/commit/26ac462f7332d2bf43036545d95c4d3152284c76))
* resolve PHPStan errors for shared connect CI ([fe7b5dc](https://github.com/ngramx/ngramx/commit/fe7b5dc00b027c4c2186e1f73b678c2692463112))
* wait for SSH tunnel port to close on disconnect ([247878f](https://github.com/ngramx/ngramx/commit/247878f569cc9e1fda628a3e94af7a7b83317db1))


### Features

* **commands:** add postmaclone connect and disconnect actions ([436ca97](https://github.com/ngramx/ngramx/commit/436ca97e2f5b1af79ae1bc677f32b4e1f2c6d952))
* **commands:** respect connect lock in review and worktree commands ([9590d00](https://github.com/ngramx/ngramx/commit/9590d004af02751965795d28d86f4daea3999ea9))
* **commands:** wire shared DB connect into up --anon and down ([c3a2a59](https://github.com/ngramx/ngramx/commit/c3a2a590fe1ab7b30b528e7ed41056278bb63cc2))
* **config:** add postmaclone connect config schema and loader support ([81efbf7](https://github.com/ngramx/ngramx/commit/81efbf7cacfc99d6721b86cec53f17b73f811a05))
* **postmaclone:** add connect service for shared hosted DB ([06c88b2](https://github.com/ngramx/ngramx/commit/06c88b2fb1ac7e4e0a0d725bd95d1abe4d6fc6c2))
* **postmaclone:** add SSH tunnel, lock, and compose override for shared connect ([cee85d1](https://github.com/ngramx/ngramx/commit/cee85d1355e9f90566fb63b43d8adbe7432a278e))
* **postmaclone:** ensure 1Password session before reading op:// secrets ([29fa5bf](https://github.com/ngramx/ngramx/commit/29fa5bfbf12ed0be653e5199711911d1ff679883))
* **postmaclone:** parse connection URLs for shared DB tunnel rebinding ([5f36daa](https://github.com/ngramx/ngramx/commit/5f36daa7dc2011760b3cfbd383ac94c522065efc))

## [2.47.5](https://github.com/ngramx/ngramx/compare/v2.47.4...v2.47.5) (2026-09-24)


### Bug Fixes

* do not kill MySQL dump restore on a fixed timeout ([9c96a6c](https://github.com/ngramx/ngramx/commit/9c96a6c3d234749f5a3049d3b0ec76e8a170d09b))
* do not report 100% when MySQL restore stream closes early ([255b2c5](https://github.com/ngramx/ngramx/commit/255b2c539c46e0acf3d500715913f03588f7ba78))

## [2.47.4](https://github.com/ngramx/ngramx/compare/v2.47.3...v2.47.4) (2026-09-22)


### Bug Fixes

* estimate gzip size for auto remote threshold ([1bfbec0](https://github.com/ngramx/ngramx/commit/1bfbec0068b2f72b2f3eb211f1de1cff8bd09082))
* stream gzip dumps into mysql restore ([f6cae58](https://github.com/ngramx/ngramx/commit/f6cae582d52e4bab2e045bcac66c6c6d8569a5d0))

## [2.47.3](https://github.com/ngramx/ngramx/compare/v2.47.2...v2.47.3) (2026-09-21)


### Bug Fixes

* allow MySQL dump restore to run for three hours ([6f00d3b](https://github.com/ngramx/ngramx/commit/6f00d3bc0940ac141099a4f35d6369bfedf03a85))

## [2.47.2](https://github.com/ngramx/ngramx/compare/v2.47.1...v2.47.2) (2026-09-18)


### Bug Fixes

* only strip dump SET assignments for SQL_LOG_BIN and GTID ([04f9c9b](https://github.com/ngramx/ngramx/commit/04f9c9b1a53acf9502e037ff6efb28b18667e25e))
* strip DEFINER and SUPER-only MySQL dump statements on restore ([bf2300a](https://github.com/ngramx/ngramx/commit/bf2300aea2a77bef833c566258ae0464191c0cb0))

## [2.47.1](https://github.com/ngramx/ngramx/compare/v2.47.0...v2.47.1) (2026-09-18)


### Bug Fixes

* strip NO_AUTO_CREATE_USER from MySQL dump restores ([50884ba](https://github.com/ngramx/ngramx/commit/50884ba50f647b45460347108eee838e5f759af2))

# [2.47.0](https://github.com/ngramx/ngramx/compare/v2.46.0...v2.47.0) (2026-09-18)


### Bug Fixes

* fall back to per-row updates before strict failOrWarn ([1c8ee5a](https://github.com/ngramx/ngramx/commit/1c8ee5a3894818528e447fad00f59ddc5b4aa547))


### Features

* batch postmaclone anonymizer UPDATEs into one statement per chunk ([1fc8b89](https://github.com/ngramx/ngramx/commit/1fc8b894485ef0f716b277bfbcdfcb829d88d4ee))

# [2.46.0](https://github.com/ngramx/ngramx/compare/v2.45.4...v2.46.0) (2026-09-18)


### Features

* add AGENTS.md rule to sync postmaclone config when migrations add PII ([807271b](https://github.com/ngramx/ngramx/commit/807271b4e92a9949a5617924c898b488fba1c990))

## [2.45.4](https://github.com/ngramx/ngramx/compare/v2.45.3...v2.45.4) (2026-09-18)


### Bug Fixes

* create new worktrees from origin integration branch ([542b4a7](https://github.com/ngramx/ngramx/commit/542b4a795f292ce6cf5185129cddcb7d355108a9))
* do not set new worktree branch upstream to main ([9bbbf51](https://github.com/ngramx/ngramx/commit/9bbbf519bd22bef3bcd5f8811ddaee2ae34c5123))

## [2.45.3](https://github.com/ngramx/ngramx/compare/v2.45.2...v2.45.3) (2026-09-17)


### Bug Fixes

* skip password rotation unless ROTATE_DATABASE_PASSWORD is on ([77cdef5](https://github.com/ngramx/ngramx/commit/77cdef526921ed7166e3a05598b52aecfdb49f73))

## [2.45.2](https://github.com/ngramx/ngramx/compare/v2.45.1...v2.45.2) (2026-09-17)


### Bug Fixes

* edit 1Password items via --template so Actions produce can rotate ([08a703c](https://github.com/ngramx/ngramx/commit/08a703cdfcc78224161933440f99f00f9eca2cab))

## [2.45.1](https://github.com/ngramx/ngramx/compare/v2.45.0...v2.45.1) (2026-09-17)


### Bug Fixes

* ignore invalid postmaclone rules when loading ngramx.yml ([0ad533f](https://github.com/ngramx/ngramx/commit/0ad533f780ed29f5817dd244463960d70a3f1d8d))
* pipe item JSON to op item edit so password rotation works in CI ([c20a016](https://github.com/ngramx/ngramx/commit/c20a0169452c9ea5d6eaef5ddc785f065f32699e))

# [2.45.0](https://github.com/ngramx/ngramx/compare/v2.44.0...v2.45.0) (2026-09-16)


### Features

* rewrite JSON cells and skip missing anonymizer columns ([2bb8afd](https://github.com/ngramx/ngramx/commit/2bb8afdb7745b46dc8123f6f7e2aeda8270cfe1b))

# [2.44.0](https://github.com/ngramx/ngramx/compare/v2.43.5...v2.44.0) (2026-09-09)


### Features

* **postmaclone:** fail produce when raw backups are stale ([ef8c1ca](https://github.com/ngramx/ngramx/commit/ef8c1ca303fba524e26ad6d24967d4679e88e507))

## [2.43.5](https://github.com/ngramx/ngramx/compare/v2.43.4...v2.43.5) (2026-09-04)

## [2.43.4](https://github.com/ngramx/ngramx/compare/v2.43.3...v2.43.4) (2026-09-03)


### Bug Fixes

* **docker:** Self-Heal Stale Docker Desktop Bind Mounts ([#20](https://github.com/ngramx/ngramx/issues/20)) ([f363369](https://github.com/ngramx/ngramx/commit/f363369fbb9b42b382afde05e9cc5a0dfe8dfaa6))
* **release:** show HTTP status on coding-agent update failure ([#19](https://github.com/ngramx/ngramx/issues/19)) ([d70a199](https://github.com/ngramx/ngramx/commit/d70a1994ee3542d2f1d037c8efc55c6e646d4d25))

## [2.43.3](https://github.com/ngramx/ngramx/compare/v2.43.2...v2.43.3) (2026-09-03)


### Bug Fixes

* **release:** refresh ngramx on coding-agent via maintenance API ([46612c0](https://github.com/ngramx/ngramx/commit/46612c0d6b7a4b819164d28bef6663dffa62674e))

## [2.43.2](https://github.com/ngramx/ngramx/compare/v2.43.1...v2.43.2) (2026-09-03)


### Bug Fixes

* **worktree:** make multi-endpoint worktrees actually reachable ([#14](https://github.com/ngramx/ngramx/issues/14)) ([b768905](https://github.com/ngramx/ngramx/commit/b768905bc731a75c1b0bbd04186f7c998c529079))

## [2.43.1](https://github.com/ngramx/ngramx/compare/v2.43.0...v2.43.1) (2026-09-03)


### Bug Fixes

* **worktree:** fast-forward integration branch before new ticket branch ([1dd0147](https://github.com/ngramx/ngramx/commit/1dd0147be255c290a4b23f81f7470375f05dda63))

# [2.43.0](https://github.com/ngramx/ngramx/compare/v2.42.0...v2.43.0) (2026-09-02)


### Features

* **postmaclone:** nightly produce and shared hosted refresh ([308c369](https://github.com/ngramx/ngramx/commit/308c369be1032db47b3260b7abc829a35010b069))

# [2.42.0](https://github.com/ngramx/ngramx/compare/v2.41.3...v2.42.0) (2026-09-02)


### Features

* **endpoints:** support multiple browser-facing URLs per project ([#13](https://github.com/ngramx/ngramx/issues/13)) ([c58ddc8](https://github.com/ngramx/ngramx/commit/c58ddc8f52b05e5e516250feadc32f80b6af69cc))

## [2.41.3](https://github.com/ngramx/ngramx/compare/v2.41.2...v2.41.3) (2026-09-01)


### Bug Fixes

* **commands:** start a dependency the host killed instead of retrying into it ([#12](https://github.com/ngramx/ngramx/issues/12)) ([c0e9680](https://github.com/ngramx/ngramx/commit/c0e96807ab2127174fc6c238d545a933f0001558))

## [2.41.2](https://github.com/ngramx/ngramx/compare/v2.41.1...v2.41.2) (2026-08-27)


### Bug Fixes

* **worktree:** regenerate the compose override before touching a running env ([#11](https://github.com/ngramx/ngramx/issues/11)) ([2607708](https://github.com/ngramx/ngramx/commit/2607708c560ef4bc82161c7ab6eadd452cd02136))

## [2.41.1](https://github.com/ngramx/ngramx/compare/v2.41.0...v2.41.1) (2026-08-27)


### Bug Fixes

* **docker:** stop a stalled probe from killing a healthy environment ([#10](https://github.com/ngramx/ngramx/issues/10)) ([cb67aa2](https://github.com/ngramx/ngramx/commit/cb67aa22782df3ca9a4abb1fdb669368abd94a72))

# [2.41.0](https://github.com/ngramx/ngramx/compare/v2.40.0...v2.41.0) (2026-08-27)


### Features

* **commands:** make `fresh` reliable by classifying failures and retrying ([#9](https://github.com/ngramx/ngramx/issues/9)) ([31058c4](https://github.com/ngramx/ngramx/commit/31058c482afc73587e2f96c593edfdb8a795d0e3))

# [2.40.0](https://github.com/ngramx/ngramx/compare/v2.39.1...v2.40.0) (2026-08-27)


### Features

* **status:** add --json, an agent column, and Codabyte cloud runs ([#8](https://github.com/ngramx/ngramx/issues/8)) ([3c34e34](https://github.com/ngramx/ngramx/commit/3c34e344b7d48c9b72151ae65209c58e6f38ad48))

## [2.39.1](https://github.com/ngramx/ngramx/compare/v2.39.0...v2.39.1) (2026-08-26)


### Bug Fixes

* **codabyte:** rename `coder` to `codabyte login` ([3dfea97](https://github.com/ngramx/ngramx/commit/3dfea974e4c9f6d4e88d29ab88e98c1d5394b689))

# [2.39.0](https://github.com/ngramx/ngramx/compare/v2.38.1...v2.39.0) (2026-08-26)


### Features

* **coder:** add `ngramx coder` to shell into the remote coding agent ([d72ce9a](https://github.com/ngramx/ngramx/commit/d72ce9a52c889f1f4239174cb1e47faad188ea5d))

## [2.38.1](https://github.com/ngramx/ngramx/compare/v2.38.0...v2.38.1) (2026-08-21)


### Bug Fixes

* **worktree:** alias only the vhost that serves the app ([2a2525e](https://github.com/ngramx/ngramx/commit/2a2525e44e4bb59fc6b34266447f1b9fddaeb800))

# [2.38.0](https://github.com/ngramx/ngramx/compare/v2.37.2...v2.38.0) (2026-08-21)


### Bug Fixes

* shell-escape hook context values on command interpolation ([949fdc8](https://github.com/ngramx/ngramx/commit/949fdc8b7488ff5e158a391e344683cda213db38))


### Features

* add user/project event hooks for worktree and up ([a9897cf](https://github.com/ngramx/ngramx/commit/a9897cf4c99738faf08a53f0071fd94f86868915))

## [2.37.2](https://github.com/ngramx/ngramx/compare/v2.37.1...v2.37.2) (2026-08-20)

## [2.37.1](https://github.com/ngramx/ngramx/compare/v2.37.0...v2.37.1) (2026-08-19)


### Bug Fixes

* **docker:** detect stale images when the Dockerfile changes ([f50c0ce](https://github.com/ngramx/ngramx/commit/f50c0ced57f47f9620193911dce33594394fbf38))

# [2.37.0](https://github.com/ngramx/ngramx/compare/v2.36.0...v2.37.0) (2026-08-18)


### Features

* make status a repo-wide worktree overview and cleanup selectable ([259ef06](https://github.com/ngramx/ngramx/commit/259ef062c4fd30610d157d62c6fb0672e7350dde))

# [2.36.0](https://github.com/ngramx/ngramx/compare/v2.35.2...v2.36.0) (2026-08-18)


### Features

* make show-url worktree-aware and add a `url` alias ([ab90a15](https://github.com/ngramx/ngramx/commit/ab90a15b56db923b8e91dcb66f893cd6c371812c))

## [2.35.2](https://github.com/ngramx/ngramx/compare/v2.35.1...v2.35.2) (2026-08-18)


### Bug Fixes

* **docker:** make WSL auto-start actually reach Docker Desktop ([da3ee30](https://github.com/ngramx/ngramx/commit/da3ee30539500285ab1176d5e87b2db95a328756))
* **docker:** stop WSL launcher tests depending on the host ([5fddad2](https://github.com/ngramx/ngramx/commit/5fddad2894999f332d77aef628d44a63632d1cf1))

## [2.35.1](https://github.com/ngramx/ngramx/compare/v2.35.0...v2.35.1) (2026-08-18)


### Bug Fixes

* let shell secrets be satisfied by the project .env file ([cc06cc2](https://github.com/ngramx/ngramx/commit/cc06cc2fcadd18c5266faf2c700be20a18b87cc8))

# [2.35.0](https://github.com/ngramx/ngramx/compare/v2.34.2...v2.35.0) (2026-08-17)


### Bug Fixes

* satisfy phpstan level 8 ([c3ed85a](https://github.com/ngramx/ngramx/commit/c3ed85a86a23718c2c10082d10d15a606d14efb9))


### Features

* **worktree:** serve host-routed apps on their worktree hostname ([e01a1f1](https://github.com/ngramx/ngramx/commit/e01a1f115cef17678c8cf57c884cfd86bd6883c0))

## [2.34.2](https://github.com/ngramx/ngramx/compare/v2.34.1...v2.34.2) (2026-08-16)


### Bug Fixes

* make worktree runs retryable and let callers pin a branch ([9209c2f](https://github.com/ngramx/ngramx/commit/9209c2f56eb9f025e44ac627f232569760f935ae))

## [2.34.1](https://github.com/ngramx/ngramx/compare/v2.34.0...v2.34.1) (2026-08-16)


### Bug Fixes

* let worktree and review skip host port mapping ([6c4db55](https://github.com/ngramx/ngramx/commit/6c4db5557e7bd5d1c4c691591879a8064e4fddc4))

# [2.34.0](https://github.com/ngramx/ngramx/compare/v2.33.0...v2.34.0) (2026-08-14)


### Features

* add `ngramx worktree --list` status display and index-based cleanup ([8473546](https://github.com/ngramx/ngramx/commit/8473546a3eda47791a0ddc4b086cbf7fd65bfc45))

# [2.33.0](https://github.com/ngramx/ngramx/compare/v2.32.3...v2.33.0) (2026-08-13)


### Features

* auto-start Docker Desktop per platform instead of erroring ([d922014](https://github.com/ngramx/ngramx/commit/d922014158454e8dde205668e94adb008a6c8eb2))

## [2.32.3](https://github.com/ngramx/ngramx/compare/v2.32.2...v2.32.3) (2026-08-06)


### Bug Fixes

* **agents:** require completion.json before opening a PR ([5328729](https://github.com/ngramx/ngramx/commit/5328729ccabd2c8b73c805ef58af582e1c1f02f5))

## [2.32.2](https://github.com/ngramx/ngramx/compare/v2.32.1...v2.32.2) (2026-07-21)


### Bug Fixes

* avoid false stale Docker image warnings in worktrees ([353377b](https://github.com/ngramx/ngramx/commit/353377bb8cc5fd94df864c8675fd5bbed3786f03))

## [2.32.1](https://github.com/ngramx/ngramx/compare/v2.32.0...v2.32.1) (2026-07-21)


### Bug Fixes

* remove compose baseline file and Flux auth seeding from ngramx ([06c40d8](https://github.com/ngramx/ngramx/commit/06c40d834da8aad01fdfeef162e5ff77e0662326))

# [2.32.0](https://github.com/ngramx/ngramx/compare/v2.31.0...v2.32.0) (2026-07-21)


### Features

* detect stale Docker images and seed Flux auth for worktrees ([2a9a959](https://github.com/ngramx/ngramx/commit/2a9a959f19e3f2ebf1ec507805479c6890e00620))

# [2.31.0](https://github.com/ngramx/ngramx/compare/v2.30.0...v2.31.0) (2026-07-21)


### Features

* resolve worktree branches from ticket prefix with checkout awareness ([ee766b2](https://github.com/ngramx/ngramx/commit/ee766b235ac6f7b263db8e9f3b0d39b7dbbcb1bc))

# [2.30.0](https://github.com/ngramx/ngramx/compare/v2.29.3...v2.30.0) (2026-07-21)


### Bug Fixes

* satisfy PHPStan for secrets shorthand list types ([8987967](https://github.com/ngramx/ngramx/commit/8987967626d2f423e3cd4a503ab59c7b4954ae3c))
* validate worktree secrets before starting Docker ([89bc75f](https://github.com/ngramx/ngramx/commit/89bc75fd243640291fc15735bb48e5dd9f1c2bfb))


### Features

* accept shorthand secrets lists and rename env provider to shell ([23730e8](https://github.com/ngramx/ngramx/commit/23730e8f38a59dc8e6e470cd0b63952bf3523378))

## [2.29.3](https://github.com/ngramx/ngramx/compare/v2.29.2...v2.29.3) (2026-07-16)


### Bug Fixes

* unify worktree ticket-slug handling and probe the primary service for liveness ([c3a4f9f](https://github.com/ngramx/ngramx/commit/c3a4f9fa323186588012779775c7486722d051d7))

## [2.29.2](https://github.com/ngramx/ngramx/compare/v2.29.1...v2.29.2) (2026-07-16)


### Bug Fixes

* recreate worktree containers instead of restarting to survive stale WSL2 bind mounts ([ab42814](https://github.com/ngramx/ngramx/commit/ab42814fd0837fa0d1853bf3100b7f1da79300f2))

## [2.29.1](https://github.com/ngramx/ngramx/compare/v2.29.0...v2.29.1) (2026-07-16)


### Bug Fixes

* retry Cursor launch with live WSL IPC sockets when opening worktrees ([d526385](https://github.com/ngramx/ngramx/commit/d52638560070e4e5a96d0f222082cd020cf23e68))

# [2.29.0](https://github.com/ngramx/ngramx/compare/v2.28.0...v2.29.0) (2026-07-16)


### Features

* allow ngramx worktree without a ticket on the current feature branch ([5c54ef2](https://github.com/ngramx/ngramx/commit/5c54ef2e55b61d6337f7282a60d4f3086ac27ab1))

# [2.28.0](https://github.com/ngramx/ngramx/compare/v2.27.0...v2.28.0) (2026-07-16)


### Features

* add .env secrets provider and support multiple secret providers ([f56b885](https://github.com/ngramx/ngramx/commit/f56b8856f7ee43097b00cd7e1f778a2a372bb8a7))

# [2.27.0](https://github.com/ngramx/ngramx/compare/v2.26.0...v2.27.0) (2026-07-16)


### Features

* add --cleanup to worktree command ([e2f6274](https://github.com/ngramx/ngramx/commit/e2f627414ee005e88da69db59ca92255de13b16b))

# [2.26.0](https://github.com/ngramx/ngramx/compare/v2.25.1...v2.26.0) (2026-07-16)


### Features

* add -c shorthand for worktree and review --cursor ([ebc6765](https://github.com/ngramx/ngramx/commit/ebc6765761e8dbb655e526e9b90883a364b866a7))

## [2.25.1](https://github.com/ngramx/ngramx/compare/v2.25.0...v2.25.1) (2026-07-15)


### Bug Fixes

* seed worktree TLS certs covering the worktree hostname so HTTPS works ([8150619](https://github.com/ngramx/ngramx/commit/8150619854642a86e157b8b97eea3f443cf4e910))

# [2.25.0](https://github.com/ngramx/ngramx/compare/v2.24.5...v2.25.0) (2026-07-15)


### Bug Fixes

* auto-retry failed parallel sub-commands instead of failing the run (COR-269) ([26ad61b](https://github.com/ngramx/ngramx/commit/26ad61b0d3f4f850c1b43870cec2f885a75d4613))
* ignore checkout hooks and verify registration when creating worktrees (COR-275) ([f8463b3](https://github.com/ngramx/ngramx/commit/f8463b3815c604a33e2544a2540e5c9049fb8179))


### Features

* add ngramx worktree command for standalone per-ticket environments (COR-268) ([58e21df](https://github.com/ngramx/ngramx/commit/58e21df211cf034d94034f194d5edad4f125732c))
* detect and resolve individual port conflicts during ngramx up (COR-267) ([7715848](https://github.com/ngramx/ngramx/commit/771584807b56fbfa69e76c6f4957c210652565c0))
* follow per-port remaps when localising review URLs and completion deep-links ([c07ae10](https://github.com/ngramx/ngramx/commit/c07ae10fda7ecfe0d9be0c3c24c2c534ead27ab4))
* overlap worktree dependency priming with environment startup (COR-257) ([bc94132](https://github.com/ngramx/ngramx/commit/bc94132da176f24811477aeabf5c6b6db39828bd))

## [2.24.5](https://github.com/ngramx/ngramx/compare/v2.24.4...v2.24.5) (2026-07-05)


### Bug Fixes

* **secure:** create nss store and trust the ca on windows under wsl ([00ffa49](https://github.com/ngramx/ngramx/commit/00ffa494b4e9a6f8e3f6dea7f5987ff0729875de))

## [2.24.4](https://github.com/ngramx/ngramx/compare/v2.24.3...v2.24.4) (2026-07-05)


### Bug Fixes

* **secure:** install certutil and don't abort when trust needs sudo ([00c93b9](https://github.com/ngramx/ngramx/commit/00c93b97ed49021766b38fdc364272f6df54715d))

## [2.24.3](https://github.com/ngramx/ngramx/compare/v2.24.2...v2.24.3) (2026-06-27)


### Bug Fixes

* auto-start the environment in `ngramx review` instead of refusing ([725bfaf](https://github.com/ngramx/ngramx/commit/725bfafca90bcd63b7fa9404b0f86587ff6539ca))

## [2.24.2](https://github.com/ngramx/ngramx/compare/v2.24.1...v2.24.2) (2026-06-27)


### Bug Fixes

* choose worktree review URL by probing the app, and stop port drift ([cdcfa10](https://github.com/ngramx/ngramx/commit/cdcfa1065136e8ecd97f1e1a134c25b40ebb6553))

## [2.24.1](https://github.com/ngramx/ngramx/compare/v2.24.0...v2.24.1) (2026-06-27)


### Bug Fixes

* write docker-compose.override.yml next to the base compose file ([5278a82](https://github.com/ngramx/ngramx/commit/5278a82f15e5e4f29bfc58b502be7ca3f76d1f58))

# [2.24.0](https://github.com/ngramx/ngramx/compare/v2.23.13...v2.24.0) (2026-06-12)


### Features

* sequential command lists, configurable verify timeout, and worktree-aware URL rewriting ([e739660](https://github.com/ngramx/ngramx/commit/e73966033cdd7d144034fbb5bf7ed2b3b50c93da))

## [2.23.13](https://github.com/ngramx/ngramx/compare/v2.23.12...v2.23.13) (2026-06-01)


### Bug Fixes

* **github-actions:** drive Linear In Progress from pull_request, watch broad CI list for In Review ([066b663](https://github.com/ngramx/ngramx/commit/066b663d1f524fc1059569d1c31ddc45c3695a85))

## [2.23.12](https://github.com/ngramx/ngramx/compare/v2.23.11...v2.23.12) (2026-05-30)


### Bug Fixes

* prime worktree vendor dirs in parallel to speed up review ([8f3d20a](https://github.com/ngramx/ngramx/commit/8f3d20a9da658ee673a7b17779b6e6f2cccc565d))

## [2.23.11](https://github.com/ngramx/ngramx/compare/v2.23.10...v2.23.11) (2026-05-30)


### Bug Fixes

* replace completion.md with structured completion.json and rich review output ([10452e6](https://github.com/ngramx/ngramx/commit/10452e67c36afef7e9065d694dd548184bd0b75c))

## [2.23.10](https://github.com/ngramx/ngramx/compare/v2.23.9...v2.23.10) (2026-05-30)


### Bug Fixes

* enforce Linear In Progress status on every agent prompt ([acafc43](https://github.com/ngramx/ngramx/commit/acafc439ff2cf31ff7522bb507823ac219be5542))

## [2.23.9](https://github.com/ngramx/ngramx/compare/v2.23.8...v2.23.9) (2026-05-30)


### Bug Fixes

* **github-actions:** trigger linear-status-sync on workflow_run ([176b574](https://github.com/ngramx/ngramx/commit/176b5743fc894f063b21c773b95e5ba8257712f0))

## [2.23.8](https://github.com/ngramx/ngramx/compare/v2.23.7...v2.23.8) (2026-05-30)


### Bug Fixes

* **github-actions:** resolve Linear states by name, not per-team UUIDs ([3f85617](https://github.com/ngramx/ngramx/commit/3f85617929ec0c4b48f1788a392728780c8cbfb5))

## [2.23.7](https://github.com/ngramx/ngramx/compare/v2.23.6...v2.23.7) (2026-05-30)


### Bug Fixes

* **github-actions:** surface required org secrets in init output ([f973093](https://github.com/ngramx/ngramx/commit/f9730936425421776036f430c90501aa05e939fa))

## [2.23.6](https://github.com/ngramx/ngramx/compare/v2.23.5...v2.23.6) (2026-05-30)


### Bug Fixes

* **review:** allow cleanup of all worktrees without a ticket argument ([038132a](https://github.com/ngramx/ngramx/commit/038132ace878164267cd8b5c07b8d44c87165a01))
* **worktree:** keep config inside the worktree and retry the docker daemon probe ([54149cd](https://github.com/ngramx/ngramx/commit/54149cdb203217aa7db1e7c6d16763320ddc5166))

## [2.23.5](https://github.com/ngramx/ngramx/compare/v2.23.4...v2.23.5) (2026-05-30)


### Bug Fixes

* **github-actions:** distribute linear-status-sync as a shared caller ([efe7057](https://github.com/ngramx/ngramx/commit/efe7057bcd0fa620dea4988dc94b42f187e9f9c1))

## [2.23.4](https://github.com/ngramx/ngramx/compare/v2.23.3...v2.23.4) (2026-05-30)


### Bug Fixes

* **worktree:** chown worktrees to the developer uid so Laravel can write storage ([cd27025](https://github.com/ngramx/ngramx/commit/cd270253052f61b2ff710fa598611b4a00960011))

## [2.23.3](https://github.com/ngramx/ngramx/compare/v2.23.2...v2.23.3) (2026-05-30)


### Bug Fixes

* **agents:** add Linear status sync rules and dogfood Cursor + Claude ([512caed](https://github.com/ngramx/ngramx/commit/512caedf9da039fc3e864c92b49fd772c4f3b70c))

## [2.23.2](https://github.com/ngramx/ngramx/compare/v2.23.1...v2.23.2) (2026-05-30)


### Bug Fixes

* **output:** make warnings and errors inherit surrounding indentation ([2fd8862](https://github.com/ngramx/ngramx/commit/2fd88626bd7de4d8c900b95c97a7a319158160be))

## [2.23.1](https://github.com/ngramx/ngramx/compare/v2.23.0...v2.23.1) (2026-05-30)


### Bug Fixes

* **review:** reconcile worktree file ownership after reset ([360c119](https://github.com/ngramx/ngramx/commit/360c119e2fd42e3740d19f908e381fce7165e605))

# [2.23.0](https://github.com/ngramx/ngramx/compare/v2.22.1...v2.23.0) (2026-05-30)


### Bug Fixes

* **review:** make worktree git resolve inside containers + merge-safe override ([90076f3](https://github.com/ngramx/ngramx/commit/90076f37f738160aa296ecbbf5024c065d9e85e2))


### Features

* **wait:** probe real service readiness and fail fast on crash loops ([5bf9e74](https://github.com/ngramx/ngramx/commit/5bf9e74483dba1be8c92c307e912375d868ac85b))

## [2.22.1](https://github.com/ngramx/ngramx/compare/v2.22.0...v2.22.1) (2026-05-30)


### Bug Fixes

* **review:** hide generated .cursorignore from the parent's git status ([ebc6670](https://github.com/ngramx/ngramx/commit/ebc6670c3896575713d8e2d85b81fa340ced8d19))

# [2.22.0](https://github.com/ngramx/ngramx/compare/v2.21.1...v2.22.0) (2026-05-30)


### Bug Fixes

* **ci:** unblock release and restore version baseline ([65bf1ea](https://github.com/ngramx/ngramx/commit/65bf1eabd8eec72952c29bb2d0be91eeae81779f))
* **completion:** ship completion templates in phar and auto-install ([b9272c7](https://github.com/ngramx/ngramx/commit/b9272c75ef93cce818916e76e3baf6a58c2c53d1))
* **ports:** preserve env-var interpolation in compose port mappings ([806d064](https://github.com/ngramx/ngramx/commit/806d064ead17250f36116d1e3fe882d5e5e80604))
* **review:** surface git output when branch checkout fails ([9519a4b](https://github.com/ngramx/ngramx/commit/9519a4bfccef7c124c0b44a805e6c8ce524ca016))


### Features

* Added --worktree to code review command and moved a lot of AGENTS.md to skills and made sure cursorules are also written because instructions were being ignored ([4dd8ef1](https://github.com/ngramx/ngramx/commit/4dd8ef135da8c391b0e161bca8e4bcfcb07f9240))

# 1.0.0 (2026-05-30)


### Bug Fixes

* add blank line before config warnings in up and rebuild ([ceb055f](https://github.com/ngramx/ngramx/commit/ceb055f3ebad853387f6a5acefbaca4f02d60043))
* **agents:** reorder templates so ticket workflow appears last in AGENTS.md ([bbe0a53](https://github.com/ngramx/ngramx/commit/bbe0a5334ec3d5da4375e4f8c3848fd3f33fdb9f))
* **agents:** tidy branch-name rule and strip trailing whitespace in ticket-workflow template ([3deabac](https://github.com/ngramx/ngramx/commit/3deabac9c32e8914bd745a604d3d84198d3064ab))
* change default timeout on user commands ([8ef7db7](https://github.com/ngramx/ngramx/commit/8ef7db7f104b0cbbfdfaf63f152ed481810ace2d))
* check if we can bind to a port not just if something is listening when checking for port conflicts ([4ba9a27](https://github.com/ngramx/ngramx/commit/4ba9a274b82117b55c3b1400050745ef1c84af2a))
* **ci:** add package-lock.json for reproducible builds ([b12557f](https://github.com/ngramx/ngramx/commit/b12557f9a34d77fed0bfba5f847201dc9d0a3cdd))
* cleanup stale containers ([f060f86](https://github.com/ngramx/ngramx/commit/f060f86b04ddaa79e5a4c0bf16aa406ff0bfc6c8))
* completion file lookup matches partial ticket numbers and drops @ prefix ([930886e](https://github.com/ngramx/ngramx/commit/930886e60be33d71e5543baefcf55f647cc504f6))
* container cleanup ([40e4984](https://github.com/ngramx/ngramx/commit/40e49844730a25953ccbb39da9b9d2eab33fad0c))
* container namespacing ([5b045e0](https://github.com/ngramx/ngramx/commit/5b045e037cb81f1477d9d69a80b763442da00491))
* container namespacing wasn't working correctly ([e6b00b1](https://github.com/ngramx/ngramx/commit/e6b00b1cd8792e9d90d7135c753bf7b06e0572a7))
* correct PS1 escape sequences for Docker env var passthrough ([ec16ecb](https://github.com/ngramx/ngramx/commit/ec16ecb04b9811a086318a5d4d33eef1cb415880))
* **down:** guard lock read when JSON is corrupt or unreadable ([d671c29](https://github.com/ngramx/ngramx/commit/d671c298a35b42907b9ac6be223c53c65ba05e6c))
* **etc-hosts-hint:** skip raw IP hostnames (gethostbyname ambiguity) ([735e176](https://github.com/ngramx/ngramx/commit/735e1765b61a3b329ccc851aeeb7a498e71bb8e7))
* fix phpstan errors ([6ac7724](https://github.com/ngramx/ngramx/commit/6ac77243e1acfb66d0d2f8d15a7af11fccff95e6))
* fix phpstan tests ([591a14f](https://github.com/ngramx/ngramx/commit/591a14f50f09ff3deb0c41ecc45e50868b9eaa53))
* fix unit tests for shellf command ([1303be1](https://github.com/ngramx/ngramx/commit/1303be10f07498283862adec20cc1869416270b5))
* handle potential null return from preg_replace in ComposeOverrideGenerator ([9c14bd6](https://github.com/ngramx/ngramx/commit/9c14bd6bc1da75b832cb051d01eaa0757fea601a))
* increase timeout when rebuilding and allow user to provide timout length ([6f18c82](https://github.com/ngramx/ngramx/commit/6f18c82df5d1c060c4f056f2668f4a1bba2e2e30))
* **init-github-actions:** default --php-version to 8.3 (was 8.2) ([399b598](https://github.com/ngramx/ngramx/commit/399b59879febf40d8acb09e990263c56e757f8f9))
* make sure .gitkeep is added to .cortex/ folders ([157010f](https://github.com/ngramx/ngramx/commit/157010f5f1a97ed0923371de89917c4c63facad6))
* move config warnings to appear after config loading in up/rebuild ([4a4230a](https://github.com/ngramx/ngramx/commit/4a4230af34c4597e780483bfc73657eea34e8444))
* port offset ([c84f736](https://github.com/ngramx/ngramx/commit/c84f73636fda4395ec77eaf59857bcf1cf6477d6))
* prune stale remotes and fast-forward existing local branches on review checkout ([2a9ad12](https://github.com/ngramx/ngramx/commit/2a9ad120b8d4ad372db5a75bd528cddabe2a37d5))
* remove unused mock setup that caused PHPStan error ([1d60c14](https://github.com/ngramx/ngramx/commit/1d60c149f54ab70649409bcd77697e14fe8bb3ce))
* remove unused mock setup that caused PHPStan error ([472b188](https://github.com/ngramx/ngramx/commit/472b1885fbbf0aecfc9ec829b9237a08adf05af7))
* satisfy PHPStan in DockerCompose and SetupOrchestrator tests ([84bc5f9](https://github.com/ngramx/ngramx/commit/84bc5f99c5733a7d761268f3d5ce078ec4edec24))
* satisfy PHPStan level 8 in ReviewCommandTest ([b6b89b8](https://github.com/ngramx/ngramx/commit/b6b89b8ac63e248211cb53dd5b1b1012af66a9c0))
* tests on 8.3 ([715c117](https://github.com/ngramx/ngramx/commit/715c11759b032924e1ad6aba6f310209f3346fbf))
* tighten service status spacing and use purple for all non-error statuses ([07b1b15](https://github.com/ngramx/ngramx/commit/07b1b157ee808ee9ffc9cea8b878b785c6e960e6))
* **up:** probe and "Access at" URLs follow --port-offset / --avoid-conflicts ([fa5759f](https://github.com/ngramx/ngramx/commit/fa5759fc7a544cd37099a76106b3077eb2732f05))
* use !reset tag instead of !override for empty ports in compose override ([c1a3f6f](https://github.com/ngramx/ngramx/commit/c1a3f6f5302069c91670316c4e51a520a9d792e2))
* use /dev/tty for interactive shell to preserve terminal for readline ([4dcf221](https://github.com/ngramx/ngramx/commit/4dcf22130a8210df4c3a23665690cccdbbf2f1fb))
* use direct bash invocation with Docker env var for TTY support ([2df8b2f](https://github.com/ngramx/ngramx/commit/2df8b2fae82b7610ae76c0e5954f3e3e56be0a79))
* use direct bash invocation with Docker env var for TTY support ([06ef303](https://github.com/ngramx/ngramx/commit/06ef303528235617ac5ed88da8fe40056c15a09d))
* use docker to scan ports becausse we were chec king ports inside the container than the cortex command was running, but we're using docker socket to create the containers on the host ([2467a44](https://github.com/ngramx/ngramx/commit/2467a44a429b9487c8cf272955665ae1431eee28))
* use proc_open with direct FD inheritance for interactive shell ([38d2c4f](https://github.com/ngramx/ngramx/commit/38d2c4f533980af80a85ace8f6e6b404050dd024))


### Features

* add --no-host-mapping flag to cortex up command ([b7613e0](https://github.com/ngramx/ngramx/commit/b7613e0e02342c58b517a75b64c1bbfb40bf6971))
* add --quick option to review command to use clear instead of fresh ([b38e4b5](https://github.com/ngramx/ngramx/commit/b38e4b579fc1b9b2751544a8db4c6b2b30236e12))
* add auto-merge workflow and Linear ticket conventions for agent-driven PR routing ([0a07e43](https://github.com/ngramx/ngramx/commit/0a07e4379f6bb1f7b83ba73d169e5cc9074d60ad))
* Add cortex shell command ([02eadb9](https://github.com/ngramx/ngramx/commit/02eadb93e5e97b896879ac15dcc2bcb44e6c935d))
* add Herd service management, cortex logs command, and shell TTY fix ([afa0779](https://github.com/ngramx/ngramx/commit/afa0779c16a023d47d18aa2cbb6f91e71b9af548))
* Add init command for project setup ([a0ce800](https://github.com/ngramx/ngramx/commit/a0ce8007dab73b48387ec8ff9848732fbb7dc3bd))
* add recommended lifecycle commands (clear, fresh, rebuild) ([71a240e](https://github.com/ngramx/ngramx/commit/71a240e4d5f7b76db350bc21548727eda4f129d9))
* add secrets config ([209ea0d](https://github.com/ngramx/ngramx/commit/209ea0d84101eaf270b23d057a000e5a02ff83da))
* Add self-update command for Cortex CLI ([ada23fe](https://github.com/ngramx/ngramx/commit/ada23febf4cf1215b638570169523060acdf330b))
* added --avoid-conflicts and other options for namspacing containers and avoiding port conflicts ([ee0a894](https://github.com/ngramx/ngramx/commit/ee0a894d2ecdda95deb2faff2319d60c64c6a254))
* Added --worktree to code review command and moved a lot of AGENTS.md to skills and made sure cursorules are also written because instructions were being ignored ([4dd8ef1](https://github.com/ngramx/ngramx/commit/4dd8ef135da8c391b0e161bca8e4bcfcb07f9240))
* Added app_url option to specify how to access the app after cortex up ([af01d60](https://github.com/ngramx/ngramx/commit/af01d6052241acf1fe1f98c81adefb03e2add224))
* Added app_url option to specify how to access the app after cotext up ([cd51c30](https://github.com/ngramx/ngramx/commit/cd51c3089619d6f8687fb976623284cdd6d8427e))
* Added cortex show-url to show the url for the applicaton running in the development environment ([16235ac](https://github.com/ngramx/ngramx/commit/16235acd9238da51376ccbaa3d5c26cb78165e1f))
* added global coding instructions to CLAUDE.md on cortex init ([e62ed05](https://github.com/ngramx/ngramx/commit/e62ed0526df8e5e2c590e46c7acfaf3121a01c3b))
* added parallel processing for user defined commands ([97c99ec](https://github.com/ngramx/ngramx/commit/97c99ec720d2dccdbbfe41887280a261b039a11e))
* **agents:** drop parent-ticket / sub-issue workflow from agent instructions ([28dbb8c](https://github.com/ngramx/ngramx/commit/28dbb8c55948d93342dbb3a981b8e4c318d14bbb))
* alpha changes by Chris ([d40e5a5](https://github.com/ngramx/ngramx/commit/d40e5a589df1ad208044437a04d2ebcf334bf547))
* **auto-merge:** gate on size:small + risk:low labels classified by agents ([2b5ecdf](https://github.com/ngramx/ngramx/commit/2b5ecdf9aca83af8a7ed77bd8a73e5974bc679c1))
* **commands:** add new 'n8n normalise' command ([5f3ba39](https://github.com/ngramx/ngramx/commit/5f3ba399a0922f0042efd795d67c2a508510e800))
* **commands:** add new 'n8n normalise' command ([c28dd61](https://github.com/ngramx/ngramx/commit/c28dd61b3c55fde81e056db70b951f3679b176d4))
* **commands:** add new 'review' command ([403aa81](https://github.com/ngramx/ngramx/commit/403aa818b9e94ef6103af4271769ffbef9035661))
* complete cortex CLI v1.0 ([c9adffd](https://github.com/ngramx/ngramx/commit/c9adffd46db6e42f295e417a08721bcf970a7815))
* complete cortex CLI v1.0.0 ([de3dc5b](https://github.com/ngramx/ngramx/commit/de3dc5be7ed4b8f3a2dc1adb57ffad5541a446af))
* cortex init now creates a cortex.md claude rule file ([da5aba6](https://github.com/ngramx/ngramx/commit/da5aba6b461d6d116ae257d910029a86677043b7))
* deploy Cortex Coder on a new release ([481bc95](https://github.com/ngramx/ngramx/commit/481bc950d13694bbb0907aa93d7b2269c7c24e90))
* detect crash-looping services during cortex up ([fce5e90](https://github.com/ngramx/ngramx/commit/fce5e90c3ade3bb5df5d60269508c891df19c58d))
* enumerate AGENTS.md template files with scandir so it works inside a Phar ([6b272a4](https://github.com/ngramx/ngramx/commit/6b272a44f12ef1f7f5c1b2c3407f3b901a673b73))
* fully automated releases with semantic-release ([d9704f3](https://github.com/ngramx/ngramx/commit/d9704f3da61ce1df103218cc35c9ade71521b058))
* Implement cortex shell subcommand ([3527cdd](https://github.com/ngramx/ngramx/commit/3527cdd9414cc42ae789f91abb626758046e8647))
* improve Docker startup UX with daemon detection, first-run messaging, and live container status ([69e2dbb](https://github.com/ngramx/ngramx/commit/69e2dbb40018c1b47c550268efef18089d6ce4a3))
* **init-github-actions:** use GitHub native auto-merge in caller template ([3bc31fb](https://github.com/ngramx/ngramx/commit/3bc31fb8fcd532cc3b0f835c4d1eefbd9d5e2dd0))
* **init:** save Claude files to ~/.claude for user-wide configuration ([8263ea1](https://github.com/ngramx/ngramx/commit/8263ea198db4589bb094f278122fa0d9f625a2c5))
* instruct agents to pre-create the parent branch and target it from sub-issue PRs ([64b877f](https://github.com/ngramx/ngramx/commit/64b877fee09c2beb55ec1e3af0093638bf112c7b))
* log output on up and rebuild, adjust timeouts, update docs for review command ([27b3c78](https://github.com/ngramx/ngramx/commit/27b3c78486282403da5ba13877d5347ee3ddae7b))
* n8n import command ([e7962ae](https://github.com/ngramx/ngramx/commit/e7962aee7415d591159d5a9598c4f302ff9e06c4))
* review command uses cortex fresh and displays completion URLs ([1be72db](https://github.com/ngramx/ngramx/commit/1be72db1d0349e3238d6bb22d57ca0e093c64e8f))
* shorten recommended command descriptions in config warnings ([88df8d1](https://github.com/ngramx/ngramx/commit/88df8d119b1fefa074b66688caf60186c482a1e6))
* show internal Docker URL when using --no-host-mapping with namespace ([adf4b11](https://github.com/ngramx/ngramx/commit/adf4b11db81c9d6214a61cd629b5abd6608a40f5))
* simplify README installation docs ([aba28d5](https://github.com/ngramx/ngramx/commit/aba28d5956bfa2a532b4b295793375d72613b401))
* **up:** add --rebuild option to force Docker image rebuilds ([0cb71b3](https://github.com/ngramx/ngramx/commit/0cb71b35bbfb910b3ebab88afa90c50885b0a31e))
* update AGENTS.md to include guidance for creating linear tickets ([181d4e3](https://github.com/ngramx/ngramx/commit/181d4e3a53aaf1ee9fdf304d43dd675e016baba4))
* **up:** detect and auto-recover network-detached containers ([cc04bd6](https://github.com/ngramx/ngramx/commit/cc04bd6144f766326eaf5e22b13e7880e31c6d09))
* **up:** inspect TLS cert and offer to upgrade self-signed to mkcert ([70179ca](https://github.com/ngramx/ngramx/commit/70179ca9703609189b58d08ee0f3290b2a4f55a5))
* **up:** probe docker.app_url after services start, fail loud on 5xx ([ddf831a](https://github.com/ngramx/ngramx/commit/ddf831a31a5b3a9145f84f3d0cf53f6074cc78bd))
* **up:** suggest /etc/hosts line when app_url hostname does not resolve ([fa0241c](https://github.com/ngramx/ngramx/commit/fa0241cf2abc9e2661f89ce757504e30185b954e))
* **visibility:** surface previously-silent boot and compose failures ([b2ef04c](https://github.com/ngramx/ngramx/commit/b2ef04c38dbba5d11e03e7f2b832b0587c59f2fd))


### BREAKING CHANGES

* **init:** Claude files are now saved to ~/.claude/ instead of
.claude/ in the project directory. Existing project-level files will
not be migrated automatically.

Co-Authored-By: Claude Opus 4.5 <noreply@anthropic.com>

## [2.21.1](https://github.com/ngramx/ngramx/compare/v2.21.0...v2.21.1) (2026-05-30)


### Bug Fixes

* **agents:** reorder templates so ticket workflow appears last in AGENTS.md ([bbe0a53](https://github.com/ngramx/ngramx/commit/bbe0a5334ec3d5da4375e4f8c3848fd3f33fdb9f))

# [2.21.0](https://github.com/ngramx/ngramx/compare/v2.20.2...v2.21.0) (2026-05-15)


### Bug Fixes

* **up:** probe and "Access at" URLs follow --port-offset / --avoid-conflicts ([fa5759f](https://github.com/ngramx/ngramx/commit/fa5759fc7a544cd37099a76106b3077eb2732f05))


### Features

* **up:** detect and auto-recover network-detached containers ([cc04bd6](https://github.com/ngramx/ngramx/commit/cc04bd6144f766326eaf5e22b13e7880e31c6d09))
* **up:** inspect TLS cert and offer to upgrade self-signed to mkcert ([70179ca](https://github.com/ngramx/ngramx/commit/70179ca9703609189b58d08ee0f3290b2a4f55a5))
* **up:** probe docker.app_url after services start, fail loud on 5xx ([ddf831a](https://github.com/ngramx/ngramx/commit/ddf831a31a5b3a9145f84f3d0cf53f6074cc78bd))
* **visibility:** surface previously-silent boot and compose failures ([b2ef04c](https://github.com/ngramx/ngramx/commit/b2ef04c38dbba5d11e03e7f2b832b0587c59f2fd))

## [2.20.2](https://github.com/ngramx/ngramx/compare/v2.20.1...v2.20.2) (2026-05-10)


### Bug Fixes

* **init-github-actions:** default --php-version to 8.3 (was 8.2) ([399b598](https://github.com/ngramx/ngramx/commit/399b59879febf40d8acb09e990263c56e757f8f9))

## [2.20.1](https://github.com/ngramx/ngramx/compare/v2.20.0...v2.20.1) (2026-05-10)


### Bug Fixes

* **agents:** tidy branch-name rule and strip trailing whitespace in ticket-workflow template ([3deabac](https://github.com/ngramx/ngramx/commit/3deabac9c32e8914bd745a604d3d84198d3064ab))

# [2.20.0](https://github.com/ngramx/ngramx/compare/v2.19.0...v2.20.0) (2026-05-10)


### Features

* **auto-merge:** gate on size:small + risk:low labels classified by agents ([2b5ecdf](https://github.com/ngramx/ngramx/commit/2b5ecdf9aca83af8a7ed77bd8a73e5974bc679c1))

# [2.19.0](https://github.com/ngramx/ngramx/compare/v2.18.0...v2.19.0) (2026-05-10)


### Features

* **agents:** drop parent-ticket / sub-issue workflow from agent instructions ([28dbb8c](https://github.com/ngramx/ngramx/commit/28dbb8c55948d93342dbb3a981b8e4c318d14bbb))

# [2.18.0](https://github.com/ngramx/ngramx/compare/v2.17.0...v2.18.0) (2026-05-10)


### Features

* **init-github-actions:** use GitHub native auto-merge in caller template ([3bc31fb](https://github.com/ngramx/ngramx/commit/3bc31fb8fcd532cc3b0f835c4d1eefbd9d5e2dd0))

# [2.17.0](https://github.com/ngramx/ngramx/compare/v2.16.0...v2.17.0) (2026-05-10)


### Features

* instruct agents to pre-create the parent branch and target it from sub-issue PRs ([64b877f](https://github.com/ngramx/ngramx/commit/64b877fee09c2beb55ec1e3af0093638bf112c7b))

# [2.16.0](https://github.com/ngramx/ngramx/compare/v2.15.0...v2.16.0) (2026-05-10)


### Features

* enumerate AGENTS.md template files with scandir so it works inside a Phar ([6b272a4](https://github.com/ngramx/ngramx/commit/6b272a44f12ef1f7f5c1b2c3407f3b901a673b73))

# [2.15.0](https://github.com/ngramx/ngramx/compare/v2.14.0...v2.15.0) (2026-05-10)


### Features

* add auto-merge workflow and Linear ticket conventions for agent-driven PR routing ([0a07e43](https://github.com/ngramx/ngramx/commit/0a07e4379f6bb1f7b83ba73d169e5cc9074d60ad))

# [2.14.0](https://github.com/ngramx/ngramx/compare/v2.13.0...v2.14.0) (2026-05-10)


### Features

* update AGENTS.md to include guidance for creating linear tickets ([181d4e3](https://github.com/ngramx/ngramx/commit/181d4e3a53aaf1ee9fdf304d43dd675e016baba4))

# [2.13.0](https://github.com/ngramx/ngramx/compare/v2.12.1...v2.13.0) (2026-04-30)


### Bug Fixes

* **etc-hosts-hint:** skip raw IP hostnames (gethostbyname ambiguity) ([735e176](https://github.com/ngramx/ngramx/commit/735e1765b61a3b329ccc851aeeb7a498e71bb8e7))


### Features

* **up:** suggest /etc/hosts line when app_url hostname does not resolve ([fa0241c](https://github.com/ngramx/ngramx/commit/fa0241cf2abc9e2661f89ce757504e30185b954e))

## [2.12.1](https://github.com/ngramx/ngramx/compare/v2.12.0...v2.12.1) (2026-04-30)


### Bug Fixes

* **down:** guard lock read when JSON is corrupt or unreadable ([d671c29](https://github.com/ngramx/ngramx/commit/d671c298a35b42907b9ac6be223c53c65ba05e6c))

# [2.12.0](https://github.com/ngramx/ngramx/compare/v2.11.1...v2.12.0) (2026-04-22)


### Features

* detect crash-looping services during ngramx up ([fce5e90](https://github.com/ngramx/ngramx/commit/fce5e90c3ade3bb5df5d60269508c891df19c58d))

## [2.11.1](https://github.com/ngramx/ngramx/compare/v2.11.0...v2.11.1) (2026-04-19)


### Bug Fixes

* prune stale remotes and fast-forward existing local branches on review checkout ([2a9ad12](https://github.com/ngramx/ngramx/commit/2a9ad120b8d4ad372db5a75bd528cddabe2a37d5))

# [2.11.0](https://github.com/ngramx/ngramx/compare/v2.10.0...v2.11.0) (2026-04-18)


### Features

* added parallel processing for user defined commands ([97c99ec](https://github.com/ngramx/ngramx/commit/97c99ec720d2dccdbbfe41887280a261b039a11e))

# [2.10.0](https://github.com/ngramx/ngramx/compare/v2.9.1...v2.10.0) (2026-04-18)


### Features

* log output on up and rebuild, adjust timeouts, update docs for review command ([27b3c78](https://github.com/ngramx/ngramx/commit/27b3c78486282403da5ba13877d5347ee3ddae7b))

## [2.9.1](https://github.com/ngramx/ngramx/compare/v2.9.0...v2.9.1) (2026-04-16)


### Bug Fixes

* completion file lookup matches partial ticket numbers and drops @ prefix ([930886e](https://github.com/ngramx/ngramx/commit/930886e60be33d71e5543baefcf55f647cc504f6))

# [2.9.0](https://github.com/ngramx/ngramx/compare/v2.8.0...v2.9.0) (2026-04-16)


### Features

* add --quick option to review command to use clear instead of fresh ([b38e4b5](https://github.com/ngramx/ngramx/commit/b38e4b579fc1b9b2751544a8db4c6b2b30236e12))

# [2.8.0](https://github.com/ngramx/ngramx/compare/v2.7.0...v2.8.0) (2026-04-16)


### Bug Fixes

* satisfy PHPStan level 8 in ReviewCommandTest ([b6b89b8](https://github.com/ngramx/ngramx/commit/b6b89b8ac63e248211cb53dd5b1b1012af66a9c0))


### Features

* review command uses ngramx fresh and displays completion URLs ([1be72db](https://github.com/ngramx/ngramx/commit/1be72db1d0349e3238d6bb22d57ca0e093c64e8f))

# [2.7.0](https://github.com/ngramx/ngramx/compare/v2.6.0...v2.7.0) (2026-04-15)


### Features

* simplify README installation docs ([aba28d5](https://github.com/ngramx/ngramx/commit/aba28d5956bfa2a532b4b295793375d72613b401))

# [2.6.0](https://github.com/ngramx/ngramx/compare/v2.5.0...v2.6.0) (2026-04-15)


### Bug Fixes

* add blank line before config warnings in up and rebuild ([ceb055f](https://github.com/ngramx/ngramx/commit/ceb055f3ebad853387f6a5acefbaca4f02d60043))
* move config warnings to appear after config loading in up/rebuild ([4a4230a](https://github.com/ngramx/ngramx/commit/4a4230af34c4597e780483bfc73657eea34e8444))
* satisfy PHPStan in DockerCompose and SetupOrchestrator tests ([84bc5f9](https://github.com/ngramx/ngramx/commit/84bc5f99c5733a7d761268f3d5ce078ec4edec24))
* tighten service status spacing and use purple for all non-error statuses ([07b1b15](https://github.com/ngramx/ngramx/commit/07b1b157ee808ee9ffc9cea8b878b785c6e960e6))


### Features

* improve Docker startup UX with daemon detection, first-run messaging, and live container status ([69e2dbb](https://github.com/ngramx/ngramx/commit/69e2dbb40018c1b47c550268efef18089d6ce4a3))
* shorten recommended command descriptions in config warnings ([88df8d1](https://github.com/ngramx/ngramx/commit/88df8d119b1fefa074b66688caf60186c482a1e6))

# [2.5.0](https://github.com/ngramx/ngramx/compare/v2.4.1...v2.5.0) (2026-04-15)


### Features

* add recommended lifecycle commands (clear, fresh, rebuild) ([71a240e](https://github.com/ngramx/ngramx/commit/71a240e4d5f7b76db350bc21548727eda4f129d9))

## [2.4.1](https://github.com/ngramx/ngramx/compare/v2.4.0...v2.4.1) (2026-03-31)


### Bug Fixes

* increase timeout when rebuilding and allow user to provide timout length ([6f18c82](https://github.com/ngramx/ngramx/commit/6f18c82df5d1c060c4f056f2668f4a1bba2e2e30))

# [2.4.0](https://github.com/ngramx/ngramx/compare/v2.3.0...v2.4.0) (2026-03-31)


### Features

* **up:** add --rebuild option to force Docker image rebuilds ([0cb71b3](https://github.com/ngramx/ngramx/commit/0cb71b35bbfb910b3ebab88afa90c50885b0a31e))

# [2.3.0](https://github.com/ngramx/ngramx/compare/v2.2.0...v2.3.0) (2026-03-25)


### Bug Fixes

* correct PS1 escape sequences for Docker env var passthrough ([ec16ecb](https://github.com/ngramx/ngramx/commit/ec16ecb04b9811a086318a5d4d33eef1cb415880))
* remove unused mock setup that caused PHPStan error ([1d60c14](https://github.com/ngramx/ngramx/commit/1d60c149f54ab70649409bcd77697e14fe8bb3ce))
* remove unused mock setup that caused PHPStan error ([472b188](https://github.com/ngramx/ngramx/commit/472b1885fbbf0aecfc9ec829b9237a08adf05af7))
* use /dev/tty for interactive shell to preserve terminal for readline ([4dcf221](https://github.com/ngramx/ngramx/commit/4dcf22130a8210df4c3a23665690cccdbbf2f1fb))
* use direct bash invocation with Docker env var for TTY support ([2df8b2f](https://github.com/ngramx/ngramx/commit/2df8b2fae82b7610ae76c0e5954f3e3e56be0a79))
* use direct bash invocation with Docker env var for TTY support ([06ef303](https://github.com/ngramx/ngramx/commit/06ef303528235617ac5ed88da8fe40056c15a09d))
* use proc_open with direct FD inheritance for interactive shell ([38d2c4f](https://github.com/ngramx/ngramx/commit/38d2c4f533980af80a85ace8f6e6b404050dd024))


### Features

* add Herd service management, ngramx logs command, and shell TTY fix ([afa0779](https://github.com/ngramx/ngramx/commit/afa0779c16a023d47d18aa2cbb6f91e71b9af548))
* alpha changes by Chris ([d40e5a5](https://github.com/ngramx/ngramx/commit/d40e5a589df1ad208044437a04d2ebcf334bf547))

# [2.3.0-alpha.5](https://github.com/ngramx/ngramx/compare/v2.3.0-alpha.4...v2.3.0-alpha.5) (2026-03-15)


### Bug Fixes

* use /dev/tty for interactive shell to preserve terminal for readline ([4dcf221](https://github.com/ngramx/ngramx/commit/4dcf22130a8210df4c3a23665690cccdbbf2f1fb))

# [2.3.0-alpha.4](https://github.com/ngramx/ngramx/compare/v2.3.0-alpha.3...v2.3.0-alpha.4) (2026-03-15)


### Bug Fixes

* remove unused mock setup that caused PHPStan error ([1d60c14](https://github.com/ngramx/ngramx/commit/1d60c149f54ab70649409bcd77697e14fe8bb3ce))
* use direct bash invocation with Docker env var for TTY support ([06ef303](https://github.com/ngramx/ngramx/commit/06ef303528235617ac5ed88da8fe40056c15a09d))
* use proc_open with direct FD inheritance for interactive shell ([38d2c4f](https://github.com/ngramx/ngramx/commit/38d2c4f533980af80a85ace8f6e6b404050dd024))

# [2.3.0-alpha.3](https://github.com/ngramx/ngramx/compare/v2.3.0-alpha.2...v2.3.0-alpha.3) (2026-03-15)


### Bug Fixes

* remove unused mock setup that caused PHPStan error ([472b188](https://github.com/ngramx/ngramx/commit/472b1885fbbf0aecfc9ec829b9237a08adf05af7))
* use direct bash invocation with Docker env var for TTY support ([2df8b2f](https://github.com/ngramx/ngramx/commit/2df8b2fae82b7610ae76c0e5954f3e3e56be0a79))

# [2.3.0-alpha.2](https://github.com/ngramx/ngramx/compare/v2.3.0-alpha.1...v2.3.0-alpha.2) (2026-03-15)


### Bug Fixes

* correct PS1 escape sequences for Docker env var passthrough ([ec16ecb](https://github.com/ngramx/ngramx/commit/ec16ecb04b9811a086318a5d4d33eef1cb415880))

# [2.3.0-alpha.1](https://github.com/ngramx/ngramx/compare/v2.2.0...v2.3.0-alpha.1) (2026-03-15)


### Features

* add Herd service management, ngramx logs command, and shell TTY fix ([afa0779](https://github.com/ngramx/ngramx/commit/afa0779c16a023d47d18aa2cbb6f91e71b9af548))

# [2.2.0](https://github.com/ngramx/ngramx/compare/v2.1.0...v2.2.0) (2026-03-04)


### Features

* add secrets config ([209ea0d](https://github.com/ngramx/ngramx/commit/209ea0d84101eaf270b23d057a000e5a02ff83da))

# [2.1.0](https://github.com/ngramx/ngramx/compare/v2.0.0...v2.1.0) (2026-03-03)


### Features

* **commands:** add new 'n8n normalise' command ([5f3ba39](https://github.com/ngramx/ngramx/commit/5f3ba399a0922f0042efd795d67c2a508510e800))
* **commands:** add new 'n8n normalise' command ([c28dd61](https://github.com/ngramx/ngramx/commit/c28dd61b3c55fde81e056db70b951f3679b176d4))

# [2.0.0](https://github.com/ngramx/ngramx/compare/v1.13.0...v2.0.0) (2026-01-28)


### Features

* **init:** save Claude files to ~/.claude for user-wide configuration ([8263ea1](https://github.com/ngramx/ngramx/commit/8263ea198db4589bb094f278122fa0d9f625a2c5))


### BREAKING CHANGES

* **init:** Claude files are now saved to ~/.claude/ instead of
.claude/ in the project directory. Existing project-level files will
not be migrated automatically.

Co-Authored-By: Claude Opus 4.5 <noreply@anthropic.com>

# [1.13.0](https://github.com/ngramx/ngramx/compare/v1.12.1...v1.13.0) (2026-01-28)


### Features

* show internal Docker URL when using --no-host-mapping with namespace ([adf4b11](https://github.com/ngramx/ngramx/commit/adf4b11db81c9d6214a61cd629b5abd6608a40f5))

## [1.12.1](https://github.com/ngramx/ngramx/compare/v1.12.0...v1.12.1) (2026-01-27)


### Bug Fixes

* use !reset tag instead of !override for empty ports in compose override ([c1a3f6f](https://github.com/ngramx/ngramx/commit/c1a3f6f5302069c91670316c4e51a520a9d792e2))

# [1.12.0](https://github.com/ngramx/ngramx/compare/v1.11.0...v1.12.0) (2026-01-27)


### Bug Fixes

* handle potential null return from preg_replace in ComposeOverrideGenerator ([9c14bd6](https://github.com/ngramx/ngramx/commit/9c14bd6bc1da75b832cb051d01eaa0757fea601a))


### Features

* add --no-host-mapping flag to ngramx up command ([b7613e0](https://github.com/ngramx/ngramx/commit/b7613e0e02342c58b517a75b64c1bbfb40bf6971))

# [1.11.0](https://github.com/ngramx/ngramx/compare/v1.10.0...v1.11.0) (2026-01-13)


### Features

* n8n import command ([e7962ae](https://github.com/ngramx/ngramx/commit/e7962aee7415d591159d5a9598c4f302ff9e06c4))

# [1.10.0](https://github.com/ngramx/ngramx/compare/v1.9.0...v1.10.0) (2026-01-08)


### Bug Fixes

* tests on 8.3 ([715c117](https://github.com/ngramx/ngramx/commit/715c11759b032924e1ad6aba6f310209f3346fbf))


### Features

* Added ngramx show-url to show the url for the applicaton running in the development environment ([16235ac](https://github.com/ngramx/ngramx/commit/16235acd9238da51376ccbaa3d5c26cb78165e1f))

# [1.9.0](https://github.com/ngramx/ngramx/compare/v1.8.0...v1.9.0) (2026-01-07)


### Features

* added global coding instructions to CLAUDE.md on ngramx init ([e62ed05](https://github.com/ngramx/ngramx/commit/e62ed0526df8e5e2c590e46c7acfaf3121a01c3b))

# [1.8.0](https://github.com/ngramx/ngramx/compare/v1.7.0...v1.8.0) (2026-01-07)


### Features

* ngramx init now creates a ngramx.md claude rule file ([da5aba6](https://github.com/ngramx/ngramx/commit/da5aba6b461d6d116ae257d910029a86677043b7))

# [1.7.0](https://github.com/ngramx/ngramx/compare/v1.6.2...v1.7.0) (2025-12-08)


### Features

* **commands:** add new 'review' command ([403aa81](https://github.com/ngramx/ngramx/commit/403aa818b9e94ef6103af4271769ffbef9035661))

## [1.6.2](https://github.com/ngramx/ngramx/compare/v1.6.1...v1.6.2) (2025-11-18)


### Bug Fixes

* change default timeout on user commands ([8ef7db7](https://github.com/ngramx/ngramx/commit/8ef7db7f104b0cbbfdfaf63f152ed481810ace2d))

## [1.6.1](https://github.com/ngramx/ngramx/compare/v1.6.0...v1.6.1) (2025-11-08)


### Bug Fixes

* fix phpstan errors ([6ac7724](https://github.com/ngramx/ngramx/commit/6ac77243e1acfb66d0d2f8d15a7af11fccff95e6))
* use docker to scan ports becausse we were chec king ports inside the container than the ngramx command was running, but we're using docker socket to create the containers on the host ([2467a44](https://github.com/ngramx/ngramx/commit/2467a44a429b9487c8cf272955665ae1431eee28))

# [1.6.0](https://github.com/ngramx/ngramx/compare/v1.5.6...v1.6.0) (2025-11-08)


### Features

* deploy Cortex Coder on a new release ([481bc95](https://github.com/ngramx/ngramx/commit/481bc950d13694bbb0907aa93d7b2269c7c24e90))

## [1.5.6](https://github.com/ngramx/ngramx/compare/v1.5.5...v1.5.6) (2025-11-08)


### Bug Fixes

* check if we can bind to a port not just if something is listening when checking for port conflicts ([4ba9a27](https://github.com/ngramx/ngramx/commit/4ba9a274b82117b55c3b1400050745ef1c84af2a))

## [1.5.5](https://github.com/ngramx/ngramx/compare/v1.5.4...v1.5.5) (2025-11-08)


### Bug Fixes

* container cleanup ([40e4984](https://github.com/ngramx/ngramx/commit/40e49844730a25953ccbb39da9b9d2eab33fad0c))

## [1.5.4](https://github.com/ngramx/ngramx/compare/v1.5.3...v1.5.4) (2025-11-08)


### Bug Fixes

* cleanup stale containers ([f060f86](https://github.com/ngramx/ngramx/commit/f060f86b04ddaa79e5a4c0bf16aa406ff0bfc6c8))

## [1.5.3](https://github.com/ngramx/ngramx/compare/v1.5.2...v1.5.3) (2025-11-08)


### Bug Fixes

* port offset ([c84f736](https://github.com/ngramx/ngramx/commit/c84f73636fda4395ec77eaf59857bcf1cf6477d6))

## [1.5.2](https://github.com/ngramx/ngramx/compare/v1.5.1...v1.5.2) (2025-11-08)


### Bug Fixes

* container namespacing ([5b045e0](https://github.com/ngramx/ngramx/commit/5b045e037cb81f1477d9d69a80b763442da00491))

## [1.5.1](https://github.com/ngramx/ngramx/compare/v1.5.0...v1.5.1) (2025-11-08)


### Bug Fixes

* container namespacing wasn't working correctly ([e6b00b1](https://github.com/ngramx/ngramx/commit/e6b00b1cd8792e9d90d7135c753bf7b06e0572a7))

# [1.5.0](https://github.com/ngramx/ngramx/compare/v1.4.0...v1.5.0) (2025-11-08)


### Bug Fixes

* fix phpstan tests ([591a14f](https://github.com/ngramx/ngramx/commit/591a14f50f09ff3deb0c41ecc45e50868b9eaa53))


### Features

* added --avoid-conflicts and other options for namspacing containers and avoiding port conflicts ([ee0a894](https://github.com/ngramx/ngramx/commit/ee0a894d2ecdda95deb2faff2319d60c64c6a254))

# [1.4.0](https://github.com/ngramx/ngramx/compare/v1.3.0...v1.4.0) (2025-11-08)


### Features

* Added app_url option to specify how to access the app after ngramx up ([af01d60](https://github.com/ngramx/ngramx/commit/af01d6052241acf1fe1f98c81adefb03e2add224))
* Added app_url option to specify how to access the app after cotext up ([cd51c30](https://github.com/ngramx/ngramx/commit/cd51c3089619d6f8687fb976623284cdd6d8427e))

# [1.3.0](https://github.com/ngramx/ngramx/compare/v1.2.2...v1.3.0) (2025-11-06)


### Bug Fixes

* fix unit tests for shellf command ([1303be1](https://github.com/ngramx/ngramx/commit/1303be10f07498283862adec20cc1869416270b5))


### Features

* Add ngramx shell command ([02eadb9](https://github.com/ngramx/ngramx/commit/02eadb93e5e97b896879ac15dcc2bcb44e6c935d))
* Implement ngramx shell subcommand ([3527cdd](https://github.com/ngramx/ngramx/commit/3527cdd9414cc42ae789f91abb626758046e8647))

## [1.2.2](https://github.com/ngramx/ngramx/compare/v1.2.1...v1.2.2) (2025-11-06)


### Bug Fixes

* make sure .gitkeep is added to .ngramx/ folders ([157010f](https://github.com/ngramx/ngramx/commit/157010f5f1a97ed0923371de89917c4c63facad6))

## [1.2.1](https://github.com/ngramx/ngramx/compare/v1.2.0...v1.2.1) (2025-11-06)

# [1.2.0](https://github.com/ngramx/ngramx/compare/v1.1.1...v1.2.0) (2025-11-06)


### Features

* Add init command for project setup ([a0ce800](https://github.com/ngramx/ngramx/commit/a0ce8007dab73b48387ec8ff9848732fbb7dc3bd))

## [1.1.1](https://github.com/ngramx/ngramx/compare/v1.1.0...v1.1.1) (2025-11-06)

# [1.1.0](https://github.com/ngramx/ngramx/compare/v1.0.6...v1.1.0) (2025-11-06)


### Bug Fixes

* **ci:** add package-lock.json for reproducible builds ([b12557f](https://github.com/ngramx/ngramx/commit/b12557f9a34d77fed0bfba5f847201dc9d0a3cdd))


### Features

* fully automated releases with semantic-release ([d9704f3](https://github.com/ngramx/ngramx/commit/d9704f3da61ce1df103218cc35c9ade71521b058))
