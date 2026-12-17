---
description: Review current changes for quality and security
---
Run `git diff --stat` then delegate in parallel: code-reviewer (quality, N+1, dead code, over-engineering) and security-auditor (authz/policies, validation, uploads, XSS, rate limits, secrets). Fix critical/high issues directly with minimal edits. Report max 10 lines.
