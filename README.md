# Portal MEP em WordPress

Nova versão do portal do **Movimento Espírita Progressista** (mep.org.br), feita em WordPress para rodar em hospedagem compartilhada comum (PHP + MySQL), como a da Mindnet. Mantém o mesmo visual, as mesmas páginas e os mesmos endereços do site antigo em Node.js/React.

O projeto tem duas partes, que são instaladas juntas:

| Pasta | O que é |
|---|---|
| `mep-core/` | **Plugin**: tipos de conteúdo (Eventos, Instituições, Artigos, Downloads, Slides, Módulos da Home), campos, Painel MEP, papéis de usuário, botão "Configurar o site", importação do site antigo, YouTube/Instagram e formulário de contato. |
| `mep-tema/` | **Tema**: o visual do site (cabeçalho, slider, páginas, rodapé). |

O conteúdo fica no plugin. Assim, se um dia o tema for trocado, nada se perde.

## O painel (equivalente ao gerenciador antigo)

| Painel antigo | No WordPress |
|---|---|
| Dashboard | **Painel MEP** (totais, atalhos, últimas publicações) |
| Notícias | **Notícias** (posts do WordPress) |
| Eventos | **Eventos** (data, horário, local, organização) |
| Instituições | **Instituições** (e-mail, site, Instagram, Facebook, X, YouTube) |
| Artigos | **Artigos** (subtítulo, autor) |
| Downloads | **Downloads** (arquivo enviado pela Biblioteca de Mídia) |
| Slides | **Slides** (imagem, título, subtítulo, link, ordem) |
| Módulos da Home | **Módulos da Home** (imagem, descrição, cor, link, ordem) |
| Usuários | **Usuários** (Administrador, Editor, Colaborador) |

Configurações gerais (e-mail do contato, canal do YouTube, Instagram, Facebook, texto do rodapé) ficam em **Painel MEP › Configurações**.

## Instalação na Mindnet

1. **Hospedagem**: use um plano com PHP 8.1 ou mais novo e banco MySQL/MariaDB. Pelo painel da Mindnet (cPanel), instale o WordPress (Softaculous ou instalação manual) em português do Brasil. Se o domínio ainda aponta para o site antigo, instale primeiro num subdomínio temporário (ex.: `novo.mep.org.br`).
2. **Gerar os arquivos .zip** (ou use os zips que acompanham a entrega):
   ```bash
   ./build.sh   # cria dist/mep-core.zip e dist/mep-tema.zip
   ```
3. No WordPress: **Plugins › Adicionar novo › Enviar plugin** e envie `mep-core.zip`. Ative.
4. **Aparência › Temas › Adicionar novo › Enviar tema** e envie `mep-tema.zip`. Ative.
5. Abra **Painel MEP** e clique em **Configurar o site**. Isso cria as páginas (Sobre, Como Surgiu, Ato de Fundação, Contato, Notícias), os menus, a página inicial e os endereços (/noticias, /artigos, /eventos...).
6. **Importar o conteúdo antigo**: **Painel MEP › Importar do site antigo**. Entre com o e-mail e a senha de administrador do painel antigo (ou envie um JSON exportado do Firebase). A página trabalha em lotes e continua sozinha até terminar. Pode ser repetida sem duplicar nada. O site antigo precisa estar no ar durante a importação, porque as imagens e os arquivos são baixados dele.
7. Confira o site. Depois, aponte o domínio `mep.org.br` para a hospedagem da Mindnet e ajuste o endereço em **Configurações › Geral** (ou peça ao suporte da Mindnet para migrar do subdomínio para o domínio principal).
8. **E-mail do formulário de contato**: hospedagens compartilhadas às vezes mandam e-mails para o spam. Se as mensagens não chegarem em mepbrasilnet@gmail.com, instale o plugin gratuito **WP Mail SMTP** e configure com uma conta de e-mail do domínio.

### Recomendações

- Instale um plugin de backup (ex.: UpdraftPlus) e um de segurança/cache, se a Mindnet não oferecer.
- Usuários importados recebem uma senha nova aleatória: cada um entra pelo link "Esqueceu sua senha?" na tela de login.
- O logo vem do endereço do site antigo; para trocar, use **Aparência › Personalizar › Identidade do site**.

## Diferenças em relação ao site antigo

- **Eventos** passaram a ter uma data de verdade (o site antigo guardava só "20 MAI"). A agenda mostra primeiro os próximos eventos e, abaixo, os anteriores. Na importação, o ano é deduzido pela data de cadastro; confira os eventos antigos depois.
- **Notícias** abrem na mesma janela sobre a página, como antes, e agora também têm página própria (`/noticias/titulo/`), boa para compartilhar e para o Google.
- **Parceiros** no rodapé mostram logos de instituições cadastradas (no site antigo eram quadros "LOGO 1..6").
- Links antigos como `/artigos/{id}` redirecionam para o endereço novo; `/login` e `/admin` levam ao painel do WordPress.

## Desenvolvimento

Não há etapa de compilação: é PHP, CSS e JavaScript puros. O texto do site antigo era em Markdown; o plugin converte para HTML com o [Parsedown](https://parsedown.org) (licença MIT, em `mep-core/lib/`). Os ícones são do [Lucide](https://lucide.dev) (licença ISC).
