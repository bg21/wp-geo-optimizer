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
            'editor_script' => 'geo-optimizer-blocks',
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
