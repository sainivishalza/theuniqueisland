---
description: Build one phase (1-6). Usage - /phase 2
argument-hint: <1-6>
---
Build PHASE $ARGUMENTS only.
1. Read `prompts/phase-$ARGUMENTS.md`, `CLAUDE.md`, and `HANDOFF.md`. Read `PRD.md` / `CLAUDE_CODE_MASTER_PROMPT.md` only for sections that phase names.
2. Use Boost tools (`database-schema`, `search-docs`) instead of guessing. Delegate focused work to subagents (laravel-specialist, ui-designer, frontend-developer, api-designer, etc.) in parallel where independent.
3. Write minimal code: prefer Filament resources + Spatie packages. Run `vendor/bin/pint --dirty` and `php artisan test --compact` at the end.
4. Update HANDOFF.md (done / not done / next). Commit with git (`feat: phase $ARGUMENTS`).
5. Reply in <= 12 lines: what works, how to try it, any decision I must make. Then STOP and tell me to run /clear then `/phase` next.
