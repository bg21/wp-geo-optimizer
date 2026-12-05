<?php
/**
 * Registra shortcodes que espelham os blocos do GEO Optimizer,
 * para compatibilidade com o Classic Editor.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Shortcodes {

    public function __construct() {
        // Register shortcodes early on init so they're available before other plugins/themes process content.
        add_action( 'init', array( $this, 'register_shortcodes' ), 5 );

        // Garantir que shortcodes sejam processados em conteúdo, trechos e widgets
        // Prioridade 11 para executar após filtros que possam escapar o conteúdo.
        add_filter( 'the_content', 'do_shortcode', 11 );
        // Antes do do_shortcode: desfaz links automáticos que o editor coloca dentro dos atributos.
        add_filter( 'the_content', array( $this, 'clean_autolinks_in_shortcodes' ), 9 );
        add_filter( 'the_excerpt', 'do_shortcode' );
        add_filter( 'widget_text', 'do_shortcode' );
        add_filter( 'widget_text_content', 'do_shortcode' );
    }

    /**
     * O editor transforma URLs digitadas num parágrafo em links (<a href>), o que quebra
     * atributos como sources="Nome|https://site.com". Aqui o link volta a ser só a URL.
     */
    public function clean_autolinks_in_shortcodes( $content ) {
        return preg_replace_callback(
            '/\[geo_(?:summary|ai_faq|citation|sources|source|comparison|faq_display)\b[^\[\]]*?(?:<a\b[^\[\]]*?<\/a>[^\[\]]*?)+\]/s',
            static function ( $m ) {
                $tag = preg_replace( '/<a\b[^>]*>(.*?)<\/a>/is', '$1', $m[0] );
                return wp_specialchars_decode( $tag, ENT_QUOTES );
            },
            $content
        );
    }

    public function register_shortcodes() {
        add_shortcode( 'geo_summary', array( $this, 'render_summary' ) );
        add_shortcode( 'geo_ai_faq', array( $this, 'render_ai_faq' ) );
        add_shortcode( 'geo_faq_display', array( $this, 'render_faq_display' ) );
        add_shortcode( 'geo_citation', array( $this, 'render_citation' ) );
        add_shortcode( 'geo_sources', array( $this, 'render_sources' ) );
        add_shortcode( 'geo_source', array( $this, 'render_source_item' ) ); // child-friendly
        add_shortcode( 'geo_comparison', array( $this, 'render_comparison' ) );
    }

    /**
     * GEO Summary
     * Usage:
     * [geo_summary]Texto do resumo[/geo_summary]
     * or [geo_summary summary="Texto do resumo"]
     */
    public function render_summary( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'summary' => '',
            'title'   => __( 'Resumo Executivo (TL;DR):', 'geo-optimizer' ),
        ), $atts, 'geo_summary' );

        $summary = $atts['summary'] ? $atts['summary'] : $content;
        $summary = wp_kses_post( $summary );
        $title = trim( $atts['title'] );

        // generate a stable id for the summary (use post ID when available)
        global $post;
        $id = isset( $post->ID ) ? 'geo-summary-' . (int) $post->ID : 'geo-summary';

        return '<div id="' . esc_attr( $id ) . '" class="geo-summary-box">'
             . ( $title !== '' ? '<strong class="geo-summary-title">' . esc_html( $title ) . '</strong>' : '' )
             . '<div class="geo-summary-text">' . $summary . '</div>'
             . '</div>';
    }

    /**
     * Processa links internos em texto, substituindo menções de serviços por links
     */
    public function process_internal_links( $text ) {
        $internal_links = get_option( 'geo_internal_links', array() );
        if ( empty( $internal_links ) || ! is_array( $internal_links ) ) {
            return $text;
        }

        // Ordena por tamanho (maior primeiro) para evitar substituições parciais
        uksort( $internal_links, function( $a, $b ) {
            return strlen( $b ) - strlen( $a );
        } );

        foreach ( $internal_links as $service => $url ) {
            if ( empty( $url ) ) {
                continue;
            }
            // Busca palavras-chave do serviço (case-insensitive, palavra completa)
            $pattern = '/\b(' . preg_quote( $service, '/' ) . ')\b/i';
            $replacement = '<a href="' . esc_url( $url ) . '" class="geo-internal-link">$1</a>';
            $text = preg_replace( $pattern, $replacement, $text );
        }

        return $text;
    }

    /**
     * Separa primeira frase (máx 150 caracteres) do restante da resposta.
     * Retorna também rest_offset para permitir preservar HTML no restante (listas, etc.).
     */
    public function split_answer_layers( $answer ) {
        $answer_clean = wp_strip_all_tags( $answer );
        $first_layer_max = 150;
        
        // Se a resposta já tem menos de 150 caracteres, retorna tudo como primeira camada
        if ( strlen( $answer_clean ) <= $first_layer_max ) {
            return array(
                'first_layer' => $answer_clean,
                'rest'        => '',
                'rest_offset' => strlen( $answer ),
            );
        }

        // Tenta encontrar o final da primeira frase (ponto, exclamação, interrogação)
        $first_sentence_end = false;
        $search_chars = array( '.', '!', '?' );
        
        foreach ( $search_chars as $char ) {
            $pos = strpos( $answer_clean, $char, 0 );
            if ( $pos !== false && $pos <= $first_layer_max ) {
                $first_sentence_end = $pos + 1;
                break;
            }
        }

        // Se encontrou uma frase completa dentro do limite
        if ( $first_sentence_end !== false ) {
            $first_layer = substr( $answer_clean, 0, $first_sentence_end );
            $rest = trim( substr( $answer_clean, $first_sentence_end ) );
        } else {
            // Se não encontrou, corta no limite e adiciona "..."
            $first_layer = substr( $answer_clean, 0, $first_layer_max );
            // Tenta cortar em uma palavra completa
            $last_space = strrpos( $first_layer, ' ' );
            if ( $last_space !== false && $last_space > 100 ) {
                $first_layer = substr( $first_layer, 0, $last_space );
            }
            $first_layer .= '...';
            $rest = trim( substr( $answer_clean, strlen( $first_layer ) - 3 ) );
        }

        $rest_offset = $this->find_rest_offset( $answer, $first_layer );

        return array(
            'first_layer' => $first_layer,
            'rest'        => $rest,
            'rest_offset' => $rest_offset,
        );
    }

    /**
     * Encontra o offset no conteúdo original (com HTML) onde começa o "resto" da resposta,
     * para preservar listas e formatação na segunda camada.
     */
    private function find_rest_offset( $answer_raw, $first_layer_plain ) {
        $first_normalized = trim( preg_replace( '/\s+/', ' ', $first_layer_plain ) );
        $len = strlen( $answer_raw );
        for ( $offset = 0; $offset <= $len; $offset++ ) {
            $prefix = substr( $answer_raw, 0, $offset );
            $stripped = wp_strip_all_tags( $prefix );
            $stripped_normalized = trim( preg_replace( '/\s+/', ' ', $stripped ) );
            if ( $stripped_normalized === $first_normalized ) {
                // Não cortar no meio de uma tag: se há '<' sem '>' depois no prefixo, avançar até após '>'
                $last_open = strrpos( $prefix, '<' );
                if ( $last_open !== false ) {
                    $next_close = strpos( $answer_raw, '>', $offset );
                    if ( $next_close !== false && ( $next_close > $last_open ) ) {
                        return $next_close + 1;
                    }
                }
                return $offset;
            }
        }
        return $len;
    }

    /**
     * AI-Driven FAQ
     * Usage: [geo_ai_faq question="Pergunta" answer="Resposta curta"]
     * or [geo_ai_faq question="..." ]Resposta curta[/geo_ai_faq]
     * Formatação (itálico, negrito, etc.) é removida para evitar quebra do shortcode.
     */
    public function render_ai_faq( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'question' => '',
            'answer'   => '',
        ), $atts, 'geo_ai_faq' );

        // Remove toda formatação (HTML) do texto para evitar erro ao colar texto formatado
        $question = trim( wp_strip_all_tags( $atts['question'] ) );
        $answer_raw = trim( $atts['answer'] ? $atts['answer'] : $content );
        
        // Separa primeira camada do restante
        $layers = $this->split_answer_layers( $answer_raw );
        
        // Primeira camada: sempre texto (esc_html). Resto: preserva HTML (listas, etc.) quando disponível
        $first_layer = $this->process_internal_links( esc_html( $layers['first_layer'] ) );
        $rest_raw = isset( $layers['rest_offset'] ) && $layers['rest_offset'] < strlen( $answer_raw )
            ? trim( substr( $answer_raw, $layers['rest_offset'] ) )
            : $layers['rest'];
        // Decodifica entidades HTML para que listas (<ul>/<li>) escapadas no editor sejam renderizadas
        if ( $rest_raw !== '' ) {
            $rest_raw = html_entity_decode( $rest_raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }
        $rest_layer = ! empty( $rest_raw ) ? $this->process_internal_links( wp_kses_post( $rest_raw ) ) : '';

        $answer_html = '<span class="geo-faq-first-layer">' . $first_layer . '</span>';
        if ( ! empty( $rest_layer ) ) {
            $answer_html .= ' <span class="geo-faq-rest-layer">' . $rest_layer . '</span>';
        }

        return '<div class="geo-ai-faq-item" data-is-geo-faq="true">'
             . '<h3 class="geo-ai-faq-question">' . esc_html( $question ) . '</h3>'
             . '<div class="geo-ai-faq-answer">' . $answer_html . '</div>'
             . '</div>';
    }

    /**
     * Renderiza recursivamente os blocos geo-optimizer/ai-faq de uma lista de blocos.
     */
    private function render_faq_blocks( $blocks ) {
        $html = '';
        foreach ( $blocks as $block ) {
            if ( isset( $block['blockName'] ) && 'geo-optimizer/ai-faq' === $block['blockName'] ) {
                $html .= render_block( $block );
            }
            if ( ! empty( $block['innerBlocks'] ) ) {
                $html .= $this->render_faq_blocks( $block['innerBlocks'] );
            }
        }
        return $html;
    }

    /**
     * Exibe as FAQs da página/post no HTML (para quando o conteúdo principal está oculto).
     * Uso: [geo_faq_display] ou [geo_faq_display post_id="123"]
     * Coloque em Woody Snippets, ACF, widget ou qualquer área que aceite shortcodes.
     */
    public function render_faq_display( $atts ) {
        $atts = shortcode_atts( array( 'post_id' => 0 ), $atts, 'geo_faq_display' );
        $post_id = (int) $atts['post_id'];
        if ( ! $post_id ) {
            global $post;
            $post_id = $post ? (int) $post->ID : 0;
        }
        if ( ! $post_id ) {
            return '';
        }

        $content = get_post_field( 'post_content', $post_id );
        if ( empty( $content ) ) {
            return '';
        }

        $output = '';
        if ( preg_match_all( '/\[geo_ai_faq\b([^\]]*)\](?:([\s\S]*?)\[\/geo_ai_faq\])?/i', $content, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $m ) {
                $shortcode = '[geo_ai_faq' . $m[1] . ']';
                if ( ! empty( $m[2] ) ) {
                    $shortcode .= $m[2] . '[/geo_ai_faq]';
                }
                $output .= do_shortcode( $shortcode );
            }
        }

        // Blocos Gutenberg geo-optimizer/ai-faq (inclui blocos aninhados)
        if ( function_exists( 'parse_blocks' ) && false !== strpos( $content, 'wp:geo-optimizer/ai-faq' ) ) {
            $output .= $this->render_faq_blocks( parse_blocks( $content ) );
        }

        if ( empty( $output ) ) {
            return '';
        }
        return '<div class="geo-faq-display-wrapper" id="geo-faqpage" itemscope itemtype="https://schema.org/FAQPage">' . $output . '</div>';
    }

    /**
     * GEO Citation
     * Usage: [geo_citation]Texto de citação[/geo_citation] or [geo_citation text="..."]
     */
    public function render_citation( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'text'  => '',
            'title' => __( 'Cite este conteúdo:', 'geo-optimizer' ), // title="" esconde o título.
        ), $atts, 'geo_citation' );

        $text  = $atts['text'] ? $atts['text'] : $content;
        $text  = wp_kses_post( $text );
        $title = trim( $atts['title'] );

        return '<div class="geo-citation-box" data-geo-citation="' . esc_attr( wp_strip_all_tags( $text ) ) . '">'
             . ( '' !== $title ? '<small class="geo-citation-label">' . esc_html( $title ) . '</small>' : '' )
             . '<p class="geo-citation-text">' . $text . '</p>'
             . '</div>';
    }

    /**
     * GEO Sources (accepts a simple attribute or nested geo_source shortcodes)
     * Usage:
     * [geo_sources sources="Wikipedia|https://wikipedia.org,Another|https://..."]
     * or
     * [geo_sources]
     * [geo_source name="Wikipedia" url="https://wikipedia.org"]
     * [geo_source name="Another" url="..."]
     * [/geo_sources]
     */
    public function render_sources( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'sources' => '',
            'title'   => __( 'Referências e Fontes Consultadas:', 'geo-optimizer' ), // title="" esconde o título.
        ), $atts, 'geo_sources' );

        $title_html = '' !== trim( $atts['title'] ) ? '<h4 class="geo-sources-title">' . esc_html( trim( $atts['title'] ) ) . '</h4>' : '';

        $items = array();

        // Parse attribute format: Name|url,Name2|url2
        if ( ! empty( $atts['sources'] ) ) {
            $pairs = explode( ',', $atts['sources'] );
            foreach ( $pairs as $pair ) {
                $parts = explode( '|', $pair );
                $name = isset( $parts[0] ) ? trim( $parts[0] ) : '';
                $url = isset( $parts[1] ) ? trim( $parts[1] ) : '';
                if ( $name ) {
                    $items[] = array( 'name' => wp_kses_post( $name ), 'url' => esc_url_raw( $url ) );
                }
            }
        }

        // Parse nested shortcodes like [geo_source name="X" url="Y"]
        if ( ! empty( $content ) ) {
            // do_shortcode on content will replace [geo_source] with <li>...</li>
            $nested = do_shortcode( $content );
            // If nested returned list items, just return wrapper and include the nested output
            if ( strpos( $nested, '<li' ) !== false ) {
                return '<div class="geo-sources-box">'
                     . $title_html
                     . '<ul class="geo-sources-list">' . $nested . '</ul>'
                     . '</div>';
            }
        }

        // Build list from items (if any)
        if ( ! empty( $items ) ) {
            $lis = '';
            foreach ( $items as $it ) {
                $lis .= '<li data-is-geo-source="true" data-source-url="' . esc_attr( $it['url'] ) . '"><a href="' . esc_url( $it['url'] ) . '" target="_blank" rel="nofollow noopener">' . esc_html( $it['name'] ) . '</a></li>';
            }

            return '<div class="geo-sources-box">'
                 . $title_html
                 . '<ul class="geo-sources-list">' . $lis . '</ul>'
                 . '</div>';
        }

        // Fallback: empty
        return '';
    }

    /**
     * Child shortcode to be used inside geo_sources
     * [geo_source name="Wikipedia" url="https://..."]
     */
    public function render_source_item( $atts ) {
        $atts = shortcode_atts( array(
            'name' => '',
            'url'  => '',
        ), $atts, 'geo_source' );

        if ( empty( $atts['name'] ) ) {
            return '';
        }

        $name = wp_kses_post( $atts['name'] );
        $url = esc_url( $atts['url'] );

        return '<li data-is-geo-source="true" data-source-url="' . esc_attr( $url ) . '"><a href="' . esc_url( $url ) . '" target="_blank" rel="nofollow noopener">' . esc_html( $name ) . '</a></li>';
    }

    /**
     * GEO Comparison Table
     * Usage:
     * [geo_comparison head1="Recurso" head2="Produto A" head3="Produto B" rows="Preço:$:$;Performance:Alta:Média"]
     * rows format: Feature:val1:val2;Feature2:val1:val2
     */
    public function render_comparison( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'head1' => 'Recurso',
            'head2' => 'Produto A',
            'head3' => 'Produto B',
            'rows'  => '',
        ), $atts, 'geo_comparison' );

        $head1 = esc_html( $atts['head1'] );
        $head2 = esc_html( $atts['head2'] );
        $head3 = esc_html( $atts['head3'] );

        $rows = array();
        if ( ! empty( $atts['rows'] ) ) {
            $pairs = explode( ';', $atts['rows'] );
            foreach ( $pairs as $pair ) {
                $parts = explode( ':', $pair );
                if ( count( $parts ) >= 3 ) {
                    $rows[] = array(
                        'feature' => wp_kses_post( $parts[0] ),
                        'val1'    => wp_kses_post( $parts[1] ),
                        'val2'    => wp_kses_post( $parts[2] ),
                    );
                }
            }
        }

        // If content contains table-like markup, return as-is (allow users to paste HTML table)
        if ( ! empty( $content ) ) {
            return '<div class="geo-comparison-table-wrapper">' . do_shortcode( $content ) . '</div>';
        }

        // Build table from rows
        $thead = '<thead><tr><th>' . $head1 . '</th>'
               . '<th>' . $head2 . '</th>'
               . '<th>' . $head3 . '</th></tr></thead>';

        $tbody = '<tbody>';
        foreach ( $rows as $r ) {
            $tbody .= '<tr>'
                   . '<td>' . $r['feature'] . '</td>'
                   . '<td>' . $r['val1'] . '</td>'
                   . '<td>' . $r['val2'] . '</td>'
                   . '</tr>';
        }
        $tbody .= '</tbody>';

        return '<div class="geo-comparison-table-wrapper"><table class="geo-comparison-table">' . $thead . $tbody . '</table></div>';
    }

}

