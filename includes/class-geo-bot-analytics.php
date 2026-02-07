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
            'GPTBot'             => 'ChatGPT (OpenAI)',
            'ChatGPT-User'       => 'ChatGPT User (OpenAI)',
            'ClaudeBot'          => 'Claude (Anthropic)',
            'Claude-Web'         => 'Claude Web (Anthropic)',
            'PerplexityBot'      => 'Perplexity AI',
            'Google-Extended'    => 'Gemini/SGE (Google)',
            'Googlebot'          => 'Googlebot (General)', // Verificaremos se é SGE depois
            'CCBot'              => 'Common Crawl',
            'facebookexternalhit'=> 'Meta AI / Llama',
            'cohere-ai'          => 'Cohere AI',
            'Omgilibot'          => 'Omgili (AI Training)',
            'Anthropic-ai'       => 'Anthropic AI',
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

        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? $_SERVER['HTTP_USER_AGENT'] : '';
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

        $new_log = array(
            'bot'       => $bot_name,
            'url'       => esc_url( home_url( add_query_arg( array(), $GLOBALS['wp']->request ) ) ),
            'time'      => current_time( 'mysql' ),
            'ua'        => substr( $full_ua, 0, 255 ),
            'ip'        => isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0'
        );

        $logs[] = $new_log;
        update_option( 'geo_bot_logs', $logs, false ); // 'false' para não carregar automaticamente em todas as páginas
    }

    /**
     * Retorna os logs formatados para exibição
     */
    public static function get_recent_logs() {
        return get_option( 'geo_bot_logs', array() );
    }
}
