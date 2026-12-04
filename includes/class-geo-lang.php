<?php
/**
 * Camada de idioma: abstrai Polylang e WPML (e cai para o locale do WordPress
 * quando nenhum plugin multilíngue está ativo).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Lang {

    public static function is_polylang() {
        return function_exists( 'pll_languages_list' ) && function_exists( 'pll_current_language' );
    }

    public static function is_wpml() {
        return defined( 'ICL_SITEPRESS_VERSION' ) && has_filter( 'wpml_active_languages' );
    }

    public static function is_multilingual() {
        return count( self::languages() ) > 1;
    }

    /**
     * Idiomas ativos: slug => array( 'locale' => 'pt_BR', 'home' => URL )
     */
    public static function languages() {
        $langs = array();

        if ( self::is_polylang() ) {
            $slugs   = pll_languages_list( array( 'fields' => 'slug' ) );
            $locales = pll_languages_list( array( 'fields' => 'locale' ) );
            foreach ( (array) $slugs as $i => $slug ) {
                $langs[ $slug ] = array(
                    'locale' => isset( $locales[ $i ] ) ? $locales[ $i ] : $slug,
                    'home'   => function_exists( 'pll_home_url' ) ? pll_home_url( $slug ) : home_url( '/' ),
                );
            }
        } elseif ( self::is_wpml() ) {
            $active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
            if ( is_array( $active ) ) {
                foreach ( $active as $code => $info ) {
                    $langs[ $code ] = array(
                        'locale' => ! empty( $info['default_locale'] ) ? $info['default_locale'] : $code,
                        'home'   => ! empty( $info['url'] ) ? $info['url'] : home_url( '/' ),
                    );
                }
            }
        }

        if ( empty( $langs ) ) {
            $locale = get_locale();
            $slug   = strtolower( substr( $locale, 0, 2 ) );
            $langs[ $slug ] = array( 'locale' => $locale, 'home' => home_url( '/' ) );
        }

        return $langs;
    }

    public static function default_slug() {
        if ( self::is_polylang() && function_exists( 'pll_default_language' ) ) {
            $d = pll_default_language( 'slug' );
            if ( $d ) {
                return $d;
            }
        } elseif ( self::is_wpml() ) {
            $d = apply_filters( 'wpml_default_language', null );
            if ( $d ) {
                return $d;
            }
        }
        $keys = array_keys( self::languages() );
        return (string) reset( $keys );
    }

    /**
     * Slug do idioma da requisição atual.
     */
    public static function current_slug() {
        if ( self::is_polylang() ) {
            $c = pll_current_language( 'slug' );
            if ( $c ) {
                return $c;
            }
        } elseif ( self::is_wpml() ) {
            $c = apply_filters( 'wpml_current_language', null );
            if ( $c ) {
                return $c;
            }
        }
        return self::default_slug();
    }

    /**
     * Idioma de um post específico (slug), ou idioma atual se não for possível descobrir.
     */
    public static function post_slug( $post_id ) {
        if ( self::is_polylang() && function_exists( 'pll_get_post_language' ) ) {
            $s = pll_get_post_language( $post_id, 'slug' );
            if ( $s ) {
                return $s;
            }
        } elseif ( self::is_wpml() ) {
            $d = apply_filters( 'wpml_post_language_details', null, $post_id );
            if ( is_array( $d ) && ! empty( $d['language_code'] ) ) {
                return $d['language_code'];
            }
        }
        return self::current_slug();
    }

    /**
     * Código BCP 47 (ex.: pt-BR) a partir de um slug de idioma.
     */
    public static function bcp47( $slug = '' ) {
        $langs = self::languages();
        if ( '' === $slug || ! isset( $langs[ $slug ] ) ) {
            $locale = get_locale();
        } else {
            $locale = $langs[ $slug ]['locale'];
        }
        return str_replace( '_', '-', $locale );
    }

    /**
     * Código BCP 47 do idioma de um post (usado em inLanguage).
     */
    public static function post_bcp47( $post_id ) {
        return self::bcp47( self::post_slug( $post_id ) );
    }

    public static function home_url_for( $slug ) {
        $langs = self::languages();
        return isset( $langs[ $slug ]['home'] ) ? $langs[ $slug ]['home'] : home_url( '/' );
    }

    /**
     * Executa $callback com o idioma ativo trocado para $slug.
     */
    public static function with_language( $slug, $callback ) {
        $previous = null;
        if ( self::is_wpml() ) {
            $previous = apply_filters( 'wpml_current_language', null );
            do_action( 'wpml_switch_language', $slug );
        }
        $result = call_user_func( $callback );
        if ( self::is_wpml() && $previous ) {
            do_action( 'wpml_switch_language', $previous );
        }
        return $result;
    }

    /**
     * Argumentos de WP_Query para restringir ao idioma $slug.
     */
    public static function query_args( $slug ) {
        if ( self::is_polylang() ) {
            return array( 'lang' => $slug );
        }
        return array();
    }
}
