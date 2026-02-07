<?php
/**
 * Classe utilitária para converter HTML em Markdown simples.
 * Focada em limpar o conteúdo para ser lido por IAs (LLMs).
 * 
 * @version 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Markdown_Converter {

    /**
     * Converte HTML para Markdown básico
     */
    public static function convert( $html ) {
        if ( empty( $html ) ) {
            return '';
        }

        // 1. Remove scripts, styles e tags indesejadas
        $html = preg_replace( '/<(script|style|iframe)[^>]*>.*?<\/\1>/is', '', $html );

        // 2. Converte Headers
        $html = preg_replace( '/<h1[^>]*>(.*?)<\/h1>/i', "\n# $1\n", $html );
        $html = preg_replace( '/<h2[^>]*>(.*?)<\/h2>/i', "\n## $1\n", $html );
        $html = preg_replace( '/<h3[^>]*>(.*?)<\/h3>/i', "\n### $1\n", $html );
        $html = preg_replace( '/<h[4-6][^>]*>(.*?)<\/h[4-6]>/i', "\n#### $1\n", $html );

        // 3. Converte Negrito e Itálico
        $html = preg_replace( '/<(strong|b)[^>]*>(.*?)<\/\1>/i', "**$2**", $html );
        $html = preg_replace( '/<(em|i)[^>]*>(.*?)<\/\1>/i', "_$2_", $html );

        // 4. Converte Links
        $html = preg_replace( '/<a[^>]*href=["\']([^"\']*)["\'][^>]*>(.*?)<\/a>/i', "[$2]($1)", $html );

        // 5. Converte Listas
        $html = preg_replace( '/<li[^>]*>(.*?)<\/li>/i', "- $1\n", $html );
        $html = preg_replace( '/<(ul|ol)[^>]*>/i', "\n", $html );
        $html = preg_replace( '/<\/(ul|ol)>/i', "\n", $html );

        // 6. Converte Parágrafos e Quebras de Linha
        $html = preg_replace( '/<p[^>]*>(.*?)<\/p>/i', "\n$1\n", $html );
        $html = preg_replace( '/<br[^>]*>/i', "\n", $html );

        // 7. Remove todas as outras tags HTML remanescentes
        $markdown = wp_strip_all_tags( $html );

        // 8. Limpa espaços e quebras de linha excessivas
        $markdown = preg_replace( "/\n{3,}/", "\n\n", $markdown );
        $markdown = trim( $markdown );

        return $markdown;
    }
}
