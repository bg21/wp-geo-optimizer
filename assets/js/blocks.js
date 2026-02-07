(function(blocks, element, blockEditor, i18n) {
    const el = element.createElement;
    const { RichText } = blockEditor;
    const { __ } = i18n;

    blocks.registerBlockType('geo-optimizer/ai-faq', {
        title: __('AI-Driven FAQ (FOME)', 'geo-optimizer'),
        icon: 'admin-comments',
        category: 'text',
        attributes: {
            question: {
                type: 'string',
                default: '',
            },
            answer: {
                type: 'string',
                default: '',
            },
        },
        edit: function(props) {
            const { attributes: { question, answer }, setAttributes, className } = props;

            // Limpa HTML para contar caracteres da primeira frase/resposta curta
            const cleanAnswer = answer ? answer.replace(/<[^>]*>?/gm, '') : '';
            const charCount = cleanAnswer.length;
            const isOverLimit = charCount > 150;

            return el('div', { className: className + ' geo-ai-faq-editor' },
                el('div', { style: { border: '1px solid #0073aa', padding: '15px', borderRadius: '5px', background: '#fff' } },
                    el('strong', null, __('Pergunta para IA:', 'geo-optimizer')),
                    el(RichText, {
                        tagName: 'h4',
                        placeholder: __('Escreva a pergunta aqui...', 'geo-optimizer'),
                        value: question,
                        onChange: (val) => setAttributes({ question: val }),
                        style: { marginTop: '5px', borderBottom: '1px solid #eee' }
                    }),
                    el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: '10px' } },
                        el('strong', null, __('Resposta Direta (Camada Única):', 'geo-optimizer')),
                        el('span', { 
                            style: { 
                                fontSize: '11px', 
                                fontWeight: 'bold',
                                color: isOverLimit ? '#d94f4f' : '#46b450',
                                background: isOverLimit ? '#fbeaea' : '#ecf7ed',
                                padding: '2px 8px',
                                borderRadius: '10px'
                            } 
                        }, charCount + '/150')
                    ),
                    el(RichText, {
                        tagName: 'p',
                        placeholder: __('Escreva a resposta concisa (máx 150 caracteres para a 1ª camada)...', 'geo-optimizer'),
                        value: answer,
                        onChange: (val) => setAttributes({ answer: val }),
                        style: { marginTop: '5px' }
                    }),
                    isOverLimit && el('p', { style: { color: '#d94f4f', fontSize: '12px', margin: '5px 0 0' } }, 
                        __('Atenção: A primeira camada deve ser direta (máx 150 caracteres) para melhor performance em IA.', 'geo-optimizer')
                    )
                )
            );
        },
        save: function(props) {
            const { attributes: { question, answer } } = props;

            return el('div', { className: 'geo-ai-faq-item', 'data-is-geo-faq': 'true' },
                el(RichText.Content, {
                    tagName: 'h4',
                    className: 'geo-ai-faq-question',
                    value: question
                }),
                el(RichText.Content, {
                    tagName: 'p',
                    className: 'geo-ai-faq-answer',
                    value: answer
                })
            );
        },
    });

    // --- BLOCO: GEO Summary (TL;DR) ---
    blocks.registerBlockType('geo-optimizer/summary', {
        title: __('GEO Summary (TL;DR)', 'geo-optimizer'),
        icon: 'excerpt-view',
        category: 'text',
        attributes: {
            summary: {
                type: 'string',
                default: '',
            },
        },
        edit: function(props) {
            const { attributes: { summary }, setAttributes, className } = props;

            return el('div', { className: className + ' geo-summary-editor' },
                el('div', { style: { border: '2px dashed #0073aa', padding: '15px', borderRadius: '5px', background: '#f9f9f9' } },
                    el('strong', { style: { display: 'block', marginBottom: '10px', color: '#0073aa' } }, 
                        '🚀 ' + __('Resumo GEO (TL;DR) - Para IAs e Leitores Rápidos', 'geo-optimizer')
                    ),
                    el(RichText, {
                        tagName: 'div',
                        placeholder: __('Escreva um resumo executivo de 2-3 frases aqui...', 'geo-optimizer'),
                        value: summary,
                        onChange: (val) => setAttributes({ summary: val }),
                    }),
                    el('p', { style: { fontSize: '11px', color: '#666', marginTop: '10px', fontStyle: 'italic' } }, 
                        __('Este bloco ajuda IAs a capturarem a essência do conteúdo instantaneamente.', 'geo-optimizer')
                    )
                )
            );
        },
        save: function(props) {
            const { attributes: { summary } } = props;

            return el('div', { className: 'geo-summary-box', style: { border: '1px solid #eee', padding: '20px', borderRadius: '8px', background: '#fff', margin: '20px 0' } },
                el('strong', { className: 'geo-summary-title', style: { display: 'block', marginBottom: '10px' } }, 
                    __('Resumo Executivo (TL;DR):', 'geo-optimizer')
                ),
                el(RichText.Content, {
                    tagName: 'div',
                    className: 'geo-summary-text',
                    value: summary
                })
            );
        },
    });

    // --- BLOCO: GEO Citation (Como Citar) ---
    blocks.registerBlockType('geo-optimizer/citation', {
        title: __('GEO Citation (Como Citar)', 'geo-optimizer'),
        icon: 'index-card',
        category: 'text',
        attributes: {
            citationText: {
                type: 'string',
                default: '',
            },
        },
        edit: function(props) {
            const { attributes: { citationText }, setAttributes, className } = props;

            // Gera sugestão de citação se estiver vazio
            if (!citationText) {
                const author = wp.data.select('core/editor').getCurrentPostAttribute('author_name') || 'Autor';
                const title = wp.data.select('core/editor').getEditedPostAttribute('title') || 'Título';
                const year = new Date().getFullYear();
                const url = window.location.href;
                setAttributes({ citationText: `${author} (${year}). "${title}". Disponível em: ${url}` });
            }

            return el('div', { className: className + ' geo-citation-editor' },
                el('div', { style: { border: '1px solid #ddd', padding: '15px', borderRadius: '5px', background: '#f0f8ff' } },
                    el('strong', { style: { display: 'block', marginBottom: '10px' } }, '📝 ' + __('Formato de Citação Sugerido:', 'geo-optimizer')),
                    el(RichText, {
                        tagName: 'p',
                        value: citationText,
                        onChange: (val) => setAttributes({ citationText: val }),
                        style: { fontStyle: 'italic', fontSize: '13px' }
                    }),
                    el('p', { style: { fontSize: '11px', color: '#666', marginTop: '10px' } }, 
                        __('A IA usará este formato exato ao citar seu site.', 'geo-optimizer')
                    )
                )
            );
        },
        save: function(props) {
            const { attributes: { citationText } } = props;

            return el('div', { className: 'geo-citation-box', 'data-geo-citation': citationText, style: { border: '1px solid #e2e8f0', padding: '15px', borderRadius: '6px', background: '#f8fafc', margin: '20px 0' } },
                el('small', { style: { display: 'block', textTransform: 'uppercase', color: '#64748b', fontWeight: 'bold', marginBottom: '5px' } }, 
                    __('Cite este conteúdo:', 'geo-optimizer')
                ),
                el(RichText.Content, {
                    tagName: 'p',
                    className: 'geo-citation-text',
                    style: { margin: 0, fontStyle: 'italic', color: '#1e293b' },
                    value: citationText
                })
            );
        },
    });

    // --- BLOCO: GEO Sources (Fontes de Autoridade) ---
    blocks.registerBlockType('geo-optimizer/sources', {
        title: __('Fontes de Autoridade', 'geo-optimizer'),
        icon: 'library',
        category: 'text',
        attributes: {
            sources: {
                type: 'array',
                default: [
                    { name: 'Wikipedia', url: 'https://wikipedia.org' }
                ],
            },
        },
        edit: function(props) {
            const { attributes: { sources }, setAttributes, className } = props;

            const updateSource = (index, key, value) => {
                const newSources = [...sources];
                newSources[index][key] = value;
                setAttributes({ sources: newSources });
            };

            const addSource = () => {
                setAttributes({ sources: [...sources, { name: '', url: '' }] });
            };

            return el('div', { className: className + ' geo-sources-editor' },
                el('div', { style: { border: '1px solid #0073aa', padding: '15px', borderRadius: '5px' } },
                    el('strong', null, __('📚 Fontes e Referências (E-E-A-T):', 'geo-optimizer')),
                    sources.map((source, index) => el('div', { key: index, style: { marginTop: '10px', display: 'flex', gap: '10px' } },
                        el('input', { 
                            placeholder: __('Nome da Fonte', 'geo-optimizer'),
                            value: source.name, 
                            onChange: (e) => updateSource(index, 'name', e.target.value),
                            style: { flex: 1 }
                        }),
                        el('input', { 
                            placeholder: __('URL', 'geo-optimizer'),
                            value: source.url, 
                            onChange: (e) => updateSource(index, 'url', e.target.value),
                            style: { flex: 1 }
                        })
                    )),
                    el('button', { 
                        onClick: addSource, 
                        className: 'button button-secondary',
                        style: { marginTop: '10px' }
                    }, __('+ Adicionar Fonte', 'geo-optimizer'))
                )
            );
        },
        save: function(props) {
            const { attributes: { sources } } = props;

            return el('div', { className: 'geo-sources-box', style: { borderTop: '2px solid #eee', marginTop: '30px', paddingTop: '15px' } },
                el('h4', null, __('Referências e Fontes Consultadas:', 'geo-optimizer')),
                el('ul', { className: 'geo-sources-list', style: { listStyle: 'square', marginLeft: '20px' } },
                    sources.map((source, index) => el('li', { key: index, 'data-is-geo-source': 'true', 'data-source-url': source.url },
                        el('a', { href: source.url, target: '_blank', rel: 'nofollow noopener' }, source.name)
                    ))
                )
            );
        },
    });

    // --- BLOCO: GEO Comparison Table ---
    blocks.registerBlockType('geo-optimizer/comparison', {
        title: __('GEO Comparison Table', 'geo-optimizer'),
        icon: 'editor-table',
        category: 'text',
        attributes: {
            head1: { type: 'string', default: __('Recurso', 'geo-optimizer') },
            head2: { type: 'string', default: __('Produto A', 'geo-optimizer') },
            head3: { type: 'string', default: __('Produto B', 'geo-optimizer') },
            rows: {
                type: 'array',
                default: [
                    { feature: 'Preço', val1: '$$', val2: '$$$' },
                    { feature: 'Performance', val1: 'Alta', val2: 'Média' }
                ],
            },
        },
        edit: function(props) {
            const { attributes: { head1, head2, head3, rows }, setAttributes, className } = props;

            const updateRow = (index, key, value) => {
                const newRows = [...rows];
                newRows[index][key] = value;
                setAttributes({ rows: newRows });
            };

            const addRow = () => {
                setAttributes({ rows: [...rows, { feature: '', val1: '', val2: '' }] });
            };

            return el('div', { className: className + ' geo-table-editor' },
                el('table', { style: { width: '100%', borderCollapse: 'collapse', border: '1px solid #ddd' } },
                    el('thead', null,
                        el('tr', null,
                            el('th', { style: { background: '#f4f4f4', padding: '10px' } }, 
                                el(RichText, { value: head1, onChange: (val) => setAttributes({ head1: val }) })
                            ),
                            el('th', { style: { background: '#f4f4f4', padding: '10px' } }, 
                                el(RichText, { value: head2, onChange: (val) => setAttributes({ head2: val }) })
                            ),
                            el('th', { style: { background: '#f4f4f4', padding: '10px' } }, 
                                el(RichText, { value: head3, onChange: (val) => setAttributes({ head3: val }) })
                            )
                        )
                    ),
                    el('tbody', null,
                        rows.map((row, index) => el('tr', { key: index },
                            el('td', { style: { padding: '10px', border: '1px solid #eee' } },
                                el(RichText, { value: row.feature, onChange: (val) => updateRow(index, 'feature', val) })
                            ),
                            el('td', { style: { padding: '10px', border: '1px solid #eee' } },
                                el(RichText, { value: row.val1, onChange: (val) => updateRow(index, 'val1', val) })
                            ),
                            el('td', { style: { padding: '10px', border: '1px solid #eee' } },
                                el(RichText, { value: row.val2, onChange: (val) => updateRow(index, 'val2', val) })
                            )
                        ))
                    )
                ),
                el('button', { 
                    onClick: addRow, 
                    className: 'button button-secondary',
                    style: { marginTop: '10px' }
                }, __('+ Adicionar Linha', 'geo-optimizer'))
            );
        },
        save: function(props) {
            const { attributes: { head1, head2, head3, rows } } = props;

            return el('div', { className: 'geo-comparison-table-wrapper' },
                el('table', { className: 'geo-comparison-table', style: { width: '100%', borderCollapse: 'collapse', margin: '20px 0' } },
                    el('thead', null,
                        el('tr', null,
                            el('th', { style: { border: '1px solid #ddd', padding: '12px', background: '#f9f9f9', textAlign: 'left' } }, el(RichText.Content, { value: head1 })),
                            el('th', { style: { border: '1px solid #ddd', padding: '12px', background: '#f9f9f9', textAlign: 'left' } }, el(RichText.Content, { value: head2 })),
                            el('th', { style: { border: '1px solid #ddd', padding: '12px', background: '#f9f9f9', textAlign: 'left' } }, el(RichText.Content, { value: head3 }))
                        )
                    ),
                    el('tbody', null,
                        rows.map((row, index) => el('tr', { key: index },
                            el('td', { style: { border: '1px solid #ddd', padding: '12px' } }, el(RichText.Content, { value: row.feature })),
                            el('td', { style: { border: '1px solid #ddd', padding: '12px' } }, el(RichText.Content, { value: row.val1 })),
                            el('td', { style: { border: '1px solid #ddd', padding: '12px' } }, el(RichText.Content, { value: row.val2 }))
                        ))
                    )
                )
            );
        },
    });

})(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor,
    window.wp.i18n
);
