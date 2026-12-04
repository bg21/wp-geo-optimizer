# GEO Optimizer 🚀

**GEO Optimizer** é um plugin para WordPress focado em **Generative Engine Optimization (GEO)**. Ele transforma seu site em fonte de alta autoridade para modelos de linguagem (LLMs) como ChatGPT, Gemini, Claude, Perplexity e o Search Generative Experience (SGE) do Google.

---

## 🌟 Funcionalidades

### Meta e sinalização para IAs
- **AI Fact-Sheet** — Fatos principais do post expostos em metadados (JSON-LD) para resumos precisos por IAs.
- **Advanced Schema** — JSON-LD estruturado em `@graph` (Organization, WebSite, WebPage/Article, Person, FAQPage, BreadcrumbList, citações) para máxima autoridade (E-E-A-T).

### Schema e conteúdo
- **FAQPage** — Geração automática de schema FAQPage a partir dos blocos/shortcodes de FAQ; primeira camada (até 150 caracteres) e links internos automáticos para serviços configurados.
- **Speakable** — SpeakableSpecification no JSON-LD com seletores CSS configuráveis para assistentes de voz (Google Assistant, Alexa).
- **Person (E-E-A-T)** — Schema Person do autor com `jobTitle`, `sameAs` (LinkedIn, redes e outros links) e `knowsAbout` (especialidades), além de integração com perfis de usuário.
- **Citações** — Campo “Fontes e Citações” e shortcodes `[geo_source]` / blocos de fontes; expostos como `citation` no Article.
- **BreadcrumbList** — Schema BreadcrumbList (Home + página atual) no JSON-LD.

### Blocos e shortcodes
- **Blocos Gutenberg:** Resumo (TL;DR), AI-Driven FAQ, Citação, Fontes, Tabela de comparação.
- **Shortcodes (Classic Editor):** `[geo_summary]`, `[geo_ai_faq]`, `[geo_citation]`, `[geo_sources]`, `[geo_source]`, `[geo_comparison]`.
- **Links internos em FAQ** — Substituição automática de termos (ex.: Branding, Social Media) por links nas respostas de FAQ, via configuração em GEO Optimizer > Site & Schema.

### Controle e integração
- **Controle de robôs de IA** — Configuração de `robots.txt` para GPTBot, PerplexityBot, Google-Extended, CCBot (GEO Optimizer > Robôs de IA).
- **Integração Yoast SEO** — Enriquecimento do gráfico de schema do Yoast com dados GEO quando o plugin está ativo.

### Outros
- **AI Bot Analytics** (opcional) — Monitoramento de acessos de modelos de IA ao site.
- **llms.txt** — Endpoints `/llms.txt` e `/llms-full.txt` para crawlers de IA (geração dinâmica; pode ser desativado na interface).

---

## 🚀 Como usar

1. **Configuração geral** — Em **GEO Optimizer** no menu do WordPress, configure componentes de schema, Speakable, links internos (FAQ) e robôs de IA.
2. **Perfil do autor** — Em **Usuários > Perfil**, preencha SameAs (URLs), Título profissional, LinkedIn, Especialidades e outros links de autoridade para fortalecer o E-E-A-T no schema Person.
3. **No post/página** — Use a meta box **GEO Optimizer - Dados para IA** (tipo de conteúdo, entidade principal, fact-sheet, citações, Speakable, etc.) e os blocos/shortcodes GEO para resumo, FAQ e fontes. Acompanhe o **GEO Score** e as prévias de snippet e JSON-LD.

---

## 🛠️ Detalhes técnicos

- **Compatibilidade:** Compatível com Polylang para sites multilíngues; integração opcional com Yoast SEO.
- **Performance:** Carregamento seletivo de assets; JSON-LD em `@graph` único.
- **Versão:** 2.0.0  
- **Licença:** GPLv2 ou posterior

---

## 👩‍💻 Autoria

Desenvolvido por **[github.com/bg21](https://github.com/bg21)**.
