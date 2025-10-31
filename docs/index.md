# Terminal-Orion — v1.0.1

Sistema web com Login/Cadastro, Dashboard em cards (multi-monitor) e Painel Admin de Usuários.

!!! info "Status"
    Versão atual: **v1.0.1** — base funcional + Admin Users + documentação.

## O que já temos
- Apache vhost com DOCROOT `/var/www/html/terminal-mother`
- Banco `orion_missao` (tabela `users` com matrícula, nome, email, telefone, cpf, cep, endereço, cidade, estado, avatar, hash de senha, ativo, timestamps)
- Telas: **login**, **register**, **profile**, **dashboard** (cards)
- Admin: **/admin/users** (listar/filtrar, ativar/desativar em massa, export TXT/CSV)

## Próximos
- `is_admin` no `users` (substituir regra 0101)
- Reset de senha por email
- Logs de acesso/admin
- Missões, telemetria mock e relatórios
