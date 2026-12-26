# Quick Collaborator Guide — RP Beyond Limits

Welcome! Use this short checklist to edit the codebase safely with Antigravity, Codex, or any editor while keeping production stable.

## Links
- **Live Website:** https://www.rpbeyondlimits.com
- **Easy Git App (optional, no terminal needed):** https://desktop.github.com

## Quick Start
1. Clone your shared repository and open the folder in Antigravity or Codex.
2. Before making edits, always pull the latest changes:
   ```bash
   git checkout main
   git pull origin main
   ```
3. Run the automated verification checks after editing:
   ```bash
   npm test
   node scripts/test-mobile-review.js
   ```
4. Commit and push to `main`:
   ```bash
   git add .
   git commit -m "Describe your change"
   git push origin main
   ```

## Important Project Rules
- Do not commit `.env*`, `config/config.php`, or `.vercel` (already excluded in `.gitignore`).
- Follow medical & source-link rules in `docs/TODAY-EDITORIAL.md`.
- Keep all automated checks (`npm test`) passing before pushing to `main`.
