<?php
/**
 * Extrai itens de FAQ do conteúdo de um post, tanto de shortcodes
 * ([geo_ai_faq]) quanto de blocos Gutenberg (geo-optimizer/ai-faq).
 *
 * Fonte única usada pelo schema (FAQPage) e pelo [geo_faq_display].
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_FAQ_Parser {

    /**
     * @param string $content Conteúdo bruto do post (post_content).
     * @return array[] Lista de arrays com chaves 'question' e 'answer' (texto puro).
     */
    public static function extract( $content ) {
        $items = array();
        if ( ! is_string( $content ) || '' === $content ) {
            return $items;
        }

        // 1) Blocos Gutenberg (inclui blocos aninhados em grupos, colunas, etc.)
        if ( function_exists( 'parse_blocks' ) && false !== strpos( $content, 'wp:geo-optimizer/ai-faq' ) ) {
            self::collect_from_blocks( parse_blocks( $content ), $items );
        }

        // 2) Shortcodes [geo_ai_faq]: usa o parser nativo do WP, que distingue
        //    corretamente o formato com atributos do formato com conteúdo interno.
        if ( false !== stripos( $content, '[geo_ai_faq' ) ) {
            $regex = get_shortcode_regex( array( 'geo_ai_faq' ) );
            if ( preg_match_all( '/' . $regex . '/', $content, $matches, PREG_SET_ORDER ) ) {
                foreach ( $matches as $m ) {
                    if ( '[' === $m[1] && ']' === $m[6] ) {
                        continue; // [[geo_ai_faq]] escapado
                    }
                    $atts  = shortcode_parse_atts( $m[3] );
                    $atts  = is_array( $atts ) ? $atts : array();
                    $q_raw = isset( $atts['question'] ) ? $atts['question'] : '';
                    $a_raw = isset( $atts['answer'] ) ? $atts['answer'] : $m[5];
                    self::push( $items, $q_raw, $a_raw );
                }
            }
        }

        return $items;
    }

    private static function collect_from_blocks( $blocks, &$items ) {
        foreach ( $blocks as $block ) {
            if ( isset( $block['blockName'] ) && 'geo-optimizer/ai-faq' === $block['blockName'] ) {
                $attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
                self::push(
                    $items,
                    isset( $attrs['question'] ) ? $attrs['question'] : '',
                    isset( $attrs['answer'] ) ? $attrs['answer'] : ''
                );
            }
            if ( ! empty( $block['innerBlocks'] ) ) {
                self::collect_from_blocks( $block['innerBlocks'], $items );
            }
        }
    }

    private static function push( &$items, $question_raw, $answer_raw ) {
        $q = trim( wp_strip_all_tags( html_entity_decode( (string) $question_raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        $a = trim( wp_strip_all_tags( html_entity_decode( (string) $answer_raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        if ( '' !== $q && '' !== $a ) {
            $items[] = array( 'question' => $q, 'answer' => $a );
        }
    }
}
