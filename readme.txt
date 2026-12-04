=== GEO Optimizer ===
Contributors: bg21
Tags: seo, geo, ai-optimization, chatgpt, search-engine
Requires at least: 5.8
Tested up to: 6.9
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optimize your website for the AI Era (ChatGPT, Claude, Perplexity, Google SGE).

== Description ==

GEO (Generative Engine Optimization) focuses on making your content the preferred source for AIs. This plugin helps signal important metadata, manage AI bots, and structure your content for maximum visibility in generative search engines.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/geo-optimizer` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Use the GEO Optimizer settings screen to configure the plugin.

== Changelog ==

= 2.2.0 =
* Checklist "pronto para IA" na meta box: resposta direta no inicio, titulos em formato de pergunta, listas/tabelas, profundidade (minimo de palavras filtravel) e atualizacao recente. Sao heuristicas de estrutura; nao medem citacao real por IAs.
* IndexNow: envia URLs publicadas, atualizadas ou removidas para Bing, Yandex e demais participantes, com arquivo de chave, log, nova tentativa em falhas e teste manual. Ignora ambientes locais e sites marcados como "desencorajar buscadores". O Google nao participa do IndexNow.

= 2.1.0 =
* FAQ em blocos Gutenberg (geo-optimizer/ai-faq) agora entra no schema FAQPage e no [geo_faq_display] (parser unico, inclui blocos aninhados).
* Suporte real a Polylang/WPML: inLanguage por pagina e llms.txt por idioma (/en/llms.txt etc.).
* llms.txt e llms-full.txt incluem todos os post types publicos (ex.: Cases), saida em texto puro e cache de 1h.
* robots.txt: regras explicitas Allow/Block, novos robos (ClaudeBot, OAI-SearchBot, ChatGPT-User, Applebot-Extended) e aviso de robots.txt fisico.
* IA Analytics: IP anonimizado, lista de bots revisada (Googlebot generico removido).
* Removidas meta tags ai-optimized/ai-content-language (sem efeito) e arquivos legados; sem Reflection nos blocos.
* load_plugin_textdomain adicionado.

= 2.0.0 =
* Initial release of Version 2.
* Added automatic llms.txt generation.
* Enhanced security and WordPress.org compliance.

= 0.1.0 =
* Initial release.
