<?php
/**
 * IndexNow: avisa Bing, Yandex e demais buscadores participantes quando uma
 * URL é publicada, atualizada ou removida (https://www.indexnow.org/).
 *
 * Não afeta o Google, que não participa do IndexNow (use o sitemap para ele).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_IndexNow {

    const OPTION        = 'geo_indexnow';
    const LOG_OPTION    = 'geo_indexnow_log';
    const RULES_VERSION = '1';
    const LOG_LIMIT     = 50;
    const MAX_URLS      = 100;
    const ENDPOINTS     = array( 'https://api.indexnow.org/indexnow', 'https://www.bing.com/indexnow' );
    const RETRY_MINUTES = array( 5, 15, 60 );

    /** @var string[] URLs na fila desta requisição. */
    private $queue = array();

    /** @var string Chave a impor no próximo sanitize (usada ao regenerar). */
    private static $forced_key = '';

    public function __construct() {
        add_action( 'init', array( $this, 'add_rewrite_rule' ) );
        add_action( 'init', array( $this, 'maybe_flush_rules' ), 99 );
        add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'serve_key_file' ), 1 );

        add_action( 'transition_post_status', array( $this, 'on_status_change' ), 10, 3 );
        add_action( 'shutdown', array( $this, 'flush_queue' ) );
        add_action( 'geo_indexnow_retry', array( $this, 'retry' ), 10, 2 );

        add_action( 'admin_post_geo_indexnow_regen', array( $this, 'handle_regenerate' ) );
        add_action( 'admin_post_geo_indexnow_ping', array( $this, 'handle_manual_ping' ) );
        add_action( 'admin_post_geo_indexnow_clear', array( $this, 'handle_clear_log' ) );
    }

    /* ---------------------------------------------------------------------
     * Configuração
     * ------------------------------------------------------------------ */

    public static function settings() {
        $o = get_option( self::OPTION, array() );
        $o = is_array( $o ) ? $o : array();
        return array(
            'enabled' => ! empty( $o['enabled'] ) ? '1' : '0',
            'key'     => ( isset( $o['key'] ) && preg_match( '/^[a-f0-9]{32}$/', $o['key'] ) ) ? $o['key'] : '',
        );
    }

    public static function is_enabled() {
        $s = self::settings();
        return '1' === $s['enabled'] && '' !== $s['key'];
    }

    public static function new_key() {
        return bin2hex( random_bytes( 16 ) );
    }

    /**
     * sanitize_callback do register_setting. Sempre preserva a chave existente
     * (ou cria uma na primeira vez); o formulário só controla "enabled".
     */
    public static function sanitize_settings( $input ) {
        $current = self::settings();
        $key     = $current['key'] ? $current['key'] : self::new_key();
        if ( '' !== self::$forced_key ) {
            $key = self::$forced_key; // regeneração explícita
        }
        $enabled = ( is_array( $input ) && ! empty( $input['enabled'] ) ) ? '1' : '0';
        return array( 'enabled' => $enabled, 'key' => $key );
    }

    public static function key_url() {
        $s = self::settings();
        return $s['key'] ? home_url( '/' . $s['key'] . '.txt' ) : '';
    }

    /* ---------------------------------------------------------------------
     * Arquivo de chave: https://site/{chave}.txt
     * ------------------------------------------------------------------ */

    public function add_rewrite_rule() {
        add_rewrite_rule( '^([a-f0-9]{32})\.txt$', 'index.php?geo_indexnow_key=$matches[1]', 'top' );
    }

    public function add_query_vars( $vars ) {
        $vars[] = 'geo_indexnow_key';
        return $vars;
    }

    public function maybe_flush_rules() {
        if ( get_option( 'geo_indexnow_rules_version' ) !== self::RULES_VERSION ) {
            flush_rewrite_rules( false );
            update_option( 'geo_indexnow_rules_version', self::RULES_VERSION, false );
        }
    }

    public function serve_key_file() {
        $requested = get_query_var( 'geo_indexnow_key' );
        if ( '' === (string) $requested ) {
            return;
        }
        $s = self::settings();
        if ( '' === $s['key'] || ! hash_equals( $s['key'], (string) $requested ) ) {
            global $wp_query;
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();
            return;
        }
        status_header( 200 );
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'X-Robots-Tag: noindex' );
        echo $s['key']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chave validada (32 hex), texto puro.
        exit;
    }

    /* ---------------------------------------------------------------------
     * Gatilhos
     * ------------------------------------------------------------------ */

    public function on_status_change( $new_status, $old_status, $post ) {
        if ( ! self::is_enabled() || ! ( $post instanceof WP_Post ) ) {
            return;
        }
        if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
            return;
        }
        $type = get_post_type_object( $post->post_type );
        if ( ! $type || ! $type->public || 'attachment' === $post->post_type ) {
            return;
        }

        $published_now = ( 'publish' === $new_status );
        $was_published = ( 'publish' === $old_status );
        if ( ! $published_now && ! $was_published ) {
            return; // rascunho → rascunho etc.
        }
        if ( '' !== $post->post_password ) {
            return;
        }

        $url = get_permalink( $post );
        if ( $url ) {
            $this->enqueue( $url );
        }
    }

    private function enqueue( $url ) {
        $url = esc_url_raw( $url );
        if ( '' === $url || count( $this->queue ) >= self::MAX_URLS ) {
            return;
        }
        // Evita reenviar a mesma URL em salvamentos seguidos (REST + meta box).
        $lock = 'geo_indexnow_' . md5( $url );
        if ( get_transient( $lock ) ) {
            return;
        }
        set_transient( $lock, 1, MINUTE_IN_SECONDS );
        $this->queue[ $url ] = $url;
    }

    public function flush_queue() {
        if ( empty( $this->queue ) ) {
            return;
        }
        $urls        = array_values( $this->queue );
        $this->queue = array();

        // Responde ao navegador antes de falar com a rede, quando possível.
        if ( function_exists( 'fastcgi_finish_request' ) ) {
            fastcgi_finish_request();
        }
        $this->submit( $urls, 0 );
    }

    public function retry( $urls, $attempt ) {
        $this->submit( (array) $urls, (int) $attempt );
    }

    /* ---------------------------------------------------------------------
     * Envio
     * ------------------------------------------------------------------ */

    /**
     * Ambientes locais não são alcançáveis pelos buscadores: não envia.
     */
    public static function is_reachable_site() {
        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        if ( ! $host || false === strpos( $host, '.' ) ) {
            return false; // localhost, nomes de rede interna
        }
        if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
            return false;
        }
        return ! preg_match( '/\.(local|localhost|test|invalid|example|internal)$/i', $host );
    }

    private function submit( array $urls, $attempt ) {
        $s = self::settings();
        if ( ! self::is_enabled() || empty( $urls ) ) {
            return false;
        }
        if ( ! get_option( 'blog_public' ) ) {
            $this->log( $urls, 0, __( 'Ignorado: o site está marcado para desencorajar buscadores.', 'geo-optimizer' ) );
            return false;
        }
        if ( ! self::is_reachable_site() ) {
            $this->log( $urls, 0, __( 'Ignorado: o endereço do site não é público (ambiente local).', 'geo-optimizer' ) );
            return false;
        }

        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        $body = wp_json_encode( array(
            'host'        => $host,
            'key'         => $s['key'],
            'keyLocation' => self::key_url(),
            'urlList'     => array_values( array_slice( $urls, 0, self::MAX_URLS ) ),
        ) );

        $code = 0;
        $msg  = '';
        foreach ( self::ENDPOINTS as $endpoint ) {
            $response = wp_remote_post( $endpoint, array(
                'timeout' => 10,
                'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
                'body'    => $body,
            ) );
            if ( is_wp_error( $response ) ) {
                $code = 0;
                $msg  = $response->get_error_message();
                continue;
            }
            $code = (int) wp_remote_retrieve_response_code( $response );
            if ( in_array( $code, array( 200, 202 ), true ) ) {
                $this->log( $urls, $code, __( 'Enviado.', 'geo-optimizer' ) );
                return true;
            }
            $msg = self::explain( $code );
        }

        // Falha transitória: tenta de novo mais tarde.
        if ( ( 0 === $code || 429 === $code || $code >= 500 ) && isset( self::RETRY_MINUTES[ $attempt ] ) ) {
            wp_schedule_single_event( time() + self::RETRY_MINUTES[ $attempt ] * MINUTE_IN_SECONDS, 'geo_indexnow_retry', array( $urls, $attempt + 1 ) );
            /* translators: 1: tentativa, 2: minutos */
            $msg .= ' ' . sprintf( __( '(nova tentativa %1$d em %2$d min)', 'geo-optimizer' ), $attempt + 1, self::RETRY_MINUTES[ $attempt ] );
        }
        $this->log( $urls, $code, $msg );
        return false;
    }

    private static function explain( $code ) {
        switch ( (int) $code ) {
            case 400:
                return __( 'Requisição inválida (400).', 'geo-optimizer' );
            case 403:
                return __( 'Chave não verificada (403): confira se o arquivo da chave abre no navegador.', 'geo-optimizer' );
            case 422:
                return __( 'URLs não pertencem ao host ou chave inválida (422).', 'geo-optimizer' );
            case 429:
                return __( 'Muitas requisições (429).', 'geo-optimizer' );
            default:
                /* translators: %d: código HTTP */
                return sprintf( __( 'Resposta HTTP %d.', 'geo-optimizer' ), (int) $code );
        }
    }

    /* ---------------------------------------------------------------------
     * Log
     * ------------------------------------------------------------------ */

    private function log( array $urls, $code, $message ) {
        $log   = get_option( self::LOG_OPTION, array() );
        $log   = is_array( $log ) ? $log : array();
        $log[] = array(
            'time'    => current_time( 'mysql' ),
            'count'   => count( $urls ),
            'url'     => esc_url_raw( reset( $urls ) ),
            'code'    => (int) $code,
            'message' => sanitize_text_field( $message ),
        );
        $log = array_slice( $log, -self::LOG_LIMIT );
        update_option( self::LOG_OPTION, $log, false );
    }

    public static function get_log() {
        $log = get_option( self::LOG_OPTION, array() );
        return is_array( $log ) ? array_reverse( $log ) : array();
    }

    /* ---------------------------------------------------------------------
     * Ações do admin (links com nonce)
     * ------------------------------------------------------------------ */

    private function guard( $action ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sem permissão.', 'geo-optimizer' ), '', array( 'response' => 403 ) );
        }
        check_admin_referer( $action );
    }

    private function back() {
        wp_safe_redirect( admin_url( 'admin.php?page=geo-optimizer#tab-indexnow' ) );
        exit;
    }

    public function handle_regenerate() {
        $this->guard( 'geo_indexnow_regen' );
        $s = self::settings();
        self::$forced_key = self::new_key();
        update_option( self::OPTION, array( 'enabled' => $s['enabled'], 'key' => self::$forced_key ) );
        self::$forced_key = '';
        $this->back();
    }

    public function handle_manual_ping() {
        $this->guard( 'geo_indexnow_ping' );
        if ( self::is_enabled() ) {
            $this->submit( array( home_url( '/' ) ), 99 ); // 99: sem nova tentativa automática
        }
        $this->back();
    }

    public function handle_clear_log() {
        $this->guard( 'geo_indexnow_clear' );
        delete_option( self::LOG_OPTION );
        $this->back();
    }
}
