# Cyberly Finanças no servidor

Endereço: https://financas.cyberlysistema.duckdns.org
VM da Oracle `137.131.208.90` (a mesma do Cyberly Movies). A VM da Hostinger não faz parte deste sistema.

## Publicar uma atualização

No Git Bash, na pasta do projeto:

```bash
bash deploy/publicar.sh
```

O script compila o visual, roda os testes (se falharem, nada é enviado), envia o código e aplica as migrations novas.
Banco, comprovantes e `.env` do servidor não são tocados. A versão anterior do código fica em `anterior/`.

Se a troca falhar no meio, o site fica em manutenção. Corrija e publique de novo.

## Entrar na VM

```bash
ssh -i oracle/ssh-key-2026-11-16.key ubuntu@137.131.208.90
cd /var/www/cyberly-financas
sudo -u financas php artisan ...
```

## Como está montado

| Parte | Onde |
|---|---|
| Código, comprovantes e logs | `/var/www/cyberly-financas`, um disco próprio de 5 GB (`/var/lib/financas/disco.img`) |
| Banco | `cyberly_financas`, no MySQL da VM (fica fora dos 5 GB) |
| Usuário do Linux | `financas`, que só grava em `storage` e `bootstrap/cache` |
| PHP | `/etc/php/8.3/fpm/pool.d/cyberly-financas.conf`, até 3 processos |
| Nginx | `/etc/nginx/sites-available/cyberly-financas.conf` |
| Agendador (fechamento do mês) | `/etc/cron.d/cyberly-financas` |
| HTTPS | Certbot por webroot, renova sozinho |
| Erros | `storage/logs` e `/var/log/nginx/error.log` |

Ver o espaço usado: `df -h /var/www/cyberly-financas`
