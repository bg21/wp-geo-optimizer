<?php
/**
 * Checklist "pronto para IA": verifica se o conteúdo tem a forma que
 * mecanismos de resposta costumam extrair.
 *
 * As cinco verificações são heurísticas de estrutura. Elas indicam se a página
 * está bem formatada para ser citada; não medem se uma IA de fato cita o site.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Content_Checklist {

    const MAX_CONTENT_BYTES = 1048576; // 1 MB

    public function __construct() {
        add_action( 'wp_ajax_geo_optimizer_checklist', array( $this, 'ajax_checklist' ) );
    }

    /**
     * Analisa o conteúdo recebido do editor (sem salvar nada).
     */
    public function ajax_checklist() {
        check_ajax_referer( 'geo_checklist', 'security' );

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        if ( $post_id ) {
            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
            }
        } elseif ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
        }

        $content = isset( $_POST['content'] ) ? wp_unslash( $_POST['content'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- só é analisado, nunca exibido nem salvo.
        if ( ! is_string( $content ) || strlen( $content ) > self::MAX_CONTENT_BYTES ) {
            wp_send_json_error( array( 'message' => 'invalid_content' ), 400 );
        }

        wp_send_json_success( self::analyze( $content, $post_id ) );
    }

    /**
     * @param string $html    Conteúdo do post (HTML/marcação de blocos).
     * @param int    $post_id Post salvo (opcional), usado para datas de atualização.
     * @return array { checks: array[], passed: int, total: int }
     */
    public static function analyze( $html, $post_id = 0 ) {
        $checks = array(
            self::check_answer_first( $html ),
            self::check_question_headings( $html ),
            self::check_extractable( $html ),
            self::check_depth( $html ),
            self::check_freshness( (int) $post_id ),
        );

        $passed = 0;
        foreach ( $checks as $c ) {
            if ( $c['passed'] ) {
                $passed++;
            }
        }

        return array(
            'checks' => $checks,
            'passed' => $passed,
            'total'  => count( $checks ),
        );
    }

    private static function words( $text ) {
        $text = trim( preg_replace( '/\s+/u', ' ', $text ) );
        if ( '' === $text ) {
            return 0;
        }
        return count( preg_split( '/\s+/u', $text ) );
    }

    private static function plain( $html ) {
        $html = preg_replace( '/<!--.*?-->/s', ' ', $html );
        $html = preg_replace( '/<(script|style)[^>]*>.*?<\/\1>/is', ' ', $html );
        return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    }

    private static function result( $id, $label, $passed, $detail, $tip ) {
        return array(
            'id'     => $id,
            'label'  => $label,
            'passed' => (bool) $passed,
            'detail' => $detail,
            'tip'    => $passed ? '' : $tip,
        );
    }

    /**
     * 1) Abre com uma resposta direta: bloco TL;DR no início, ou um primeiro
     *    parágrafo curto e completo (15 a 90 palavras).
     */
    private static function check_answer_first( $html ) {
        $label = __( 'Abre com uma resposta direta', 'geo-optimizer' );
        $tip   = __( 'Logo abaixo do título, escreva 2 a 4 frases que respondam à pergunta principal da página, ou use o bloco "GEO Summary (TL;DR)".', 'geo-optimizer' );

        // Bloco/shortcode de resumo como primeiro conteúdo relevante.
        $trimmed = ltrim( preg_replace( '/^\s*(<!--\s*wp:(?:heading|image|separator|spacer)[^>]*-->.*?<!--\s*\/wp:(?:heading|image|separator|spacer)\s*-->\s*)+/s', '', $html ) );
        if ( preg_match( '/^<!--\s*wp:geo-optimizer\/summary\b/', $trimmed ) || preg_match( '/^\[geo_summary\b/i', $trimmed ) ) {
            return self::result( 'answer_first', $label, true, __( 'Resumo (TL;DR) no início.', 'geo-optimizer' ), $tip );
        }

        if ( ! preg_match( '/<p\b[^>]*>(.*?)<\/p>/is', $html, $m ) ) {
            return self::result( 'answer_first', $label, false, __( 'Nenhum parágrafo encontrado.', 'geo-optimizer' ), $tip );
        }

        $first = self::plain( $m[1] );
        $count = self::words( $first );
        $ok    = $count >= 15 && $count <= 90;

        /* translators: %d: número de palavras */
        $detail = sprintf( __( 'Primeiro parágrafo com %d palavras (ideal: 15 a 90).', 'geo-optimizer' ), $count );
        return self::result( 'answer_first', $label, $ok, $detail, $tip );
    }

    /**
     * 2) Títulos H2/H3 em formato de pergunta.
     */
    private static function check_question_headings( $html ) {
        $label = __( 'Usa títulos em formato de pergunta', 'geo-optimizer' );
        $tip   = __( 'Reescreva alguns H2/H3 como a pergunta que o leitor faria (ex.: "Quanto custa um rebranding?").', 'geo-optimizer' );

        $total = preg_match_all( '/<h[23]\b[^>]*>(.*?)<\/h[23]>/is', $html, $m );
        if ( ! $total ) {
            return self::result( 'question_headings', $label, false, __( 'Nenhum H2/H3 encontrado.', 'geo-optimizer' ), $tip );
        }

        $questions = 0;
        foreach ( $m[1] as $h ) {
            if ( preg_match( '/[?？]\s*$/u', self::plain( $h ) ) ) {
                $questions++;
            }
        }

        $needed = max( 1, (int) ceil( $total * 0.25 ) );
        /* translators: 1: títulos em formato de pergunta, 2: total de H2/H3 */
        $detail = sprintf( __( '%1$d de %2$d títulos H2/H3 são perguntas.', 'geo-optimizer' ), $questions, $total );
        return self::result( 'question_headings', $label, $questions >= $needed, $detail, $tip );
    }

    /**
     * 3) Listas ou tabelas (blocos fáceis de extrair).
     */
    private static function check_extractable( $html ) {
        $label = __( 'Tem listas ou tabelas', 'geo-optimizer' );
        $tip   = __( 'Transforme enumerações em lista, e comparações em tabela. Blocos curtos são mais fáceis de citar.', 'geo-optimizer' );

        $lists  = preg_match_all( '/<(ul|ol)\b/i', $html );
        $tables = preg_match_all( '/<table\b/i', $html ) + preg_match_all( '/\[geo_comparison\b|wp:geo-optimizer\/comparison/i', $html );
        $ok     = ( $lists + $tables ) > 0;

        /* translators: 1: listas, 2: tabelas */
        $detail = sprintf( __( '%1$d lista(s) e %2$d tabela(s).', 'geo-optimizer' ), $lists, $tables );
        return self::result( 'extractable', $label, $ok, $detail, $tip );
    }

    /**
     * 4) Profundidade mínima de conteúdo (filtrável).
     */
    private static function check_depth( $html ) {
        $label = __( 'Tem profundidade suficiente', 'geo-optimizer' );
        $min   = (int) apply_filters( 'geo_optimizer_checklist_min_words', 300 );
        /* translators: %d: mínimo de palavras */
        $tip = sprintf( __( 'Aprofunde o texto: dados, exemplos e contexto. Mínimo sugerido: %d palavras.', 'geo-optimizer' ), $min );

        $count = self::words( self::plain( $html ) );
        /* translators: 1: palavras do texto, 2: mínimo */
        $detail = sprintf( __( '%1$d palavras (mínimo: %2$d).', 'geo-optimizer' ), $count, $min );
        return self::result( 'depth', $label, $count >= $min, $detail, $tip );
    }

    /**
     * 5) Conteúdo atualizado nos últimos 12 meses (data de modificação ou
     *    "Última Verificação de Fatos", a mais recente).
     */
    private static function check_freshness( $post_id ) {
        $label = __( 'Conteúdo atualizado', 'geo-optimizer' );
        $tip   = __( 'Revise o texto e atualize a data de "Última Verificação de Fatos" ou republique com dados novos.', 'geo-optimizer' );

        // Post ainda não salvo de verdade (sem ID ou rascunho automático do editor): a data nasce ao salvar.
        if ( ! $post_id || 'auto-draft' === get_post_status( $post_id ) ) {
            return self::result( 'freshness', $label, true, __( 'Post novo: a data será definida ao salvar.', 'geo-optimizer' ), $tip );
        }

        $latest   = 0;
        $modified = get_post_modified_time( 'U', true, $post_id );
        if ( $modified ) {
            $latest = (int) $modified;
        }
        $checked = get_post_meta( $post_id, '_geo_last_fact_checked', true );
        if ( $checked ) {
            $ts = strtotime( $checked . ' 00:00:00 UTC' );
            if ( $ts && $ts > $latest && $ts <= time() + DAY_IN_SECONDS ) {
                $latest = $ts;
            }
        }

        if ( ! $latest ) {
            return self::result( 'freshness', $label, false, __( 'Sem data de atualização.', 'geo-optimizer' ), $tip );
        }

        $days = (int) floor( ( time() - $latest ) / DAY_IN_SECONDS );
        $max  = (int) apply_filters( 'geo_optimizer_checklist_max_age_days', 365 );
        /* translators: %d: dias desde a última atualização */
        $detail = sprintf( _n( 'Atualizado há %d dia.', 'Atualizado há %d dias.', max( 0, $days ), 'geo-optimizer' ), max( 0, $days ) );
        return self::result( 'freshness', $label, $days <= $max, $detail, $tip );
    }
}
