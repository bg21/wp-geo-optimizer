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
        add_action( 'init', array( $this, 'register_shortcodes' ) );

        // Garantir que shortcodes sejam processados em conteúdo, trechos e widgets
        // Prioridade 11 para executar após filtros que possam escapar o conteúdo.
        add_filter( 'the_content', 'do_shortcode', 11 );
        add_filter( 'the_excerpt', 'do_shortcode' );
        add_filter( 'widget_text', 'do_shortcode' );
        add_filter( 'widget_text_content', 'do_shortcode' );
    }

    public function register_shortcodes() {
        add_shortcode( 'geo_summary', array( $this, 'render_summary' ) );
        add_shortcode( 'geo_ai_faq', array( $this, 'render_ai_faq' ) );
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
        ), $atts, 'geo_summary' );

        $summary = $atts['summary'] ? $atts['summary'] : $content;
        $summary = wp_kses_post( $summary );

        return '<div class="geo-summary-box" style="border:1px solid #eee;padding:20px;border-radius:8px;background:#fff;margin:20px 0">'
             . '<strong class="geo-summary-title">Resumo Executivo (TL;DR):</strong>'
             . '<div class="geo-summary-text">' . $summary . '</div>'
             . '</div>';
    }

    /**
     * AI-Driven FAQ
     * Usage: [geo_ai_faq question="Pergunta" answer="Resposta curta"]
     * or [geo_ai_faq question="..." ]Resposta curta[/geo_ai_faq]
     */
    public function render_ai_faq( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'question' => '',
            'answer'   => '',
        ), $atts, 'geo_ai_faq' );

        $question = wp_kses_post( $atts['question'] );
        $answer = $atts['answer'] ? $atts['answer'] : $content;
        $answer = wp_kses_post( $answer );

        return '<div class="geo-ai-faq-item" data-is-geo-faq="true">'
             . '<h4 class="geo-ai-faq-question">' . $question . '</h4>'
             . '<p class="geo-ai-faq-answer">' . $answer . '</p>'
             . '</div>';
    }

    /**
     * GEO Citation
     * Usage: [geo_citation]Texto de citação[/geo_citation] or [geo_citation text="..."]
     */
    public function render_citation( $atts, $content = '' ) {
        $atts = shortcode_atts( array(
            'text' => '',
        ), $atts, 'geo_citation' );

        $text = $atts['text'] ? $atts['text'] : $content;
        $text = wp_kses_post( $text );

        return '<div class="geo-citation-box" data-geo-citation="' . esc_attr( wp_strip_all_tags( $text ) ) . '" style="border:1px solid #e2e8f0;padding:15px;border-radius:6px;background:#f8fafc;margin:20px 0">'
             . '<small style="display:block;text-transform:uppercase;color:#64748b;font-weight:bold;margin-bottom:5px">Cite este conteúdo:</small>'
             . '<p class="geo-citation-text" style="margin:0;font-style:italic;color:#1e293b">' . $text . '</p>'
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
        ), $atts, 'geo_sources' );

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
                return '<div class="geo-sources-box" style="border-top:2px solid #eee;margin-top:30px;padding-top:15px">'
                     . '<h4>Referências e Fontes Consultadas:</h4>'
                     . '<ul class="geo-sources-list" style="list-style:square;margin-left:20px">' . $nested . '</ul>'
                     . '</div>';
            }
        }

        // Build list from items (if any)
        if ( ! empty( $items ) ) {
            $lis = '';
            foreach ( $items as $it ) {
                $lis .= '<li data-is-geo-source="true" data-source-url="' . esc_attr( $it['url'] ) . '"><a href="' . esc_url( $it['url'] ) . '" target="_blank" rel="nofollow noopener">' . esc_html( $it['name'] ) . '</a></li>';
            }

            return '<div class="geo-sources-box" style="border-top:2px solid #eee;margin-top:30px;padding-top:15px">'
                 . '<h4>Referências e Fontes Consultadas:</h4>'
                 . '<ul class="geo-sources-list" style="list-style:square;margin-left:20px">' . $lis . '</ul>'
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
        $thead = '<thead><tr><th style="border:1px solid #ddd;padding:12px;background:#f9f9f9;text-align:left">' . $head1 . '</th>'
               . '<th style="border:1px solid #ddd;padding:12px;background:#f9f9f9;text-align:left">' . $head2 . '</th>'
               . '<th style="border:1px solid #ddd;padding:12px;background:#f9f9f9;text-align:left">' . $head3 . '</th></tr></thead>';

        $tbody = '<tbody>';
        foreach ( $rows as $r ) {
            $tbody .= '<tr>'
                   . '<td style="border:1px solid #ddd;padding:12px">' . $r['feature'] . '</td>'
                   . '<td style="border:1px solid #ddd;padding:12px">' . $r['val1'] . '</td>'
                   . '<td style="border:1px solid #ddd;padding:12px">' . $r['val2'] . '</td>'
                   . '</tr>';
        }
        $tbody .= '</tbody>';

        return '<div class="geo-comparison-table-wrapper"><table class="geo-comparison-table" style="width:100%;border-collapse:collapse;margin:20px 0">' . $thead . $tbody . '</table></div>';
    }

}

