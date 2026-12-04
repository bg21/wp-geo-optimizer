# GEO Optimizer — Situação e Pendências

**Atualizado para a versão 2.2.0.** A análise original (19/02/2026, versão 2.0.0) listava gaps que foram tratados nas versões 2.1.0 e 2.2.0.

---

## 1. Resolvido

| Item da análise original | Situação |
|---|---|
| FAQ de blocos Gutenberg fora do schema | Resolvido: `GEO_FAQ_Parser` lê blocos (inclusive aninhados) e shortcodes; alimenta o FAQPage |
| `[geo_faq_display]` ignorava blocos | Resolvido: usa o mesmo parser |
| Sanitização de `geo_local_business_data` | Já existia `sanitize_callback`; a afirmação original estava incorreta |
| Arquivos legado (`.bak`, `-v2`, `-new`, `test.php`) | Removidos |
| `load_plugin_textdomain` ausente | Adicionado |
| `Reflection` em `process_internal_links` | Método tornou-se público |
| Botão de documentação sem PDF | Serve `Doc.pdf` se existir, senão `doc.txt` |
| llms.txt sem Cases / sem idiomas | Dinâmico, todos os tipos públicos, um arquivo por idioma |
| Meta tags `ai-optimized` / `ai-content-language` | Removidas (sem efeito comprovado) |
| IPs do IA Analytics gravados inteiros | Anonimizados |

Novidades da 2.2.0: checklist “pronto para IA”, IndexNow, robôs adicionais (OAI-SearchBot, ChatGPT-User, ClaudeBot, Applebot-Extended), `inLanguage` no schema, mescla de FAQ com o Yoast e aviso de conflito com o llms.txt do Yoast.

---

## 2. Ainda pendente

| Prioridade | Item | Observação |
|---|---|---|
| Média | Testar Polylang/WPML em instalação real | Código implementado, nunca executado com os plugins |
| Média | Testar o envio real do IndexNow em domínio público | Em localhost o envio é ignorado de propósito |
| Baixa | Usar `_geo_content_tone`, `_geo_image_caption`, `_geo_key_claims` no schema | Campos continuam só armazenados (key_claims entra no GEO Score) |
| Baixa | Exibir o GEO Score oficial persistido na meta box | O score mostrado é calculado em tempo real pelo JS |
| Baixa | Gerar `.pot` e tradução pt_BR | Strings já usam o domínio `geo-optimizer` |
| Futuro | Tabela própria para o IA Analytics | Hoje guarda 100 registros em option |

---

## 3. Limitações conhecidas

- Páginas servidas por cache de página não passam pelo PHP: não aparecem no IA Analytics.
- Um `robots.txt` ou `llms.txt` físico na raiz substitui o conteúdo gerado pelo plugin.
- O robots.txt virtual só existe com o WordPress na raiz do domínio.
- O checklist mede estrutura do conteúdo; não prova que uma IA cite o site.
- Misturar `[geo_ai_faq question=".." answer=".."]` e `[geo_ai_faq]...[/geo_ai_faq]` na mesma página é ambíguo no WordPress; use um formato por página.
