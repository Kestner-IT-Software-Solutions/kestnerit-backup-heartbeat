# Contributing

Issues and pull requests are welcome; there is no promise that they will be
handled.

- **This repository is public.** No push URLs, passwords, keys, server names,
  website names, or customer data in code, tests, issues, or commits. Examples
  use `example.com`.
- Write in English.
- Every change has an issue first, then a branch from `main` and a pull request.
  `main` accepts no direct pushes.
- CI must be green: coding standards, Plugin Check, and the behaviour and backup
  tests.
- A change that could send a heartbeat where there was none needs a test. When
  in doubt, the plugin sends nothing.
- A release raises the version in the plugin header, the stable tag, and the
  changelog in `readme.txt`; a maintainer then tags `vX.Y.Z` on `main`.
