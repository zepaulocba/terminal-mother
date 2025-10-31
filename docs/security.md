# Segurança

- Usuário DB `orion` com privilégios apenas em `orion_missao` e host `127.0.0.1`.
- Sessões: regeneração de ID no login.
- Admin: CSRF token nos POSTs, logs de ações (próximo).
- Roadmap: hash forte (argon2/bcrypt), política de senhas, rate-limit em login, cabeçalhos de segurança no Apache.
