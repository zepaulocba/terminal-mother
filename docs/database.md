# Banco de Dados

Banco: `orion_missao`  
Tabela principal: `users`

Campos chave:
- `matricula CHAR(4) UNIQUE`
- `name, email(UNIQUE), phone, cpf(UNIQUE), cep, address, city, state`
- `avatar_path`, `password_hash`, `is_active`
- `created_at, updated_at, last_login_at`

Índices: únicos em `matricula`, `email`, `cpf`.
