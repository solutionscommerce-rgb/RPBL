# Quick Collaborator Guide — RP Beyond Limits

Welcome! Use this short checklist to edit the codebase safely with Antigravity, Codex, or any editor while keeping production stable.

## Links
- **GitHub Repository:** https://github.com/solutionscommerce-rgb/RPBL
- **Live Website:** https://www.rpbeyondlimits.com
- **Easy Git App (optional, no terminal needed):** https://desktop.github.com

## Quick Start
1. Clone the repository and open the folder in Antigravity or Codex:
   ```bash
   git clone https://github.com/solutionscommerce-rgb/RPBL.git
   cd RPBL
   ```
2. Before making edits, always pull the latest changes:
   ```bash
   git checkout main
   git pull origin main
   git checkout -b feat/your-task-name
   ```
3. Run the automated verification checks after editing:
   ```bash
   npm test
   ```
4. Commit your changes and push your branch, then open a Pull Request to `main`:
   ```bash
   git add .
   git commit -m "Describe your change"
   git push -u origin feat/your-task-name
   ```

## Important Project Rules
- Do not commit `.env*`, `config/config.php`, or `.vercel` (already excluded in `.gitignore`).
- Follow medical & source-link rules in `docs/TODAY-EDITORIAL.md`.
- Keep all automated checks (`npm test`) passing before opening a Pull Request.
