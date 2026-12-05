<?php
/**
 * Classe responsável por registrar e exibir acessos de bots de IA.
 * 
 * @version 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Bot_Analytics {

    public function __construct() {
        // Registrar o acesso do bot
        add_action( 'template_redirect', array( $this, 'log_ai_bot_access' ) );
    }

    /**
     * Lista de User-Agents de IA conhecidos
     */
    private function get_ai_bots() {
        return array(
            'GPTBot'             => 'GPTBot (OpenAI)',
            'OAI-SearchBot'      => 'OAI-SearchBot (ChatGPT Search)',
            'ChatGPT-User'       => 'ChatGPT User (OpenAI)',
            'ClaudeBot'          => 'ClaudeBot (Anthropic)',
            'Claude-Web'         => 'Claude Web (Anthropic)',
            'Claude-User'        => 'Claude User (Anthropic)',
            'anthropic-ai'       => 'Anthropic AI',
            'PerplexityBot'      => 'PerplexityBot',
            'Perplexity-User'    => 'Perplexity User',
            'Google-Extended'    => 'Google-Extended (Gemini)',
            'Applebot'           => 'Applebot (Apple)',
            'Amazonbot'          => 'Amazonbot',
            'Bytespider'         => 'Bytespider (ByteDance)',
            'meta-externalagent' => 'Meta External Agent',
            'CCBot'              => 'CCBot (Common Crawl)',
            'cohere-ai'          => 'Cohere AI',
            'Omgilibot'          => 'Omgili (AI Training)',
        );
    }

    /**
     * Registra o acesso se o User-Agent for um bot de IA
     */
    public function log_ai_bot_access() {
        // Não logar no admin ou via cron
        if ( is_admin() || wp_doing_cron() || wp_doing_ajax() ) {
            return;
        }

        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
        $user_agent = sanitize_text_field( $user_agent );
        if ( empty( $user_agent ) ) {
            return;
        }

        $ai_bots = $this->get_ai_bots();
        $detected_bot = '';

        foreach ( $ai_bots as $ua_snippet => $bot_name ) {
            if ( stripos( $user_agent, $ua_snippet ) !== false ) {
                $detected_bot = $bot_name;
                break;
            }
        }

        if ( ! empty( $detected_bot ) ) {
            $this->save_bot_log( $detected_bot, $user_agent );
        }
    }

    /**
     * Salva o log no banco de dados (usando options por simplicidade na v2, 
     * idealmente seria uma tabela customizada em versões futuras)
     */
    private function save_bot_log( $bot_name, $full_ua ) {
        $logs = get_option( 'geo_bot_logs', array() );
        
        // Mantém apenas os últimos 100 acessos para não sobrecarregar
        if ( count( $logs ) >= 100 ) {
            array_shift( $logs );
        }

        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $ip = self::anonymize_ip( $ip ); // LGPD/GDPR: nunca grava o IP completo

        $request_path = '';
        if ( ! empty( $GLOBALS['wp'] ) && is_object( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->request ) ) {
            $request_path = $GLOBALS['wp']->request;
        }
        // home_url() já inclui a subpasta do site; juntar com REQUEST_URI duplicaria o caminho.
        $current_url = home_url( $request_path ? '/' . $request_path . '/' : '/' );
        $new_log = array(
            'bot'       => $bot_name,
            'url'       => esc_url( $current_url ),
            'time'      => current_time( 'mysql' ),
            'ua'        => substr( sanitize_text_field( $full_ua ), 0, 255 ),
            'ip'        => $ip,
        );

        $logs[] = $new_log;
        update_option( 'geo_bot_logs', $logs, false ); // 'false' para não carregar automaticamente em todas as páginas
    }

    /**
     * Anonimiza o IP: zera o último octeto (IPv4) ou os últimos 80 bits (IPv6).
     */
    private static function anonymize_ip( $ip ) {
        if ( function_exists( 'wp_privacy_anonymize_ip' ) ) {
            $anon = wp_privacy_anonymize_ip( $ip );
            return $anon ? $anon : '0.0.0.0';
        }
        return '0.0.0.0';
    }

    /**
     * Retorna os logs formatados para exibição
     */
    public static function get_recent_logs() {
        return get_option( 'geo_bot_logs', array() );
    }
}
