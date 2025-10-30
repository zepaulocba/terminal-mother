# Arquitetura

## Stack
- Front: PHP + HTML/CSS (tema escuro “Matrix”).
- DB: MySQL 8 (tabela `users`).
- Admin: PHP + PDO (lista/filtro/ações em massa).
- Infra: Apache 2.4 (Ubuntu).

## Rotas
- `/terminal-mother/` → index
- `/login/`, `/register/`, `/dashboard/`, `/profile/`
- `/admin/users/` (somente admin)

## Segurança (baseline)
- Sessões PHP; restringir user DB a 127.0.0.1.
- CSRF em POSTs de admin.
- Próximos: hash argon2/bcrypt, rate-limit, validação servidor.
