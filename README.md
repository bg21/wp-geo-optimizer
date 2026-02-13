# GEO Optimizer 🚀

**GEO Optimizer** é um plugin WordPress focado em Generative Engine Optimization (GEO): preparar seu site para ser fonte confiável para LLMs (ChatGPT, Gemini, Claude, Perplexity, Google SGE).

Desenvolvido por **Juliana Costa** — https://github.com/bg21

---

## 🌟 Funcionalidades Principais (Resumo)

- Advanced JSON‑LD (@graph) com Organization, WebSite, WebPage, BreadcrumbList, FAQPage e citações.
- Blocos Gutenberg otimizados para extração (Resumo TL;DR, AI‑FAQ, Comparison, Citation, Sources).
- Shortcodes para Classic Editor (compatibilidade).
- Meta box com Fact‑Sheet, Entidade Principal, Revisores, Key Claims, Speakable, e citações.
- GEO Health Dashboard (GEO Score) no admin.
- LLM‑View: pré‑visualização de como uma IA enxerga o conteúdo + snippets de busca.
- SearchAction (potencialAction) configurável para assistentes entenderem como buscar no site.

---

## Compatibilidade Classic + Gutenberg

O plugin oferece duas formas de inserir os componentes GEO:
- Blocos Gutenberg (recomendado para edição rica).
- Shortcodes para Classic Editor:
  - `[geo_summary]...[/geo_summary]`
  - `[geo_ai_faq question="..." answer="..."]`
  - `[geo_citation]...[/geo_citation]`
  - `[geo_sources] [geo_source name="X" url="..."] [/geo_sources]`
  - `[geo_comparison head1="..." head2="..." head3="..." rows="Feat:val1:val2;..."]`

Também há um botão TinyMCE "GEO" no Classic Editor que insere templates prontos para shortcodes.

---

## Schema / JSON‑LD (foco IA)

O plugin gera JSON‑LD server‑side no head com:
- `Organization` (inclui `sameAs` configurável),
- `WebSite` (inclui `potentialAction` → SearchAction),
- `WebPage` (ou Article conforme tipo; na home o WebPage aponta para o WebSite),
- `FAQPage` (detecta blocos e shortcodes e deduplica perguntas),
- `citation` extraído de metabox, blocos ou shortcodes.

Boas práticas:
- Configure `Site Icon` no WP para preencher `logo`.
- Preencha `Organization sameAs` (Admin → GEO Optimizer) com URLs oficiais (LinkedIn, Wikipedia, Twitter).
- Ajuste `Search URL Template` (Admin → GEO Optimizer) se seu site usa rota de busca personalizada.

---

## LLM‑View & Search Snippets

O modal LLM‑View mostra:
- Metadados extraídos (Fact‑Sheet, Entidade, Revisores),
- Texto limpo extraído do conteúdo,
- Snippets de busca (preview) usando o REST API — mostra como a IA enxergaria resultados relevantes.

Isso ajuda a testar a extração e a qualidade do conteúdo para SGE/LLMs.

---

## Como usar (rápido)

1. Ative o plugin e abra GEO Optimizer no admin. Configure `Organization sameAs` e `Search URL Template` se necessário.  
2. No editor (Gutenberg ou Classic) use os blocos `/geo` ou os shortcodes.  
3. Preencha a Meta Box GEO (Entidade Principal, Revisores, Fact‑Sheet, Key Claims, Citações).  
4. Abra "Ver como LLM (IA)" para checar extração + snippets de busca.  
5. Verifique o JSON‑LD em View‑Source e teste no Google Rich Results / Structured Data Testing Tool.

---

## Notas técnicas

- Blocos têm `render_callback` PHP: saída do bloco e shortcodes geram HTML idêntico no front‑end.  
- FAQ e fontes são deduplicados no JSON‑LD.  
- SearchAction usa a opção `geo_search_url_template` (padrão `/?s={search_term_string}`).  
- Shortcodes são processados em conteúdo, excerpt e widgets (filtros aplicados).

---

## Histórico & Contribuições

Versão atual (local): 2.0.0 — várias melhorias em Schema, shortcodes, TinyMCE e LLM integrations.

Contribuições e issues: https://github.com/bg21

---

## Licença

GPLv2
