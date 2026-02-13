(function($) {
    'use strict';

    $(window).on('load', function() {
        // Simulação de análise GEO no editor
        const analyzeGEO = function() {
            let content = '';
            
            // Tenta pegar conteúdo do Gutenberg ou Classic Editor
            if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor')) {
                content = wp.data.select('core/editor').getEditedPostContent();
            } else {
                content = $('#content').val() || '';
            }

            let score = 0;
            let tips = [];

            // 1. Verificar listas (10pts)
            if (content.includes('<ul>') || content.includes('<ol>') || content.includes('<li>')) {
                score += 10;
            } else {
                tips.push('Adicione listas (bullet points) para facilitar o resumo da IA.');
            }

            // 2. Verificar perguntas (Headers com ?) (10pts)
            if (/<h[2-3][^>]*>[^<]*\?[^<]*<\/h[2-3]>/.test(content)) {
                score += 10;
            } else {
                tips.push('Use cabeçalhos (H2/H3) em formato de pergunta.');
            }

            // 3. Densidade de dados (números/estatísticas) (10pts)
            const numbers = content.match(/\d+/g);
            if (numbers && numbers.length > 5) {
                score += 10;
            } else {
                tips.push('Inclua mais dados ou estatísticas para aumentar a autoridade.');
            }

            // 4. Verificar Bloco de Sumário (TL;DR) (10pts)
            if (content.includes('wp:geo-optimizer/summary')) {
                score += 10;
            } else {
                tips.push('Adicione o bloco "GEO Summary (TL;DR)" no início do post.');
            }

            // 5. Verificar Entidade Principal e Revisor (10+10+10 = 30pts)
            const primaryEntity = $('#geo_primary_entity').val();
            const primaryEntityUrl = $('#geo_primary_entity_url').val();
            const reviewedBy = $('#geo_reviewed_by').val();
            
            if (primaryEntity) {
                score += 10;
                if (primaryEntityUrl) {
                    score += 10;
                } else {
                    tips.push('Adicione um link da Wikipedia para a Entidade Principal (Wikificação) para remover ambiguidade.');
                }
            } else {
                tips.push('Defina a "Entidade Principal" na meta box GEO.');
            }

            if (reviewedBy) {
                score += 10;
            } else {
                tips.push('Adicione um "Revisor" para aumentar o score de autoridade (E-E-A-T).');
            }

            // 6. Verificar Última Verificação de Fatos (5pts)
            const lastChecked = $('#geo_last_fact_checked').val();
            if (lastChecked) {
                score += 5;
            } else {
                tips.push('Defina a data da "Última Verificação de Fatos" para sinalizar frescor à IA.');
            }

            // 7. Verificar Bloco de Citação (5pts)
            if (content.includes('wp:geo-optimizer/citation')) {
                score += 5;
            } else {
                tips.push('Adicione o bloco "GEO Citation" para facilitar o crédito da IA.');
            }

            // 8. Verificar Key Claims (5pts)
            const keyClaims = $('#geo_key_claims').val();
            if (keyClaims) {
                score += 5;
            } else {
                tips.push('Defina as "Afirmações Principais (Key Claims)" para buscas de verdade.');
            }

            // 9. Verificar Tabelas de Comparação (5pts)
            if (content.includes('wp:geo-optimizer/comparison')) {
                score += 5;
            } else {
                tips.push('Considere adicionar uma "Tabela de Comparação GEO" para dados estruturados rápidos.');
            }

            // 10. LLM Simplicity Score (Legibilidade para IA) (5pts)
            const simplicityResults = calculateSimplicity(content);
            score += simplicityResults.points;
            if (simplicityResults.tip) {
                tips.push(simplicityResults.tip);
            }

            // 11. Verificar Legenda de Imagem Multimodal (5pts)
            const imageCaption = $('#geo_image_caption').val();
            if (imageCaption) {
                score += 5;
            } else {
                tips.push('Adicione uma "Legenda Multimodal" para ajudar IAs de visão (GPT-4o/Gemini).');
            }

            updateUI(score, tips, simplicityResults.score);
        };

        const calculateSimplicity = function(html) {
            const text = html.replace(/<[^>]*>?/gm, ' ');
            
            // Se o conteúdo estiver muito curto (carregando), não penaliza ainda
            if (text.trim().length < 50) return { points: 5, score: 100, tip: null };

            const sentences = text.split(/[.!?]+/).filter(s => s.trim().length > 0);
            
            if (sentences.length === 0) return { points: 0, score: 0 };

            let totalWords = 0;
            sentences.forEach(s => {
                totalWords += s.trim().split(/\s+/).length;
            });

            const avgSentenceLength = totalWords / sentences.length;
            
            // IA prefere frases de 15-20 palavras. Mais de 25 começa a ficar complexo.
            let simplicityScore = 100;
            let points = 5;

            if (avgSentenceLength > 25) {
                simplicityScore = 60;
                points = 0;
                return { 
                    points: 0, 
                    score: simplicityScore, 
                    tip: 'Frases muito longas detectadas (média > 25 palavras). Simplifique para melhor extração por IA.' 
                };
            } else if (avgSentenceLength > 20) {
                simplicityScore = 80;
                points = 3;
            }

            return { points: points, score: simplicityScore, tip: null };
        };

        const updateUI = function(score, tips, simplicityScore) {
            let $container = $('#geo-score-container');
            if (!$container.length) {
                $('.geo-metabox-content').prepend('<div id="geo-score-container" style="background:#f0f0f0; padding:10px; margin-bottom:15px; border-left:4px solid #0073aa;"></div>');
                $container = $('#geo-score-container');
            }

            // Atualiza Snippet Preview
            const $factSheet = $('#geo_fact_sheet').val();
            const $previewText = $('#snippet-preview-text');
            const $previewTitle = $('#google-preview div:first-child');
            
            // Tenta pegar título do post
            const postTitle = $('#title').val() || $('.editor-post-title__input').text() || 'Título do Post';
            $previewTitle.text(postTitle);

            if ($factSheet) {
                $previewText.text($factSheet.substring(0, 160) + '...');
            }

            let color = score > 70 ? 'green' : (score > 40 ? 'orange' : 'red');
            let simplicityColor = simplicityScore > 80 ? 'green' : (simplicityScore > 60 ? 'orange' : 'red');
            
            $container.html(`
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <strong>GEO Score: <span style="color:${color}">${score}/100</span></strong>
                    <span style="font-size:11px; background:#fff; padding:2px 6px; border-radius:10px; border:1px solid #ddd;">
                        LLM Simplicity: <span style="color:${simplicityColor}">${simplicityScore}%</span>
                    </span>
                </div>
                <ul style="margin: 5px 0 0 15px; font-size: 12px; list-style: disc;">
                    ${tips.map(tip => `<li>${tip}</li>`).join('')}
                </ul>
            `);
        };

        // Modal LLM-View Logic
        $(document).on('click', '#geo-llm-preview-btn', function() {
            let content = '';
            if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor')) {
                content = wp.data.select('core/editor').getEditedPostContent();
            } else {
                content = $('#content').val() || '';
            }

            // Limpa HTML para simular extração de texto
            let cleanText = content.replace(/<[^>]*>?/gm, '\n').replace(/\n\s*\n/g, '\n');
            
            let metadata = {
                "Entity": $('#geo_primary_entity').val(),
                "Entity-Wiki-URL": $('#geo_primary_entity_url').val(),
                "Fact-Sheet": $('#geo_fact_sheet').val(),
                "Reviewed-By": $('#geo_reviewed_by').val(),
                "Last-Fact-Checked": $('#geo_last_fact_checked').val(),
                "Citations": $('#geo_citations').val()
            };

            let llmViewOutput = "=== METADATA EXTRACTED ===\n";
            for (let key in metadata) {
                llmViewOutput += `[${key}]: ${metadata[key] || 'Not defined'}\n`;
            }
            llmViewOutput += "\n=== CONTENT TEXT EXTRACTED ===\n";
            llmViewOutput += cleanText;

            // Inserir metadata/texto extraído
            $('#geo-llm-content').text(llmViewOutput + "\n\n=== SEARCH SNIPPETS (preview) ===\n\nLoading search snippets...");
            $('#geo-llm-modal').fadeIn();

            // Buscar snippets usando o REST API para o termo relevante (Entity ou título)
            let searchTerm = $('#geo_primary_entity').val() || $('#title').val() || $('#geo_key_claims').val().split('\\n')[0] || '';
            if ( searchTerm && searchTerm.trim().length > 0 ) {
                const apiUrl = window.location.origin + '/wp-json/wp/v2/posts?search=' + encodeURIComponent(searchTerm) + '&per_page=5&_fields=title,link,excerpt';
                fetch(apiUrl, { credentials: 'same-origin' })
                    .then(resp => resp.json())
                    .then(results => {
                        let snippets = "\\n";
                        if ( Array.isArray(results) && results.length > 0 ) {
                            results.forEach(r => {
                                const title = (r.title && r.title.rendered) ? r.title.rendered.replace(/<[^>]*>/g,'') : '';
                                const url = r.link || '';
                                const excerpt = (r.excerpt && r.excerpt.rendered) ? r.excerpt.rendered.replace(/<[^>]*>/g,'').trim() : '';
                                snippets += `Title: ${title}\\nURL: ${url}\\nSnippet: ${excerpt}\\n\\n`;
                            });
                        } else {
                            snippets += "No results found for: " + searchTerm + "\\n";
                        }
                        // Atualiza o conteúdo do modal substituindo o marcador de loading
                        const current = $('#geo-llm-content').text();
                        const updated = current.replace(/Loading search snippets\\.\\.\\./, snippets);
                        $('#geo-llm-content').text(updated);
                    })
                    .catch(err => {
                        const current = $('#geo-llm-content').text();
                        const updated = current.replace(/Loading search snippets\\.\\.\\./, "\\nError fetching snippets.");
                        $('#geo-llm-content').text(updated);
                    });
            } else {
                // remover loading se não houver termo
                const current = $('#geo-llm-content').text();
                const updated = current.replace(/Loading search snippets\\.\\.\\./, "\\nNo search term provided.");
                $('#geo-llm-content').text(updated);
            }
        });

        $(document).on('click', '#close-geo-modal, #geo-llm-modal', function(e) {
            if (e.target !== this && e.target.id !== 'close-geo-modal') return;
            $('#geo-llm-modal').fadeOut();
        });

        // Aguarda 1.5 segundos para o Gutenberg carregar e evitar o "flash" de score baixo
        setTimeout(function() {
            analyzeGEO();
            setInterval(analyzeGEO, 5000);
        }, 1500);
    });

})(jQuery);
