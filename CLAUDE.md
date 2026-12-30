# CLAUDE.md

Public WordPress plugin. Read [CONTRIBUTING.md](CONTRIBUTING.md) and
[README.md](README.md); they are binding.

- Public repository: nothing internal, no customer data, no server or website
  names, no push URLs. Use `example.com`.
- English for everything written to Git or GitHub.
- Issue first. Branch `claude/<issue>-<slug>` from `origin/main`. Never push to
  `main`, never force-push, never merge, tag, or release without the
  maintainer's explicit instruction.
- Maintainers of Kestner.IT plan the work in an internal repository; an issue
  there with `status:ready` is the approval to start.
- The stored push URLs are secrets: never print them, log them, or put them into
  an error message.
- When in doubt, the plugin sends nothing.
