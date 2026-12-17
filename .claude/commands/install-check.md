---
description: Verify all tools, packages, plugins and Boost are installed; fix gaps
---
Verify the setup, fix anything missing, report in max 15 lines.
1. Run `php -v`, `composer -V`, `node -v`, `git --version`.
2. `composer show | rg -i 'filament|sanctum|permission|medialibrary|responsecache|sitemap|activitylog|backup|honeypot|query-builder|scramble|socialite|excel|intervention|boost|pest|pint'` - install anything missing from the list in CLAUDE_CODE_MASTER_PROMPT.md (STACK section).
3. Confirm `php artisan boost:install` was done (CLAUDE.md guidelines + MCP server). If not, run it (select Claude Code + Spatie guidelines).
4. Confirm npm libs: tailwindcss alpinejs htmx.org aos swiper glightbox leaflet flatpickr. Install missing.
5. Confirm `.claude/agents/` has 10 agents; run `/plugin` check for wshobson/agents plugins listed in scripts/setup.sh; install missing ones.
6. `php artisan migrate:status | tail -5` and `php artisan test --compact | tail -5`.
7. Write result to HANDOFF.md under "Install check". End with the exact next command: `/phase 1`.
