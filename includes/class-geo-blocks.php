<?php
/**
 * Gerencia o registro de blocos customizados do Gutenberg.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Blocks {

    public function __construct() {
        add_action( 'init', array( $this, 'register_blocks' ) );
    }

    /**
     * Registra o bloco AI-Driven FAQ
     */
    public function register_blocks() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        wp_register_script(
            'geo-optimizer-blocks',
            plugins_url( 'assets/js/blocks.js', dirname( __DIR__ ) . '/geo-optimizer.php' ),
            array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n' ),
            '0.1.1',
            true
        );

        register_block_type( 'geo-optimizer/ai-faq', array(
            'editor_script'   => 'geo-optimizer-blocks',
            'render_callback' => array( $this, 'render_ai_faq' ),
        ) );

        register_block_type( 'geo-optimizer/summary', array(
            'editor_script'   => 'geo-optimizer-blocks',
            'render_callback' => array( $this, 'render_summary' ),
        ) );

        register_block_type( 'geo-optimizer/comparison', array(
            'editor_script'   => 'geo-optimizer-blocks',
            'render_callback' => array( $this, 'render_comparison' ),
        ) );

        register_block_type( 'geo-optimizer/citation', array(
            'editor_script'   => 'geo-optimizer-blocks',
            'render_callback' => array( $this, 'render_citation' ),
        ) );

        register_block_type( 'geo-optimizer/sources', array(
            'editor_script'   => 'geo-optimizer-blocks',
            'render_callback' => array( $this, 'render_sources' ),
        ) );
    }
 
    /**
     * Render callbacks (PHP) — keep output parity with shortcodes.
     */
    public function render_summary( $attributes, $content = '' ) {
        $summary = '';
        if ( isset( $attributes['summary'] ) && $attributes['summary'] ) {
            $summary = $attributes['summary'];
        } else {
            $summary = $content;
        }
        $summary = wp_kses_post( $summary );

        return '<div class="geo-summary-box" style="border:1px solid #eee;padding:20px;border-radius:8px;background:#fff;margin:20px 0">'
             . '<strong class="geo-summary-title">Resumo Executivo (TL;DR):</strong>'
             . '<div class="geo-summary-text">' . $summary . '</div>'
             . '</div>';
    }

    public function render_ai_faq( $attributes, $content = '' ) {
        $question = isset( $attributes['question'] ) ? $attributes['question'] : '';
        $answer = isset( $attributes['answer'] ) && $attributes['answer'] ? $attributes['answer'] : $content;

        $question = wp_kses_post( $question );
        $answer = wp_kses_post( $answer );

        return '<div class="geo-ai-faq-item" data-is-geo-faq="true">'
             . '<h4 class="geo-ai-faq-question">' . $question . '</h4>'
             . '<p class="geo-ai-faq-answer">' . $answer . '</p>'
             . '</div>';
    }

    public function render_citation( $attributes, $content = '' ) {
        $text = isset( $attributes['citationText'] ) && $attributes['citationText'] ? $attributes['citationText'] : $content;
        // blocks.js uses attribute 'citationText'
        if ( empty( $text ) && isset( $attributes['text'] ) ) {
            $text = $attributes['text'];
        }
        $text = wp_kses_post( $text );

        return '<div class="geo-citation-box" data-geo-citation="' . esc_attr( wp_strip_all_tags( $text ) ) . '" style="border:1px solid #e2e8f0;padding:15px;border-radius:6px;background:#f8fafc;margin:20px 0">'
             . '<small style="display:block;text-transform:uppercase;color:#64748b;font-weight:bold;margin-bottom:5px">Cite este conteúdo:</small>'
             . '<p class="geo-citation-text" style="margin:0;font-style:italic;color:#1e293b">' . $text . '</p>'
             . '</div>';
    }

    public function render_sources( $attributes, $content = '' ) {
        $sources = array();
        if ( isset( $attributes['sources'] ) && is_array( $attributes['sources'] ) ) {
            $sources = $attributes['sources'];
        }

        // If content contains nested shortcodes (unlikely in block), process it.
        if ( ! empty( $content ) ) {
            $nested = do_shortcode( $content );
            if ( strpos( $nested, '<li' ) !== false ) {
                return '<div class="geo-sources-box" style="border-top:2px solid #eee;margin-top:30px;padding-top:15px">'
                     . '<h4>Referências e Fontes Consultadas:</h4>'
                     . '<ul class="geo-sources-list" style="list-style:square;margin-left:20px">' . $nested . '</ul>'
                     . '</div>';
            }
        }

        if ( empty( $sources ) ) {
            return '';
        }

        $lis = '';
        foreach ( $sources as $s ) {
            $name = isset( $s['name'] ) ? wp_kses_post( $s['name'] ) : '';
            $url = isset( $s['url'] ) ? esc_url( $s['url'] ) : '';
            if ( $name ) {
                $lis .= '<li data-is-geo-source="true" data-source-url="' . esc_attr( $url ) . '"><a href="' . esc_url( $url ) . '" target="_blank" rel="nofollow noopener">' . esc_html( $name ) . '</a></li>';
            }
        }

        return '<div class="geo-sources-box" style="border-top:2px solid #eee;margin-top:30px;padding-top:15px">'
             . '<h4>Referências e Fontes Consultadas:</h4>'
             . '<ul class="geo-sources-list" style="list-style:square;margin-left:20px">' . $lis . '</ul>'
             . '</div>';
    }

    public function render_comparison( $attributes, $content = '' ) {
        $head1 = isset( $attributes['head1'] ) ? esc_html( $attributes['head1'] ) : esc_html__( 'Recurso', 'geo-optimizer' );
        $head2 = isset( $attributes['head2'] ) ? esc_html( $attributes['head2'] ) : esc_html__( 'Produto A', 'geo-optimizer' );
        $head3 = isset( $attributes['head3'] ) ? esc_html( $attributes['head3'] ) : esc_html__( 'Produto B', 'geo-optimizer' );

        $rows = array();
        if ( isset( $attributes['rows'] ) && is_array( $attributes['rows'] ) ) {
            $rows = $attributes['rows'];
        }

        // If content includes an HTML table, return as-is
        if ( ! empty( $content ) ) {
            return '<div class="geo-comparison-table-wrapper">' . do_shortcode( $content ) . '</div>';
        }

        $thead = '<thead><tr><th style="border:1px solid #ddd;padding:12px;background:#f9f9f9;text-align:left">' . $head1 . '</th>'
               . '<th style="border:1px solid #ddd;padding:12px;background:#f9f9f9;text-align:left">' . $head2 . '</th>'
               . '<th style="border:1px solid #ddd;padding:12px;background:#f9f9f9;text-align:left">' . $head3 . '</th></tr></thead>';

        $tbody = '<tbody>';
        foreach ( $rows as $r ) {
            $feature = isset( $r['feature'] ) ? wp_kses_post( $r['feature'] ) : '';
            $val1 = isset( $r['val1'] ) ? wp_kses_post( $r['val1'] ) : '';
            $val2 = isset( $r['val2'] ) ? wp_kses_post( $r['val2'] ) : '';
            $tbody .= '<tr>'
                   . '<td style="border:1px solid #ddd;padding:12px">' . $feature . '</td>'
                   . '<td style="border:1px solid #ddd;padding:12px">' . $val1 . '</td>'
                   . '<td style="border:1px solid #ddd;padding:12px">' . $val2 . '</td>'
                   . '</tr>';
        }
        $tbody .= '</tbody>';

        return '<div class="geo-comparison-table-wrapper"><table class="geo-comparison-table" style="width:100%;border-collapse:collapse;margin:20px 0">' . $thead . $tbody . '</table></div>';
    }
}
