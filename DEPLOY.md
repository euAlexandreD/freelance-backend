# Deploy para testes (plano gratuito)

Guia para colocar o Freelance no ar só para testes, sem custo. Cada peça fica num serviço com plano gratuito:

| Peça | Serviço | Limite do plano grátis que importa |
|---|---|---|
| API (este repositório) | [Render](https://render.com) | Dorme depois de 15 min sem acesso; a primeira requisição depois disso leva cerca de 1 min |
| Banco Postgres e fotos | [Supabase](https://supabase.com) | 500 MB de banco e 1 GB de arquivos; o projeto pausa depois de 7 dias sem uso |
| Frontend | [Vercel](https://vercel.com) | Sem limite que atrapalhe nos testes |
| E-mails | [Brevo](https://www.brevo.com) | 300 e-mails por dia |

Nenhum deles pede cartão de crédito no plano gratuito. Os limites podem mudar: confira na página de preços de cada um.

> **Antes de começar:** o Render e a Vercel publicam a branch `main` do GitHub. Faça o merge das mudanças na `main` e o push dos dois repositórios.

## Como a API roda no Render

O `Dockerfile` monta a imagem com PHP 8.4 e [FrankenPHP](https://frankenphp.dev). Ao subir, o `docker/start.sh`:

1. faz o cache de configuração, rotas e views;
2. roda as migrations (`migrate --force`);
3. cria as categorias de serviço (só elas: os usuários de demonstração, com senha `password`, **não** vão para produção);
4. inicia a fila de e-mails (`queue:work`) e o agendador (`schedule:work`) em segundo plano, porque o plano grátis não tem worker separado;
5. sobe o servidor web na porta que o Render indicar.

Enquanto a API dorme, a fila também para. Os e-mails pendentes saem quando alguém acessa o site de novo.

## 1. Supabase: banco e fotos

1. Crie uma conta e um projeto novo. Na região, escolha **East US (North Virginia)**, a mesma do Render. Guarde a senha do banco.
2. **Banco:** clique em **Connect**, escolha **Direct > Session pooler** e anote o host e o usuário da URI. Ela tem este formato:
   ```
   postgresql://postgres.SEU_REF:[YOUR-DATABASE-PASSWORD]@aws-1-us-east-1.pooler.supabase.com:5432/postgres
   ```
   Daí saem `DB_HOST` (`aws-1-us-east-1.pooler.supabase.com`; confira o número depois de `aws-`), `DB_USERNAME` (`postgres.SEU_REF`) e `DB_PASSWORD` (a senha do banco).
   Use o *Session pooler*, não a conexão direta: a direta é só IPv6, e o Render não acessa.
   Os dados vão em campos separados, e não numa `DB_URL`, porque uma senha com `@`, `/` ou `#` quebra a URL ("The database configuration URL is malformed").
3. **Fotos:** em **Storage**, crie um bucket chamado `fotos` e marque como **Public**.
4. Em **Storage > Settings > S3 Connection**, copie o **Endpoint** e a **Region**. Depois crie um par de chaves em **S3 Access Keys**.

Valores para o Render:

| Variável | Valor |
|---|---|
| `AWS_ENDPOINT` | o Endpoint, no formato `https://SEU_REF.storage.supabase.co/storage/v1/s3` |
| `AWS_DEFAULT_REGION` | a Region (por exemplo `us-east-1`) |
| `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY` | as chaves criadas |
| `AWS_URL` | `https://SEU_REF.supabase.co/storage/v1/object/public/fotos` |

## 2. Brevo: e-mails

1. Crie uma conta.
2. Em **Senders, Domains & Dedicated IPs > Senders**, adicione e confirme o e-mail que vai aparecer como remetente. Esse é o `MAIL_FROM_ADDRESS`.
3. Em **SMTP & API > API Keys**, gere uma chave. Esse é o `BREVO_API_KEY`.

A API usa a **API HTTP** do Brevo (`MAIL_MAILER=brevo`), não SMTP: o plano grátis do Render bloqueia as portas de SMTP.

Com um remetente de e-mail gratuito (Gmail, Outlook), as mensagens podem cair no spam. Para os testes isso basta. Para o lançamento, use um domínio próprio verificado no Brevo.

## 3. Render: a API

1. Gere a chave da aplicação na sua máquina:
   ```bash
   php artisan key:generate --show
   ```
2. No Render, vá em **New > Blueprint** e escolha o repositório `freelance-backend`. Ele lê o `render.yaml` e pede os valores marcados como `sync: false`. Preencha **só no formulário do Render**: nunca escreva os valores no `render.yaml`, porque ele vai para o GitHub.

| Variável | Valor |
|---|---|
| `APP_KEY` | a chave gerada no passo 1 (começa com `base64:`) |
| `APP_URL` | `https://freelance-api.onrender.com`. Se o nome estiver ocupado, o Render acrescenta um sufixo (como `freelance-api-tmtm`); confira depois do primeiro deploy |
| `FRONTEND_URL` | por enquanto `https://exemplo.vercel.app`; troque no passo 4 |
| `DB_HOST` / `DB_USERNAME` / `DB_PASSWORD` | do Supabase (`DB_PORT`, `DB_DATABASE` e `DB_SSLMODE` já vêm no `render.yaml`) |
| `BREVO_API_KEY` / `MAIL_FROM_ADDRESS` | do Brevo |
| `AWS_*` | do Supabase |

3. Espere o deploy terminar e abra `https://SUA-API.onrender.com/up`. Se aparecer a página verde "Application up", a API está no ar.

## 4. Vercel: o frontend

1. Na Vercel, vá em **Add New > Project** e importe o repositório `freelance-frontend`. Ela detecta o Vite sozinha.
2. Em **Environment Variables**, crie `VITE_API_URL` com o endereço da API mais `/api`, por exemplo `https://freelance-api.onrender.com/api`.
3. Clique em Deploy e copie o endereço do site (por exemplo `https://freelance-xyz.vercel.app`).
4. Volte ao Render e troque `FRONTEND_URL` pelo endereço da Vercel, sem barra no fim. O Render faz o deploy de novo sozinho.

`FRONTEND_URL` define quem pode chamar a API (CORS) e para onde apontam os links dos e-mails. Se o site mostrar "Não foi possível conectar ao servidor", confira esse valor primeiro.

## 5. Conferir

- [ ] Criar uma conta como cliente e outra como prestador
- [ ] O prestador cadastra um serviço com foto, e a foto aparece no catálogo
- [ ] O cliente pede o serviço, e o prestador recebe o e-mail
- [ ] Conversa, aceitar, concluir e avaliar
- [ ] "Esqueci minha senha": o e-mail chega e o link abre a tela de nova senha
- [ ] Abrir uma URL inexistente mostra a página "Página não encontrada"

Se algo falhar, veja os logs em **Render > freelance-api > Logs**. A API escreve os erros ali (`LOG_CHANNEL=stderr`).

## Testar a imagem na sua máquina

```bash
docker build -t freelance-api .
docker run --rm -p 8080:8080 --env-file .env.docker freelance-api
```

O `.env.docker` precisa das mesmas variáveis do Render. Ele está no `.gitignore` porque guarda senhas: não faça commit dele.
