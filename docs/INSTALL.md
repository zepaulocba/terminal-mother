# Instalação & Deploy

1. Apache + PHP + MySQL + phpMyAdmin.
2. DB:
   - `CREATE DATABASE orion_missao ...;`
   - user `orion`@`127.0.0.1` com privilégios em `orion_missao`.
3. Deploy web: copiar `frontend/` para `/var/www/html/terminal-mother/`.
4. Permissões: `www-data` nos arquivos do webroot.
5. Testes:
   - `http://<IP>/terminal-mother/login/`
   - Admin: `http://<IP>/terminal-mother/admin/users/` (0101).
