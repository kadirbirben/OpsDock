# Security Policy

If you discover a security vulnerability in **OpsDock**, please do **not** open a public GitHub issue.
Instead, report it privately to the repository maintainers via GitHub Security Advisories with steps to reproduce.

## Deployment Security Checklist
- Set `APP_DEBUG=false` and `APP_ENV=production` in `.env`.
- Use HTTPS behind your reverse proxy (Nginx / IIS / Caddy).
- Never commit `.env`, database backups, or API tokens to version control.
