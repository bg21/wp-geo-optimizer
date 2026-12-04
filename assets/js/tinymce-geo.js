(function() {
    tinymce.PluginManager.add('geo_optimizer', function(editor, url) {
        try {
            // Preferência por listbox (compatível com TinyMCE usado no WP)
            editor.addButton('geo_optimizer', {
                type: 'listbox',
                text: 'GEO',
                icon: false,
                onselect: function() {
                    var v = this.value();
                    switch (v) {
                        case 'summary':
                            editor.insertContent('[geo_summary title=\"\"]Resumo rápido aqui[/geo_summary]');
                            break;
                        case 'faq':
                            editor.insertContent('[geo_ai_faq question=\"O que é GEO?\" answer=\"GEO é uma abordagem para otimizar conteúdo para IAs.\"]');
                            break;
                        case 'citation':
                            editor.insertContent('[geo_citation]Autor (2026). \"Título do conteúdo\". Disponível em: ' + window.location.href + '[/geo_citation]');
                            break;
                        case 'sources':
                            editor.insertContent('[geo_sources]\\n[geo_source name=\"Wikipedia\" url=\"https://wikipedia.org\"]\\n[geo_source name=\"WHO\" url=\"https://who.int\"]\\n[/geo_sources]');
                            break;
                        case 'comparison':
                            editor.insertContent('[geo_comparison head1=\"Recurso\" head2=\"Produto A\" head3=\"Produto B\" rows=\"Preço:$:$;Performance:Alta:Média\"]');
                            break;
                        case 'faq_display':
                            editor.insertContent('[geo_faq_display]');
                            break;
                    }
                    // reset value
                    this.value('');
                },
                values: [
                    { text: 'Inserir resumo (TL;DR)', value: 'summary' },
                    { text: 'Inserir AI-Driven FAQ', value: 'faq' },
                    { text: 'Exibir FAQs da página (quando conteúdo oculto)', value: 'faq_display' },
                    { text: 'Inserir Citation (Como citar)', value: 'citation' },
                    { text: 'Inserir Sources (shortcodes)', value: 'sources' },
                    { text: 'Inserir Comparison Table', value: 'comparison' }
                ]
            });
        } catch (e) {
            // fallback para TinyMCE mais novo (editor.ui)
            try {
                editor.ui.registry.addMenuButton('geo_optimizer', {
                    text: 'GEO',
                    fetch: function(callback) {
                        callback([
                            { type: 'menuitem', text: 'Inserir resumo (TL;DR)', onAction: function() { editor.insertContent('[geo_summary title=\"\"]Resumo rápido aqui[/geo_summary]'); } },
                            { type: 'menuitem', text: 'Inserir AI-Driven FAQ', onAction: function() { editor.insertContent('[geo_ai_faq question=\"O que é GEO?\" answer=\"GEO é uma abordagem para otimizar conteúdo para IAs.\"]'); } },
                            { type: 'menuitem', text: 'Exibir FAQs da página (quando conteúdo oculto)', onAction: function() { editor.insertContent('[geo_faq_display]'); } },
                            { type: 'menuitem', text: 'Inserir Citation (Como citar)', onAction: function() { editor.insertContent('[geo_citation]Autor (2026). \"Título do conteúdo\".[/geo_citation]'); } },
                            { type: 'menuitem', text: 'Inserir Sources (shortcodes)', onAction: function() { editor.insertContent('[geo_sources]\\n[geo_source name=\"Wikipedia\" url=\"https://wikipedia.org\"]\\n[geo_source name=\"WHO\" url=\"https://who.int\"]\\n[/geo_sources]'); } },
                            { type: 'menuitem', text: 'Inserir Comparison Table', onAction: function() { editor.insertContent('[geo_comparison head1=\"Recurso\" head2=\"Produto A\" head3=\"Produto B\" rows=\"Preço:$:$;Performance:Alta:Média\"]'); } }
                        ]);
                    }
                });
            } catch (e2) {
                // sem mais suporte, silêncio
            }
        }
    });
})();

