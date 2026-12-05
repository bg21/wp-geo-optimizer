# GEO Optimizer

Plugin para WordPress focado em **Generative Engine Optimization (GEO)**: deixa o conteúdo do site legível e confiável para modelos de linguagem (ChatGPT, Gemini, Claude, Perplexity) e para o Search Generative Experience do Google.

Gera dados estruturados (Schema.org), FAQPage, Speakable, perfil de autor (E-E-A-T), citações, `llms.txt`, controle de robôs de IA e IndexNow, e traz blocos e shortcodes prontos para resumo, FAQ, citação, fontes e tabela comparativa.

**Sumário**

- [Instalação](#instalação)
- [Primeiros passos](#primeiros-passos)
- [Blocos e shortcodes](#blocos-e-shortcodes)
- [Funcionalidades](#funcionalidades)
- [Configurações do plugin](#configurações-do-plugin)
- [Personalizar o visual](#personalizar-o-visual)
- [Detalhes técnicos](#detalhes-técnicos)
- [Autoria](#autoria)

---

## Instalação

1. Copie a pasta `geo-optimizer` para `wp-content/plugins/`.
2. Ative o plugin em **Plugins** no painel do WordPress.
3. Abra **GEO Optimizer** no menu lateral para configurar.

---

## Primeiros passos

1. **Configuração geral:** em **GEO Optimizer**, escolha os componentes de schema (aba *Site & Schema*), preencha os dados da organização e defina os robôs de IA permitidos.
2. **Perfil do autor:** em **Usuários > Perfil**, preencha SameAs (URLs), título profissional, LinkedIn e especialidades para fortalecer o E-E-A-T no schema Person.
3. **No post ou página:** use a caixa **GEO Optimizer - Dados para IA** (tipo de conteúdo, entidade principal, fact-sheet, citações, Speakable) e acompanhe o **GEO Score** e as prévias de snippet e JSON-LD.
4. **Inserir blocos:** clique no ícone do GEO Optimizer na barra do editor para abrir o painel de atalhos (veja abaixo).

---

## Blocos e shortcodes

### Atalhos no editor

No editor de blocos, o ícone do **GEO Optimizer** (barra superior, também no menu de três pontinhos) abre um painel com botões para inserir cada bloco ou shortcode. O item entra logo abaixo do bloco selecionado. Os blocos também aparecem juntos na categoria **GEO Optimizer** do inseridor (botão "+").

### Blocos Gutenberg

| Bloco | Para que serve |
|---|---|
| **Resumo (TL;DR)** | Caixa de resumo curto. O ideal é até 160 caracteres. |
| **AI-Driven FAQ** | Pergunta e resposta, com a primeira camada de até 150 caracteres. |
| **Citação (como citar)** | Texto que as IAs devem usar ao citar o conteúdo. |
| **Fontes de autoridade** | Lista de referências com nome e URL. |
| **Tabela comparativa** | Tabela com cabeçalhos e linhas editáveis. |

Resumo, Citação e Fontes têm um campo **Título** opcional. Vazio, o título não aparece no site.

### Shortcodes

Para o editor clássico ou para quem prefere escrever em código. No editor de blocos, insira-os num bloco **Shortcode** (e não num parágrafo).

| Shortcode | Exemplo |
|---|---|
| `[geo_summary]` | `[geo_summary title="Resumo"]Texto do resumo[/geo_summary]` |
| `[geo_ai_faq]` | `[geo_ai_faq question="Pergunta?"]Resposta curta.[/geo_ai_faq]` |
| `[geo_citation]` | `[geo_citation title="Como citar"]Autor (ano). Título. URL[/geo_citation]` |
| `[geo_sources]` | `[geo_sources title="Fontes" sources="Wikipedia\|https://wikipedia.org"]` |
| `[geo_source]` | Item de fonte dentro de `[geo_sources]...[/geo_sources]`: `[geo_source name="Nome" url="https://..."]` |
| `[geo_comparison]` | `[geo_comparison head1="Recurso" head2="A" head3="B" rows="Preço:$$:$$$;Prazo:5 dias:10 dias"]` |

Em `[geo_summary]`, `[geo_citation]` e `[geo_sources]`, `title="..."` define o título e `title=""` o esconde. Sem o atributo, vale o texto padrão.

---

## Funcionalidades

### Schema e dados estruturados
- **Advanced Schema:** JSON-LD em `@graph` (Organization, WebSite, WebPage/Article, Person, FAQPage, BreadcrumbList, citações).
- **AI Fact-Sheet:** fatos principais do post nos metadados, para resumos precisos.
- **FAQPage:** gerado a partir dos blocos e shortcodes de FAQ, com links internos automáticos para os serviços configurados.
- **Speakable:** `SpeakableSpecification` com seletores CSS configuráveis para assistentes de voz.
- **Person (E-E-A-T):** autor com `jobTitle`, `sameAs` e `knowsAbout`.
- **Citações e BreadcrumbList:** fontes expostas como `citation` no Article; breadcrumb em cada página.
- **Integração Yoast SEO:** com o Yoast ativo, o plugin enriquece o grafo do Yoast em vez de imprimir JSON-LD próprio. Mantenha o `llms.txt` do Yoast desligado: ele grava um arquivo físico que substitui o do GEO.

### Controle e monitoramento
- **Controle de robôs de IA:** Allow/Disallow no `robots.txt` para GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, PerplexityBot, Google-Extended, Applebot-Extended e CCBot. Só age com o site público e sem `robots.txt` físico.
- **IndexNow:** avisa Bing, Yandex e parceiros ao publicar, atualizar ou despublicar. Chave gerada automaticamente, registro de envios e novas tentativas em caso de falha. Ignora sites locais.
- **AI Bot Analytics (opcional):** registra as 100 visitas mais recentes de robôs de IA (robô, página, data e IP anonimizado). Ative em *Controle de Robôs*. Só detecta robôs que se identificam pelo nome.
- **llms.txt:** `/llms.txt` e `/llms-full.txt` dinâmicos, com os tipos de conteúdo públicos, cache de 1 hora e um arquivo por idioma (`/en/llms.txt`) em sites multilíngues.

### Editor
- **Checklist "pronto para IA":** cinco verificações de estrutura em tempo real (resposta direta no início, títulos em pergunta, listas ou tabelas, profundidade, atualização). São heurísticas, não garantia de citação.
- **Links internos em FAQ:** termos como "Branding" viram links nas respostas de FAQ. Cadastre cada serviço **com URL** em *Site & Schema > Links Internos Automáticos*; sem URL, nenhum link é criado.

---

## Configurações do plugin

A página **GEO Optimizer** tem estas abas:

| Aba | O que tem |
|---|---|
| **Status** | Lista das funcionalidades ativas. O cabeçalho mostra schemas ativos, robôs bloqueados e o estado do IndexNow e do IA Analytics. |
| **Pontuações GEO** | Quantos conteúdos estão em cada faixa do GEO Score (veja abaixo). |
| **IA Analytics** | Acessos recentes de robôs de IA. Aparece depois de ativar o AI Bot Analytics. |
| **Controle de Robôs** | Ativar o AI Bot Analytics e permitir ou bloquear cada robô de IA. |
| **IndexNow** | Ativar o envio, ver o arquivo da chave, gerar nova chave, teste e registro de envios. |
| **Site & Schema** | Componentes JSON-LD, dados da organização, negócio local, serviços, área atendida, Speakable e links internos do FAQ. |
| **Documentação** | Descrição do plugin e botão para baixar a documentação. |

### Pontuações GEO

Na aba **Status**, o painel mostra quantos conteúdos estão em cada faixa do GEO Score, com gráfico em anel. Filtre por tipo de conteúdo e categoria.

| Faixa | Nota |
|---|---|
| Bom | 70 a 100 |
| OK | 40 a 69 |
| Precisa melhorar | abaixo de 40 |
| Não analisado | ainda sem nota |

O botão **Ver** abre a lista de conteúdos daquela faixa. A nota é gravada quando o conteúdo é salvo. Para conteúdos antigos, **Analisar agora** calcula a nota dos que ainda não têm (valor aproximado, pois o analisador do editor considera também a leitura do texto).

---

## Personalizar o visual

Os blocos e shortcodes usam classes de CSS (`assets/css/geo-frontend.css`), sem cores fixas no HTML. Eles seguem o tema. Para ajustar, defina estas variáveis no CSS do tema:

| Variável | Efeito |
|---|---|
| `--geo-accent` | Cor do destaque (faixa lateral de Resumo e Citação). |
| `--geo-border` | Cor das bordas. |
| `--geo-bg` | Fundo das caixas. |
| `--geo-muted` | Cor dos títulos pequenos. |

Exemplo: `:root { --geo-accent: #131a26; --geo-bg: #f6f7f7; }`

---

## Detalhes técnicos

- **Compatibilidade:** WordPress 5.8+ (testado em WP 7.1 / PHP 8.2) e Yoast SEO 29. Suporte a Polylang e WPML (`inLanguage` no schema e `llms.txt` por idioma), ainda sem teste em instalação real do WPML.
- **Privacidade:** os IPs do IA Analytics são anonimizados antes de gravar.
- **Filtros:** `geo_optimizer_llms_post_types`, `geo_optimizer_llms_index_limit`, `geo_optimizer_llms_full_limit`, `geo_optimizer_checklist_min_words`, `geo_optimizer_checklist_max_age_days`, `geo_optimizer_metabox_post_types`.
- **Performance:** carregamento seletivo de assets; JSON-LD em um único `@graph`.
- **Versão:** 2.2.0
- **Licença:** GPLv2 ou posterior

---

## Autoria

Desenvolvido por [Juliana Costa](https://github.com/bg21). Feito para a [Agência FOME](https://agenciafome.com/).
