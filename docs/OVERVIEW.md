# Terminal-Orion — Visão Geral (v1.0.1)

**Nome & Versão:** Terminal-Orion v1.0.1  
**Objetivo:** Sistema web de login/cadastro e cockpit (dashboard) em “card layout” para operação multi-monitor do Projeto Orion.

## O que foi feito (v1.0.1)
- Apache com vhost e DOCROOT `/var/www/html/terminal-mother`.
- MySQL (`orion_missao`) com `users`: matrícula(4), name, email, phone, cpf, cep, address, city, state, avatar_path, password_hash, is_active, created/updated/last_login.
- Telas: **login**, **register**, **dashboard** (cards), **profile** (editar).
- **Admin → Usuários** (matrícula 0101): listar/filtrar, ativar/desativar, export CSV/TXT.
- Badge “Terminal-Orion v1.0.1” no login e dashboard.
- Tema “Matrix”.

## Padrões & Pastas
- Webroot: `/var/www/html/terminal-mother`
- Telas: `/login`, `/register`, `/dashboard`, `/profile`, `/admin/users`
- Assets: `/terminal-mother/assets/`
- DB: `orion_missao` (user `orion`@127.0.0.1).

## Próximos passos
- Coluna `is_admin` (substituir regra fixa 0101).
- Reset de senha por e-mail.
- Logs (acesso/admin).
- Telas de missões, telemetria mock e relatórios.
