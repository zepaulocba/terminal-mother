# Segurança

- DB user `orion` restrito a 127.0.0.1.
- Regenerar ID de sessão no login; CSRF em POST admin.
- Próximos:
  - Hash forte (argon2/bcrypt) + política de senha.
  - Rate-limit em login.
  - Sanitização/validação de campos no servidor.
