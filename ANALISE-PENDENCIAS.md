# GEO Optimizer — Análise Completa e Pendências

**Data:** 19/02/2026 | **Versão analisada:** 2.0.0

---

## 1. RESUMO EXECUTIVO

O plugin GEO Optimizer está bem estruturado e cobre as principais necessidades de GEO (Generative Engine Optimization). A análise identificou **gaps funcionais**, **código legado**, **campos não utilizados no schema** e **melhorias recomendadas**.

---

## 2. BUGS E GAPS CRÍTICOS

### 2.1 FAQ de blocos Gutenberg não entra no Schema

**Problema:** O schema FAQPage extrai FAQs apenas do shortcode `[geo_ai_faq]`. Conteúdo inserido via **bloco Gutenberg** `geo-optimizer/ai-faq` não é considerado.

**Impacto:** Quem usa o editor de blocos e adiciona FAQ pelo bloco não terá FAQ no JSON-LD.

**Arquivo:** `includes/class-geo-schema-clean.php` (linhas ~220-240)

**Solução:** Incluir parsing de blocos Gutenberg no mesmo fluxo:
```php
// Padrão: <!-- wp:geo-optimizer/ai-faq {"question":"...","answer":"..."} /-->
if ( preg_match_all( '/<!-- wp:geo-optimizer\/ai-faq\s+(\{.*?\})\s+\/-->/s', $post->post_content, $block_matches ) ) {
    foreach ( $block_matches[1] as $json ) {
        $attrs = json_decode( $json, true );
        if ( $attrs && ! empty( $attrs['question'] ) && ! empty( $attrs['answer'] ) ) {
            // adicionar ao $faq_items
        }
    }
}
```

---

### 2.2 [geo_faq_display] ignora blocos Gutenberg

**Problema:** O shortcode `[geo_faq_display]` só localiza FAQs via regex de `[geo_ai_faq]`. Páginas com FAQs criadas em Gutenberg retornam vazio.

**Arquivo:** `includes/class-geo-shortcodes.php` — método `render_faq_display()`

**Solução:** Usar `parse_blocks()` para detectar blocos `geo-optimizer/ai-faq` e renderizar via `render_block()` ou chamar o mesmo método de render do bloco.

---

### 2.3 Sanitização de geo_local_business_data

**Problema:** A opção `geo_local_business_data` não possui `sanitize_callback`. Dados de endereço, telefone etc. são gravados sem sanitização explícita.

**Arquivo:** `geo-optimizer.php` — `register_settings()`

**Solução:** Criar `sanitize_local_business_data()` e atribuir em `register_setting`.

---

## 3. CAMPOS ARMAZENADOS MAS NÃO USADOS NO SCHEMA

| Campo | Uso atual | Status |
|-------|-----------|--------|
| `_geo_content_tone` | Tom/Natureza do conteúdo | **Não usado** no JSON-LD |
| `_geo_image_caption` | Legenda multimodal para imagens | **Não usado** (doc: "uso futuro") |
| `_geo_key_claims` | Afirmações principais | **Não usado** no schema (apenas no score) |

**Recomendação:**
- **content_tone** → adicionar como `genre` ou propriedade similar no Article, se fizer sentido no Schema.org.
- **image_caption** → integrar em `ImageObject` ou `primaryImageOfPage` quando houver imagem de destaque.
- **key_claims** → considerar `mainEntity` ou propriedade `claimReview` se o schema evoluir para fact-checking.

---

## 4. ARQUIVOS DESNECESSÁRIOS / LEGADO

| Arquivo | Observação |
|---------|------------|
| `includes/class-geo-schema.php.bak` | Backup legado — pode ser removido |
| `includes/class-geo-schema-v2.php` | Versão alternativa não carregada — remover ou integrar |
| `includes/class-geo-schema-new.php` | Versão alternativa não carregada — remover ou integrar |
| `includes/test.php` | Arquivo vazio com `<?php // test` — remover |

---

## 5. MELHORIAS RECOMENDADAS

### 5.1 Internacionalização (i18n)

**Problema:** Não há `load_plugin_textdomain()`. Strings estão preparadas com `esc_html_e()` e `__()` mas traduções não são carregadas.

**Solução:**
```php
add_action( 'init', function() {
    load_plugin_textdomain( 'geo-optimizer', false, dirname( plugin_basename( GEO_OPTIMIZER_FILE ) ) . '/languages' );
} );
```
Criar pasta `languages/` e `.pot` para traduções (ex.: pt_BR).

---

### 5.2 Documentação PDF

**Problema:** O botão "Baixar Documentação" tenta servir `Doc.pdf`, que não existe. O fallback é `doc.txt`.

**Solução:** Manter `doc.txt` como padrão ou gerar um `Doc.pdf` a partir da documentação atual.

---

### 5.3 GEO Score na interface

**Problema:** O score calculado em `update_official_geo_score()` é salvo em `_geo_score`, mas a meta box não exibe esse valor persistido. O `geo-analyzer.js` calcula um score em tempo real, independente do valor salvo.

**Recomendação:** Exibir o score oficial na meta box e/ou na listagem de posts (coluna customizada), alinhando o valor mostrado com o que é persistido.

---

### 5.4 Blocos Gutenberg sem render_callback

**Situação:** Os blocos `summary`, `citation`, `sources` e `comparison` usam `save()` (Static block). O bloco `ai-faq` usa `render_callback`. Com isso, o conteúdo salvo do ai-faq é apenas o comentário com atributos, o que reforça a necessidade de parse no schema e no `[geo_faq_display]`.

---

### 5.5 Links internos nos blocos Gutenberg

**Situação:** O bloco ai-faq chama `GEO_Shortcodes::process_internal_links` via Reflection. Funciona, mas é frágil. Ideal expor um método público (ex.: `GEO_Shortcodes::process_internal_links`) ou uma função utilitária para reutilizar sem Reflection.

---

### 5.6 IA Analytics: armazenamento

**Observação:** Em `class-geo-bot-analytics.php` há comentário: "usando options por simplicidade na v2, idealmente seria uma tabela customizada em versões futuras".

**Recomendação:** Para muitos acessos, migrar para tabela customizada e limitar quantidade de registros, com rotina de limpeza.

---

## 6. CHECKLIST DE IMPLEMENTAÇÃO

| Prioridade | Item | Esforço |
|------------|------|---------|
| Alta | FAQ Gutenberg no Schema | Médio |
| Alta | [geo_faq_display] com suporte a blocos | Médio |
| Média | Sanitize geo_local_business_data | Baixo |
| Média | Remover arquivos legado (bak, v2, new, test.php) | Baixo |
| Média | load_plugin_textdomain | Baixo |
| Baixa | Usar content_tone, image_caption, key_claims no schema | Médio |
| Baixa | Exibir GEO Score oficial na meta box | Baixo |
| Baixa | Refatorar process_internal_links (sem Reflection) | Baixo |
| Futuro | Tabela customizada para IA Analytics | Alto |

---

## 7. ESTRUTURA ATUAL (RESUMO)

```
geo-optimizer/
├── geo-optimizer.php          (principal)
├── includes/
│   ├── class-geo-schema-clean.php   ✓ Schema, Yoast
│   ├── class-geo-metaboxes.php      ✓ Meta box, perfil
│   ├── class-geo-blocks.php         ✓ Blocos Gutenberg
│   ├── class-geo-shortcodes.php     ✓ Shortcodes + geo_faq_display
│   ├── class-geo-bot-analytics.php  ✓ IA Analytics
│   ├── class-geo-llms-txt.php       ✓ llms.txt
│   ├── class-geo-expert-profile.php ✓ E-E-A-T
│   ├── class-geo-markdown.php       ✓ HTML→Markdown
│   ├── class-geo-tinymce.php        ✓ Botão GEO
│   ├── class-geo-schema*.php.bak/v2/new  (legado)
│   └── test.php                     (vazio)
├── assets/js/
│   ├── blocks.js              ✓ Blocos
│   ├── geo-analyzer.js        ✓ Score + preview
│   └── tinymce-geo.js         ✓ Botão GEO
├── doc.txt                    ✓ Documentação
├── readme.txt
└── README.md
```

---

*Documento gerado a partir da análise do código do plugin GEO Optimizer 2.0.0.*
