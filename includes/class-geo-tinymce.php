<?php
/**
 * Integração TinyMCE: botão para inserir shortcodes do GEO Optimizer no Classic Editor.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Tinymce {

    public function __construct() {
        // Registrar via admin_enqueue_scripts para garantir ordem correta
        add_action( 'admin_enqueue_scripts', array( $this, 'maybe_register_button' ) );
    }

    public function maybe_register_button( $hook ) {
        // Apenas no editor de posts/páginas
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        // Usuário deve ter permissão e o editor rich (TinyMCE) ativo
        if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
            return;
        }
        if ( ! get_user_option( 'rich_editing' ) ) {
            return;
        }

        // Registrar o plugin e os botões (também na segunda linha caso necessário)
        add_filter( 'mce_external_plugins', array( $this, 'add_tinymce_plugin' ) );
        add_filter( 'mce_buttons', array( $this, 'register_tinymce_button' ) );
        add_filter( 'mce_buttons_2', array( $this, 'register_tinymce_button_2' ) );

        // Enfileirar explicitamente o script do plugin TinyMCE para garantir que
        // o arquivo esteja disponível na página (evita problemas de ordem de execução).
        if ( file_exists( GEO_OPTIMIZER_PATH . 'assets/js/tinymce-geo.js' ) ) {
            wp_enqueue_script(
                'geo-optimizer-tinymce',
                plugins_url( 'assets/js/tinymce-geo.js', GEO_OPTIMIZER_PATH . 'geo-optimizer.php' ),
                array( 'wp-tinymce' ),
                filemtime( GEO_OPTIMIZER_PATH . 'assets/js/tinymce-geo.js' ),
                true
            );
        }
    }

    public function add_tinymce_plugin( $plugin_array ) {
        $plugin_array['geo_optimizer'] = plugins_url( 'assets/js/tinymce-geo.js', GEO_OPTIMIZER_PATH . 'geo-optimizer.php' );
        return $plugin_array;
    }

    public function register_tinymce_button( $buttons ) {
        // Adiciona no final
        array_push( $buttons, 'geo_optimizer' );
        return $buttons;
    }

    public function register_tinymce_button_2( $buttons ) {
        // Se já existir, não duplicar
        if ( in_array( 'geo_optimizer', $buttons, true ) ) {
            return $buttons;
        }
        array_push( $buttons, 'geo_optimizer' );
        return $buttons;
    }
}

