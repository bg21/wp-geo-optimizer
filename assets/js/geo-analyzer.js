(function($) {
    'use strict';

    /**
     * Módulo de contadores de caracteres e validação GEO
     */
    const GeoCharCounters = {
        DESC_MAX: 160,
        updateCounter: function($el, $counter, current, max, label) {
            if (!$counter.length) return;
            const remaining = max - current;
            const isOver = current > max;
            const isNear = remaining <= 20 && remaining > 0;
            let msg, cls;
            if (isOver) {
                msg = (label || '') + current + '/' + max + ' (excede ' + (current - max) + ')';
                cls = 'geo-counter-over';
            } else if (remaining <= 0) {
                msg = (label || '') + max + '/' + max + ' (limite atingido)';
                cls = 'geo-counter-limit';
            } else {
                msg = (label || '') + current + '/' + max + ' (' + remaining + ' restantes)';
                cls = isNear ? 'geo-counter-near' : 'geo-counter-ok';
            }
            $counter.text(msg).attr('class', 'geo-char-counter ' + cls);
        },
        init: function() {
            const self = this;
            $('[data-geo-description-preview]').each(function() {
                const $ta = $(this);
                const max = parseInt($ta.data('geo-description-preview'), 10) || 160;
                const $counter = $ta.siblings('.geo-char-counter').first();
                const update = function() {
                    const lines = $ta.val().split(/\r?\n/).map(function(l) { return l.trim(); }).filter(Boolean);
                    const firstTwo = lines.slice(0, 2).join('. ');
                    const len = firstTwo.length;
                    self.updateCounter($ta, $counter, len, max, 'Description preview: ');
                };
                $ta.on('input keyup change', update);
                update();
            });
            $('[data-geo-first-line-max]').each(function() {
                const $ta = $(this);
                const max = parseInt($ta.data('geo-first-line-max'), 10) || 160;
                const $counter = $ta.siblings('.geo-char-counter').first();
                const update = function() {
                    const firstLine = ($ta.val().split(/\r?\n/)[0] || '').trim();
                    const len = firstLine.length;
                    self.updateCounter($ta, $counter, len, max, '1ª afirmação (description): ');
                };
                $ta.on('input keyup change', update);
                update();
            });
            $('[data-geo-max-chars]').each(function() {
                const $el = $(this);
                const max = parseInt($el.data('geo-max-chars'), 10) || 0;
                if (!max) return;
                const $counter = $el.siblings('.geo-char-counter').first();
                if (!$counter.length) return;
                const update = function() {
                    const len = ($el.val() || '').length;
                    self.updateCounter($el, $counter, len, max, '');
                };
                $el.on('input keyup change', update);
                if ($el.attr('maxlength')) $el.attr('maxlength', max);
                update();
            });
        }
    };

    $(window).on('load', function() {
        GeoCharCounters.init();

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

            // 12. Verificar Keywords (5pts)
            const keywords = $('#geo_keywords').val();
            if (keywords) {
                score += 5;
            } else {
                tips.push('Adicione palavras-chave (Keywords) para ajudar no contexto semântico.');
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
                $('.geo-metabox-content').prepend('<div id="geo-score-container" class="geo-score-card"></div>');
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

            const level = score > 70 ? 'ok' : (score > 40 ? 'mid' : 'low');
            const simplicityLevel = simplicityScore > 80 ? 'ok' : (simplicityScore > 60 ? 'mid' : 'low');

            // Mantém a lista de sugestões aberta/fechada entre as atualizações automáticas.
            const tipsWereOpen = $container.find('details.geo-tips').prop('open') === true;

            const tipsHtml = tips.length
                ? `<details class="geo-tips"${tipsWereOpen ? ' open' : ''}>
                        <summary>${tips.length} ${tips.length === 1 ? 'sugestão' : 'sugestões'} para melhorar</summary>
                        <ul>${tips.map(tip => `<li>${tip}</li>`).join('')}</ul>
                   </details>`
                : '<p class="geo-score-sub">Tudo certo por aqui.</p>';

            $container
                .attr('class', 'geo-score-card is-' + level)
                .html(`
                    <div class="geo-score-ring" style="--geo-pct:${score}" role="img" aria-label="GEO Score ${score} de 100"><span>${score}</span></div>
                    <div class="geo-score-body">
                        <div class="geo-score-head">
                            <span class="geo-score-title">GEO Score <small>de 100</small></span>
                            <span class="geo-pill">LLM Simplicity <b class="is-${simplicityLevel}">${simplicityScore}%</b></span>
                        </div>
                        ${tipsHtml}
                    </div>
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
                "Citations": $('#geo_citations').val(),
                "Keywords": $('#geo_keywords').val(),
                "Article-Section": $('#geo_article_section').val()
            };

            let llmViewOutput = "=== METADATA EXTRACTED ===\n";
            for (let key in metadata) {
                llmViewOutput += `[${key}]: ${metadata[key] || 'Not defined'}\n`;
            }
            llmViewOutput += "\n=== CONTENT TEXT EXTRACTED ===\n";
            llmViewOutput += cleanText;

            $('#geo-llm-content').text(llmViewOutput);
            $('#geo-llm-modal').fadeIn();
        });

        // JSON-LD preview via AJAX
        $(document).on('click', '#geo-schema-preview-btn', function() {
            var postId = $('#post_ID').val() || $('input[name="post_ID"]').val() || '';
            if (!postId) {
                if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor')) {
                    postId = wp.data.select('core/editor').getCurrentPostId();
                }
            }
            if (!postId) {
                var $notice = $('<div class="notice notice-error inline" style="margin:10px 0;"><p>Post ainda não salvo. Salve o rascunho primeiro para visualizar o JSON-LD.</p></div>');
                $('.geo-metabox-content').prepend($notice);
                setTimeout(function() { $notice.fadeOut(); }, 5000);
                return;
            }

            $.post(ajaxurl, { action: 'geo_optimizer_schema_preview', post_id: postId, security: (typeof GEO_ANALYZER !== 'undefined' ? GEO_ANALYZER.ajax_nonce : '') }, function(response) {
                if (response.success && response.data) {
                    var pretty = JSON.stringify(response.data, null, 2);
                    $('#geo-llm-content').text(pretty);
                    $('#geo-llm-modal').fadeIn();
                } else {
                    $('#geo-llm-content').text('Erro ao gerar o JSON-LD: ' + (response.data && response.data.message ? response.data.message : 'unknown'));
                    $('#geo-llm-modal').fadeIn();
                }
            }).fail(function() {
                $('#geo-llm-content').text('Erro de rede ao solicitar o JSON-LD.');
                $('#geo-llm-modal').fadeIn();
            });
        });

        $(document).on('click', '#close-geo-modal, #geo-llm-modal', function(e) {
            if (e.target !== this && e.target.id !== 'close-geo-modal') return;
            $('#geo-llm-modal').fadeOut();
        });

        // Checklist "pronto para IA" (regras no PHP: GEO_Content_Checklist)
        let lastChecklistHash = null;
        const escapeHtml = function(str) {
            return $('<div>').text(str == null ? '' : String(str)).html();
        };
        const getEditorContent = function() {
            if (typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getEditedPostContent) {
                return wp.data.select('core/editor').getEditedPostContent();
            }
            return $('#content').val() || '';
        };
        const getPostId = function() {
            let id = $('#post_ID').val() || $('input[name="post_ID"]').val() || '';
            if (!id && typeof wp !== 'undefined' && wp.data && wp.data.select('core/editor')) {
                id = wp.data.select('core/editor').getCurrentPostId() || '';
            }
            return id;
        };
        const renderChecklist = function(data) {
            const $c = $('#geo-checklist-container');
            if (!$c.length || !data || !data.checks) return;
            const level = data.passed === data.total ? 'ok' : (data.passed >= 3 ? 'mid' : 'low');
            let html = '<div class="geo-card-head">' +
                '<h4 class="geo-card-title">Checklist: pronto para IA</h4>' +
                '<span class="geo-check-count is-' + level + '">' + data.passed + '/' + data.total + '</span></div>' +
                '<ul class="geo-check-list">';
            data.checks.forEach(function(ch) {
                const cls = ch.passed ? 'is-pass' : 'is-fail';
                const icon = ch.passed ? 'dashicons-yes-alt' : 'dashicons-warning';
                const status = ch.passed ? 'Ok' : 'Atenção';
                html += '<li class="geo-check-item ' + cls + '">' +
                    '<span class="dashicons ' + icon + '" aria-hidden="true"></span>' +
                    '<span><span class="screen-reader-text">' + status + ': </span>' +
                    '<span class="geo-check-label">' + escapeHtml(ch.label) + '</span>' +
                    '<span class="geo-check-detail">' + escapeHtml(ch.detail) +
                    (ch.tip ? ' <em>' + escapeHtml(ch.tip) + '</em>' : '') + '</span></span></li>';
            });
            html += '</ul>';
            $c.html(html);
        };
        const runChecklist = function() {
            if (typeof GEO_ANALYZER === 'undefined' || !GEO_ANALYZER.checklist_nonce || typeof ajaxurl === 'undefined') return;
            const content = getEditorContent();
            const postId = getPostId();
            let h = 5381;
            for (let i = 0; i < content.length; i++) { h = ((h << 5) + h + content.charCodeAt(i)) | 0; }
            const hash = postId + '|' + content.length + '|' + h;
            if (hash === lastChecklistHash) return;
            lastChecklistHash = hash;
            $.post(ajaxurl, {
                action: 'geo_optimizer_checklist',
                security: GEO_ANALYZER.checklist_nonce,
                post_id: postId,
                content: content
            }, function(response) {
                if (response && response.success) renderChecklist(response.data);
            });
        };

        // Aguarda 1.5 segundos para o Gutenberg carregar e evitar o "flash" de score baixo
        setTimeout(function() {
            analyzeGEO();
            runChecklist();
            setInterval(analyzeGEO, 5000);
            setInterval(runChecklist, 6000);
        }, 1500);
    });

})(jQuery);
