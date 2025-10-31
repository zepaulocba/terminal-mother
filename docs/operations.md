# Operações

## Usuários
- Cadastro: `/register`
- Edição: `/profile`
- Admin: `/admin/users` (ativar/desativar em massa, export TXT/CSV)

## Backups
- DB: `mysqldump orion_missao > backup.sql`
- Web: `tar -czf web.tgz /var/www/html/terminal-mother`

## Observabilidade (próximo)
- Logs de acesso/admin em arquivo + DB
- Healthcheck simples do Apache/PHP
