# START HERE

## Before you begin (on your PC, one time)
Install: **PHP 8.3** (+ extensions: mbstring, xml, curl, zip, gd, intl, sqlite3, pdo_mysql), **Composer**, **Node 20+** (local build only), **Git**, **Claude Code**.
- Windows easiest: Laravel Herd (https://herd.laravel.com) gives PHP + Composer + Node in one install.
- Mac: Herd too, or `brew install php composer node`.

## Steps
1. Copy this whole folder to your PC, e.g. `~/theuniqueisland`.
2. Open a terminal in it: `cd ~/theuniqueisland`
3. Run the setup script (installs Laravel, all packages, plugins, tools):
   - Mac/Linux/Git-Bash: `bash scripts/setup.sh`
   - Windows PowerShell: `bash scripts/setup.sh` (via Git Bash) or ask Claude: "run scripts/setup.sh step by step"
4. Start Claude Code in the folder: `claude`
5. Type: `/install-check`  (Claude verifies everything installed)
6. Type: `/phase 1`  then review, then `/clear`, then `/phase 2` ... up to `/phase 6`.

## Useful commands inside Claude Code
| Command | What it does |
|---|---|
| `/install-check` | Verify tools, packages, plugins, Boost; fix what's missing |
| `/phase N` | Build phase N (1-6) from `prompts/phase-N.md` |
| `/review` | Run code-reviewer + security-auditor on changes |
| `/perf` | Performance + Lighthouse pass |
| `/status` | Show HANDOFF.md and what's next |
| `/clear` | Reset context between phases (saves tokens) |
| `/compact` | Shrink a long session |

## Token-saving habits
- One phase per session. `/clear` between phases.
- Keep CLAUDE.md short (already is). Don't paste big files into chat; name the path.
- Use Sonnet for building; switch to Opus (`/model`) only for hard design or debugging.
- Run `npx codeburn` now and then to see where tokens go.

## If something fails
Tell Claude: "setup.sh failed at <step>, fix it" and paste the last 20 lines of output.
