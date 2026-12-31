# SysMec Painel

Painel web (Laravel 13 e Filament 5) para administrar as **oficinas** que usam o SysMec.
Endereço: <https://sysmec.wsys-app.com.br>

- **Oficinas:** cadastro, uso do sistema, bloqueio e desbloqueio.
- **Assinaturas:** situação de cada oficina, registro dos pagamentos recebidos, troca de plano e ajustes.
- **Usuários do app:** busca em todas as oficinas, ativar, desativar e trocar a senha.
- **Histórico:** quem fez o quê nas oficinas e nos usuários. O painel não consegue alterar nem apagar.
- **Administradores:** quem entra no painel. Não são os usuários das oficinas.

Oficinas novas continuam nascendo no app, no primeiro acesso do cliente.

## Como o acesso ao banco funciona

O painel usa o papel `painel_app`, criado na migração 030 do projeto `sysmec_app` (`supabase/migrations`). As
assinaturas vêm da **031** e as cobranças do Asaas, da **036**: sem elas, o painel dá erro.
Ele só enxerga o esquema `painel`: visões com contagens e funções que gravam e registram. **Não lê** as
tabelas das oficinas (clientes, valores, OS). A chave `service_role` não é usada.

Bloquear uma oficina vale no servidor: o app mostra "Seu acesso foi desativado". O que faltava enviar
fica no aparelho e sincroniza depois do desbloqueio.

## Assinaturas

O que é pago pelo Asaas entra sozinho. O registro manual é para o que você recebeu por fora.

- **Cobranças:** situação, vencimento e link da fatura de cada cobrança do Asaas, com os totais do mês. O painel só mostra.
- **Falhas na comunicação com o Asaas:** o quadro só aparece quando há alguma. O sistema tenta de novo a cada 5 minutos.
- **Pagamento manual com cobrança aberta:** a cobrança é cancelada no Asaas em até 5 minutos. Se o plano ou o período for
  outro, a renovação automática para, e a oficina contrata de novo quando quiser.
- **Estorno:** aparece na cobrança e no histórico. A assinatura não muda sozinha.

- **Registrar pagamento:** escolha plano e período. O valor vem preenchido com o preço do plano e pode ser mudado.
  O período novo começa quando o atual termina, mesmo na tolerância ou no teste. Se a oficina estava suspensa,
  começa no dia do registro.
- **Ajustar assinatura:** muda o plano ou a validade sem pagamento. Pede o motivo, que fica no histórico.
- **Plano menor:** se a oficina tem mais usuários ativos do que o plano permite, desative antes quem vai sair.
- **Suspensa não é bloqueada:** a suspensa ainda consulta tudo no app. A bloqueada perde o acesso.

Os preços ficam na tabela `planos` do banco.

## Publicar no Plesk

No Windows, os comandos abaixo precisam do PHP 8.3 (o do XAMPP é 8.1). Na mesma janela do PowerShell, dentro de
`painel`, rode antes:

```powershell
$env:Path = "$env:USERPROFILE\.config\herd\bin\php83;$env:Path"
```

Requisitos do servidor: **PHP 8.3 ou mais novo** com `pdo_pgsql`, `intl`, `mbstring`, `zip` e `openssl`, e
**saída liberada para a porta 5432**. Se `pdo_pgsql` não aparecer nas configurações de PHP do Plesk, ou a
conexão der tempo esgotado, peça as duas coisas ao suporte da ValueHost.

1. **Banco.** Aplique as migrações 030, 031 e 036 no Supabase. Depois, no SQL Editor, com uma senha gerada só para isso:

   ```sql
   alter role painel_app login password 'UMA-SENHA-FORTE';
   ```

2. **`.env`.** Copie `.env.example` para `.env.producao` (o Git ignora) e preencha:
   - `APP_KEY`: resultado de `php artisan key:generate --show`. Guarde: sem ela, os autenticadores param.
   - `DB_HOST`: em Supabase, Connect, Session pooler. Não use o endereço `db.…supabase.co`, que só atende IPv6.
   - `DB_PASSWORD`: a senha do passo 1.
3. **Primeiro administrador**, no seu computador, ligado ao banco de produção:

   ```powershell
   php artisan painel:administrador --env=producao
   ```

4. **Pacote.** Rode `.\publicar.ps1`. Ele cria `publicar\painel.zip`, já com as dependências.
5. **Plesk.** No subdomínio `sysmec.wsys-app.com.br`:
   - Envie e extraia o zip na pasta do subdomínio, **fora** de qualquer pasta pública.
   - Envie o `.env.producao` com o nome `.env`, ao lado do arquivo `artisan`.
   - Em *Configurações de hospedagem*, aponte a **raiz do documento** para a pasta `public` do painel.
     Sem isso o `.env` fica exposto.
   - Em *Configurações de PHP*, escolha 8.3 ou mais novo.
   - Em *SSL/TLS*, emita o Let's Encrypt e ligue o redirecionamento para HTTPS.
6. **Confira.** `https://sysmec.wsys-app.com.br/.env` tem que dar erro 403 ou 404. Entre no painel e
   configure o aplicativo autenticador, que é pedido no primeiro acesso.

Para atualizar: aplique antes as migrações novas, gere outro zip e extraia por cima, sem mexer no `.env`. Erros ficam em `storage/logs`.

**Perdeu a senha ou o autenticador?** `php artisan painel:administrador --env=producao --redefinir`

## Site do SysMec

O site de divulgação fica em `public/site`: páginas estáticas, sem login, que não passam pelo Laravel.

- Site: <https://sysmec.wsys-app.com.br/site/>
- Política de privacidade, pedida pelas lojas: <https://sysmec.wsys-app.com.br/site/privacidade.html>

Ele sobe para o Plesk pelo Git. O APK e o instalador do Windows ficam em `public/site/baixar` e **vão no Git**, que recusa
arquivos acima de 100 MB no GitHub. O `public/confirmado.html` é a página que abre quando o cliente confirma o e-mail.
A cada versão do app, troque os dois e atualize nome, tamanho, versão e SHA-256 em `index.html`.
O manual (`manual/Manual-do-SysMec.pdf`) é o PDF do "Tutorial do SysMec", **sem o nome do autor** na primeira página.
**Acessos:** `acessos.js` conta visitantes, aberturas e cliques em baixar pela rota `/acesso`, em totais por dia
(migração **038**, aplicada antes de publicar). O quadro fica no início do painel. "Visitante" é por navegador e por dia:
quem volta amanhã, ou usa outro aparelho, conta de novo. Não entra quem baixa por um link direto do arquivo.
Ao mudar `privacidade.html`, atualize a data no começo da página. O `robots.txt` libera só o site para os buscadores.

## Desenvolver e testar

```bash
composer install
bash tests/banco/preparar.sh   # no WSL: Postgres 17 descartável na porta 55432
php artisan test
```

O script espera as migrações em `C:\projetos_flutter\sysmec_app\supabase\migrations`. Se estiverem em outro lugar,
passe a pasta: `bash tests/banco/preparar.sh /caminho/das/migrations`.

Os testes nunca usam o Supabase: o endereço do banco descartável está fixo no `phpunit.xml`.
