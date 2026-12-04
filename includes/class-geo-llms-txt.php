<?php
/**
 * Gera /llms.txt e /llms-full.txt dinamicamente (padrão emergente para LLMs).
 *
 * - Inclui todos os tipos de conteúdo públicos (posts, páginas e CPTs como Cases).
 * - Multilíngue: /llms.txt (idioma padrão), /en/llms.txt, /pt/llms.txt etc.
 *   O índice do idioma padrão lista os arquivos dos demais idiomas.
 * - Saída em texto puro (sem escapar HTML).
 *
 * @version 2.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_LLMS_Txt {

    const RULES_VERSION = '2.1.0';

    public function __construct() {
        add_action( 'init', array( $this, 'add_rewrite_rules' ) );
        add_action( 'init', array( $this, 'maybe_flush_rules' ), 99 );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_llms_txt_request' ), 1 );
        add_action( 'save_post', array( $this, 'purge_cache' ) );
        add_action( 'deleted_post', array( $this, 'purge_cache' ) );

        register_activation_hook( GEO_OPTIMIZER_FILE, array( $this, 'flush_rules' ) );

        add_action( 'admin_notices', array( $this, 'maybe_warn_conflict' ) );
    }

    /**
     * Um llms.txt físico na raiz (por exemplo, o gerado pelo Yoast SEO) é servido
     * pelo servidor antes do WordPress, então o llms.txt dinâmico deste plugin
     * não chega a ser executado.
     */
    public function maybe_warn_conflict() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'toplevel_page_geo-optimizer' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $yoast      = get_option( 'wpseo' );
        $yoast_on   = is_array( $yoast ) && ! empty( $yoast['enable_llms_txt'] );
        $file_exists = file_exists( ABSPATH . 'llms.txt' ) || file_exists( ABSPATH . 'llms-full.txt' );

        if ( ! $yoast_on && ! $file_exists ) {
            return;
        }

        echo '<div class="notice notice-warning"><p><strong>GEO Optimizer:</strong> ';
        if ( $yoast_on ) {
            esc_html_e( 'O llms.txt do Yoast SEO está ligado e grava um arquivo físico na raiz do site, que substitui o llms.txt deste plugin (com Cases e idiomas). Desligue em Yoast SEO > Configurações > Funcionalidades do site > Ferramentas de IA > llms.txt e apague o arquivo llms.txt da raiz.', 'geo-optimizer' );
        } else {
            esc_html_e( 'Existe um arquivo llms.txt físico na raiz do site. Enquanto ele existir, o servidor o entrega no lugar do llms.txt dinâmico deste plugin. Apague o arquivo para usar o do GEO Optimizer.', 'geo-optimizer' );
        }
        echo '</p></div>';
    }

    public function add_rewrite_rules() {
        $lang = '([a-z]{2,3}(?:-[A-Za-z]{2,4})?)';
        add_rewrite_rule( '^llms\.txt$', 'index.php?geo_llms_txt=1', 'top' );
        add_rewrite_rule( '^llms-full\.txt$', 'index.php?geo_llms_full=1', 'top' );
        add_rewrite_rule( '^' . $lang . '/llms\.txt$', 'index.php?geo_llms_txt=1&geo_llms_lang=$matches[1]', 'top' );
        add_rewrite_rule( '^' . $lang . '/llms-full\.txt$', 'index.php?geo_llms_full=1&geo_llms_lang=$matches[1]', 'top' );
    }

    /**
     * Regrava as regras uma vez quando a versão das regras muda
     * (cobre atualização do plugin sem reativação).
     */
    public function maybe_flush_rules() {
        if ( get_option( 'geo_llms_rules_version' ) !== self::RULES_VERSION ) {
            flush_rewrite_rules( false );
            update_option( 'geo_llms_rules_version', self::RULES_VERSION, false );
        }
    }

    public function add_query_vars( $vars ) {
        $vars[] = 'geo_llms_txt';
        $vars[] = 'geo_llms_full';
        $vars[] = 'geo_llms_lang';
        return $vars;
    }

    public function flush_rules() {
        $this->add_rewrite_rules();
        flush_rewrite_rules();
        update_option( 'geo_llms_rules_version', self::RULES_VERSION, false );
    }

    public function purge_cache() {
        foreach ( array_keys( GEO_Lang::languages() ) as $slug ) {
            delete_transient( 'geo_llms_txt_' . $slug );
            delete_transient( 'geo_llms_full_' . $slug );
        }
    }

    /**
     * Tipos de conteúdo incluídos. Filtrável: geo_optimizer_llms_post_types.
     */
    private function post_types() {
        $types = get_post_types( array( 'public' => true ), 'names' );
        unset( $types['attachment'] );
        return array_values( apply_filters( 'geo_optimizer_llms_post_types', $types ) );
    }

    public function handle_llms_txt_request() {
        $is_index = (bool) get_query_var( 'geo_llms_txt' );
        $is_full  = (bool) get_query_var( 'geo_llms_full' );
        if ( ! $is_index && ! $is_full ) {
            return;
        }

        $langs = GEO_Lang::languages();
        $slug  = (string) get_query_var( 'geo_llms_lang' );
        if ( '' === $slug ) {
            $slug = GEO_Lang::default_slug();
        } elseif ( ! isset( $langs[ $slug ] ) ) {
            global $wp_query;
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();
            return;
        }

        $key  = ( $is_full ? 'geo_llms_full_' : 'geo_llms_txt_' ) . $slug;
        $body = get_transient( $key );
        if ( false === $body ) {
            $body = GEO_Lang::with_language( $slug, function () use ( $is_full, $slug ) {
                return $is_full ? $this->build_full( $slug ) : $this->build_index( $slug );
            } );
            set_transient( $key, $body, HOUR_IN_SECONDS );
        }

        status_header( 200 );
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'X-Robots-Tag: noindex' );
        echo $body; // Texto puro (text/plain): não é HTML.
        exit;
    }

    private function text( $value ) {
        $value = wp_strip_all_tags( (string) $value );
        $value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return trim( preg_replace( '/\s+/', ' ', $value ) );
    }

    /**
     * Remove tags HTML separando o texto de blocos vizinhos com espaço
     * (evita "TL;DR):A FOME" e "FOME?Uma agência").
     */
    private function spaced_text( $html ) {
        $html = preg_replace( '/<!--.*?-->/s', ' ', (string) $html );
        $html = preg_replace( '/<[^>]+>/', ' ', $html );
        return $this->text( $html );
    }

    private function query( $slug, $limit ) {
        $args = array(
            'post_type'           => $this->post_types(),
            'post_status'         => 'publish',
            'posts_per_page'      => $limit,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'no_found_rows'       => true,
            'has_password'        => false,
            'ignore_sticky_posts' => true,
        );
        return new WP_Query( array_merge( $args, GEO_Lang::query_args( $slug ) ) );
    }

    private function build_index( $slug ) {
        $langs = GEO_Lang::languages();
        $base  = untrailingslashit( GEO_Lang::home_url_for( $slug ) );
        $limit = (int) apply_filters( 'geo_optimizer_llms_index_limit', 100 );

        $out  = '# ' . $this->text( get_bloginfo( 'name' ) ) . "\n\n";
        $desc = $this->text( get_bloginfo( 'description' ) );
        if ( '' !== $desc ) {
            $out .= '> ' . $desc . "\n\n";
        }

        $out .= "## Site Information\n\n";
        $out .= '- **URL:** ' . esc_url_raw( GEO_Lang::home_url_for( $slug ) ) . "\n";
        $out .= '- **Language:** ' . GEO_Lang::bcp47( $slug ) . "\n";
        $out .= '- **Full Content Export:** ' . esc_url_raw( $this->file_url( $slug, 'llms-full.txt' ) ) . "\n";
        if ( count( $langs ) > 1 ) {
            $out .= "\n## Other Languages\n\n";
            foreach ( $langs as $other => $info ) {
                if ( $other === $slug ) {
                    continue;
                }
                $out .= '- [' . GEO_Lang::bcp47( $other ) . '](' . esc_url_raw( $this->file_url( $other, 'llms.txt' ) ) . ")\n";
            }
        }

        $out  .= "\n## Essential Content\n\n";
        $query = $this->query( $slug, $limit );
        if ( $query->have_posts() ) {
            foreach ( $query->posts as $p ) {
                $excerpt = has_excerpt( $p ) ? $p->post_excerpt : wp_trim_words( $this->spaced_text( strip_shortcodes( $p->post_content ) ), 30 );
                $out    .= '- [' . $this->text( get_the_title( $p ) ) . '](' . esc_url_raw( get_permalink( $p ) ) . ')';
                $excerpt = $this->text( $excerpt );
                $out    .= '' !== $excerpt ? ': ' . $excerpt . "\n" : "\n";
            }
        } else {
            $out .= "No content found.\n";
        }

        $out .= "\n---\nGenerated by GEO Optimizer v" . GEO_Optimizer::VERSION . ' - ' . gmdate( 'Y-m-d H:i:s' ) . " UTC\n";
        return $out;
    }

    private function build_full( $slug ) {
        $limit = (int) apply_filters( 'geo_optimizer_llms_full_limit', 50 );

        $out  = "# Full Content Export for LLMs\n";
        $out .= 'Site: ' . $this->text( get_bloginfo( 'name' ) ) . "\n";
        $out .= 'Language: ' . GEO_Lang::bcp47( $slug ) . "\n";
        $out .= 'Date: ' . gmdate( 'Y-m-d' ) . "\n";
        $out .= "========================================\n\n";

        $query = $this->query( $slug, $limit );
        foreach ( $query->posts as $p ) {
            $author  = get_the_author_meta( 'display_name', $p->post_author );
            $content = apply_filters( 'the_content', $p->post_content );
            $md      = GEO_Markdown_Converter::convert( $content );
            $md      = html_entity_decode( wp_strip_all_tags( $md ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

            $out .= '## TITLE: ' . $this->text( get_the_title( $p ) ) . "\n";
            $out .= 'URL: ' . esc_url_raw( get_permalink( $p ) ) . "\n";
            $out .= 'TYPE: ' . $p->post_type . "\n";
            $out .= 'AUTHOR: ' . $this->text( $author ) . "\n";
            $out .= 'UPDATED: ' . get_post_modified_time( 'Y-m-d', true, $p ) . "\n";
            $out .= "CONTENT:\n----------------------------------------\n";
            $out .= trim( $md ) . "\n";
            $out .= "----------------------------------------\n\n";
        }

        $out .= "\n---\nEnd of Export\n";
        return $out;
    }

    private function file_url( $slug, $file ) {
        if ( $slug === GEO_Lang::default_slug() ) {
            return home_url( '/' . $file );
        }
        return home_url( '/' . $slug . '/' . $file );
    }
}
