# Arquitetura

**Stack**: PHP + HTML/CSS (tema Matrix), MySQL 8, Apache 2.4.  
**Rotas**:
- `/terminal-mother/` (index)
- `/login/`, `/register/`, `/dashboard/`, `/profile/`
- `/admin/users/` (somente admin)

**Segurança (baseline)**:
- Sessões PHP; regenerar ID no login.
- Usuário DB restrito a `127.0.0.1`.
- CSRF em POST do admin.
- Próximos: argon2/bcrypt, rate-limit, validações servidor.
