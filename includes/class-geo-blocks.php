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
     * Renderiza o bloco FAQ com processamento de links internos
     */
    public function render_faq_block( $attributes, $content ) {
        if ( empty( $attributes['question'] ) || empty( $attributes['answer'] ) ) {
            return '';
        }

        $shortcodes = new GEO_Shortcodes();

        $question = wp_strip_all_tags( $attributes['question'] );
        $answer_raw = wp_strip_all_tags( $attributes['answer'] );
        
        // Separa primeira camada do restante
        $layers = $shortcodes->split_answer_layers( $answer_raw );
        
        // Processa links internos
        $first_layer = $shortcodes->process_internal_links( esc_html( $layers['first_layer'] ) );
        $rest_layer = ! empty( $layers['rest'] ) ? $shortcodes->process_internal_links( wp_kses_post( $layers['rest'] ) ) : '';

        $answer_html = '<span class="geo-faq-first-layer">' . $first_layer . '</span>';
        if ( ! empty( $rest_layer ) ) {
            $answer_html .= ' <span class="geo-faq-rest-layer">' . $rest_layer . '</span>';
        }

        return '<div class="geo-ai-faq-item" data-is-geo-faq="true">'
             . '<h3 class="geo-ai-faq-question">' . esc_html( $question ) . '</h3>'
             . '<p class="geo-ai-faq-answer">' . $answer_html . '</p>'
             . '</div>';
    }

    /**
     * Registra o bloco AI-Driven FAQ
     */
    public function register_blocks() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        $plugin_dir = plugin_dir_path( dirname( __FILE__ ) );
        $plugin_url = plugin_dir_url( dirname( __FILE__ ) );
        
        wp_register_script(
            'geo-optimizer-blocks',
            $plugin_url . 'assets/js/blocks.js',
            array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n' ),
            filemtime( $plugin_dir . 'assets/js/blocks.js' ),
            true
        );

        register_block_type( 'geo-optimizer/ai-faq', array(
            'editor_script' => 'geo-optimizer-blocks',
            'render_callback' => array( $this, 'render_faq_block' ),
        ) );

        register_block_type( 'geo-optimizer/summary', array(
            'editor_script' => 'geo-optimizer-blocks',
        ) );

        register_block_type( 'geo-optimizer/comparison', array(
            'editor_script' => 'geo-optimizer-blocks',
        ) );

        register_block_type( 'geo-optimizer/citation', array(
            'editor_script' => 'geo-optimizer-blocks',
        ) );

        register_block_type( 'geo-optimizer/sources', array(
            'editor_script' => 'geo-optimizer-blocks',
        ) );
    }
}
