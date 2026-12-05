<?php
/**
 * Painel "Pontuações GEO": quantos conteúdos estão em cada faixa do score GEO,
 * com filtros, gráfico e links "Ver" que abrem a lista de posts já filtrada.
 *
 * O score vem do meta _geo_score, gravado quando o conteúdo é salvo.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Scores {

    const META     = '_geo_score';
    const GOOD_MIN = 70; // Bom: 70 a 100.
    const OK_MIN   = 40; // OK: 40 a 69. Abaixo disso: precisa melhorar.
    const LIMIT    = 500; // Máximo de conteúdos analisados por clique em "Analisar agora".

    public function __construct() {
        add_action( 'pre_get_posts', array( $this, 'filter_list_table' ) );
        add_action( 'admin_post_geo_analyze_scores', array( $this, 'handle_analyze' ) );
    }

    /**
     * Faixas do painel, na ordem de exibição.
     *
     * @return array<string, array{label:string,color:string}>
     */
    public static function buckets() {
        return array(
            'good' => array( 'label' => __( 'Bom', 'geo-optimizer' ), 'color' => '#7ad03a' ),
            'ok'   => array( 'label' => __( 'OK', 'geo-optimizer' ), 'color' => '#ee7c1b' ),
            'bad'  => array( 'label' => __( 'Precisa melhorar', 'geo-optimizer' ), 'color' => '#dc3232' ),
            'na'   => array( 'label' => __( 'Não analisado', 'geo-optimizer' ), 'color' => '#c9d0dc' ),
        );
    }

    /**
     * Condição de meta_query de uma faixa.
     */
    public static function meta_query( $bucket ) {
        switch ( $bucket ) {
            case 'good':
                return array( array( 'key' => self::META, 'value' => self::GOOD_MIN, 'type' => 'NUMERIC', 'compare' => '>=' ) );
            case 'ok':
                return array( array( 'key' => self::META, 'value' => array( self::OK_MIN, self::GOOD_MIN - 1 ), 'type' => 'NUMERIC', 'compare' => 'BETWEEN' ) );
            case 'bad':
                return array( array( 'key' => self::META, 'value' => self::OK_MIN, 'type' => 'NUMERIC', 'compare' => '<' ) );
            case 'na':
                return array( array( 'key' => self::META, 'compare' => 'NOT EXISTS' ) );
        }
        return array();
    }

    /**
     * Tipos de conteúdo que entram no painel (os que recebem a caixa GEO).
     *
     * @return array<string,string> slug => nome.
     */
    public static function post_types() {
        $types = apply_filters( 'geo_optimizer_metabox_post_types', array( 'post', 'page' ) );
        $out   = array();
        foreach ( array_unique( (array) $types ) as $slug ) {
            $obj = get_post_type_object( $slug );
            if ( $obj ) {
                $out[ $slug ] = $obj->labels->name;
            }
        }
        return $out;
    }

    /**
     * Conta os conteúdos publicados de cada faixa.
     *
     * @return array<string,int>
     */
    public static function counts( $post_type, $cat = 0 ) {
        $counts = array();
        foreach ( array_keys( self::buckets() ) as $bucket ) {
            $args = array(
                'post_type'      => $post_type,
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => self::meta_query( $bucket ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
            );
            if ( $cat ) {
                $args['cat'] = $cat;
            }
            $query            = new WP_Query( $args );
            $counts[ $bucket ] = (int) $query->found_posts;
        }
        return $counts;
    }

    /**
     * Aplica o filtro ?geo_filter=good|ok|bad|na na lista de posts do admin.
     */
    public function filter_list_table( $query ) {
        global $pagenow;

        if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || empty( $_GET['geo_filter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        $bucket = sanitize_key( wp_unslash( $_GET['geo_filter'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
        $meta   = self::meta_query( $bucket );
        if ( $meta ) {
            $query->set( 'meta_query', $meta );
        }
    }

    /**
     * Calcula o score dos conteúdos publicados que ainda não têm (botão "Analisar agora").
     */
    public function handle_analyze() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sem permissão.', 'geo-optimizer' ), 403 );
        }
        check_admin_referer( 'geo_analyze_scores' );

        $type = isset( $_GET['geo_type'] ) ? sanitize_key( wp_unslash( $_GET['geo_type'] ) ) : 'post';
        if ( ! array_key_exists( $type, self::post_types() ) ) {
            $type = 'post';
        }

        $ids = get_posts( array(
            'post_type'      => $type,
            'post_status'    => 'publish',
            'posts_per_page' => self::LIMIT,
            'fields'         => 'ids',
            'lang'           => '',
            'meta_query'     => self::meta_query( 'na' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        ) );
        foreach ( $ids as $id ) {
            GEO_Metaboxes::update_official_geo_score( $id );
        }

        wp_safe_redirect( add_query_arg(
            array( 'page' => 'geo-optimizer', 'geo_type' => $type, 'geo_analyzed' => count( $ids ) ),
            admin_url( 'admin.php' )
        ) . '#tab-pontuacoes' );
        exit;
    }

    /**
     * Desenha o cartão do painel (dentro da aba Status).
     */
    public static function render() {
        $types = self::post_types();
        if ( ! $types ) {
            return;
        }

        $type = isset( $_GET['geo_type'] ) ? sanitize_key( wp_unslash( $_GET['geo_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification
        if ( ! isset( $types[ $type ] ) ) {
            $type = (string) key( $types );
        }
        $cat = isset( $_GET['geo_cat'] ) ? absint( $_GET['geo_cat'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
        if ( ! is_object_in_taxonomy( $type, 'category' ) ) {
            $cat = 0;
        }

        $counts   = self::counts( $type, $cat );
        $buckets  = self::buckets();
        $total    = array_sum( $counts );
        $analyzed = $total - $counts['na'];

        // Mensagem pela faixa mais comum entre os analisados.
        if ( 0 === $analyzed ) {
            $message = __( 'Nenhum conteúdo foi analisado ainda. Use "Analisar agora" ou salve um conteúdo para gerar o score GEO.', 'geo-optimizer' );
        } elseif ( $counts['good'] >= $counts['ok'] && $counts['good'] >= $counts['bad'] ) {
            $message = __( 'Seu conteúdo está bem preparado para ser citado por IAs.', 'geo-optimizer' );
        } elseif ( $counts['ok'] >= $counts['bad'] ) {
            $message = __( 'Seu conteúdo tem uma pontuação média de GEO. Hora de encontrar oportunidades de melhoria!', 'geo-optimizer' );
        } else {
            $message = __( 'Boa parte do conteúdo precisa de atenção para ser citada por IAs. Comece pelos itens em vermelho.', 'geo-optimizer' );
        }

        // Gráfico em anel (conic-gradient).
        $stops = array();
        $acc   = 0;
        foreach ( $buckets as $key => $b ) {
            $from    = $total ? round( $acc / $total * 100, 2 ) : 0;
            $acc    += $counts[ $key ];
            $to      = $total ? round( $acc / $total * 100, 2 ) : 0;
            $stops[] = $b['color'] . ' ' . $from . '% ' . $to . '%';
        }
        $ring = $total ? 'conic-gradient(' . implode( ', ', $stops ) . ')' : 'conic-gradient(#c9d0dc 0 100%)';

        $list_url = function ( $bucket ) use ( $type, $cat ) {
            $args = array( 'post_status' => 'publish', 'post_type' => $type, 'geo_filter' => $bucket );
            if ( $cat ) {
                $args['cat'] = $cat;
            }
            return add_query_arg( $args, admin_url( 'edit.php' ) );
        };

        $analyze_url = wp_nonce_url(
            add_query_arg( array( 'action' => 'geo_analyze_scores', 'geo_type' => $type ), admin_url( 'admin-post.php' ) ),
            'geo_analyze_scores'
        );
        ?>
        <section class="geo-scores" aria-labelledby="geo-scores-title">
            <h2 id="geo-scores-title" class="geo-section-title"><?php esc_html_e( 'Pontuações GEO', 'geo-optimizer' ); ?></h2>

            <?php if ( isset( $_GET['geo_analyzed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
                <div class="notice notice-success inline"><p>
                    <?php
                    /* translators: %d: número de conteúdos. */
                    echo esc_html( sprintf( _n( '%d conteúdo analisado.', '%d conteúdos analisados.', absint( $_GET['geo_analyzed'] ), 'geo-optimizer' ), absint( $_GET['geo_analyzed'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
                    ?>
                </p></div>
            <?php endif; ?>

            <div class="geo-scores__filters">
                <label>
                    <span><?php esc_html_e( 'Tipo de conteúdo', 'geo-optimizer' ); ?></span>
                    <select data-geo-filter="geo_type">
                        <?php foreach ( $types as $slug => $name ) : ?>
                            <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $type, $slug ); ?>><?php echo esc_html( $name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php if ( is_object_in_taxonomy( $type, 'category' ) ) : ?>
                    <label>
                        <span><?php esc_html_e( 'Categorias', 'geo-optimizer' ); ?></span>
                        <?php
                        $cats = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
                        ?>
                        <select data-geo-filter="geo_cat">
                            <option value="0"><?php esc_html_e( 'Todas', 'geo-optimizer' ); ?></option>
                            <?php foreach ( is_array( $cats ) ? $cats : array() as $term ) : ?>
                                <option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $cat, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>
            </div>

            <p class="geo-scores__message"><?php echo esc_html( $message ); ?></p>

            <div class="geo-scores__body">
                <ul class="geo-scores__list">
                    <?php foreach ( $buckets as $key => $b ) : ?>
                        <li>
                            <span class="geo-scores__dot" style="background:<?php echo esc_attr( $b['color'] ); ?>"></span>
                            <span class="geo-scores__label"><?php echo esc_html( $b['label'] ); ?></span>
                            <span class="geo-scores__count"><?php echo (int) $counts[ $key ]; ?></span>
                            <a class="button button-small" href="<?php echo esc_url( $list_url( $key ) ); ?>"><?php esc_html_e( 'Ver', 'geo-optimizer' ); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="geo-scores__ring" style="background:<?php echo esc_attr( $ring ); ?>" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: total */ __( 'Gráfico com %d conteúdos por faixa de pontuação', 'geo-optimizer' ), $total ) ); ?>"></div>
            </div>

            <p class="geo-scores__footer">
                <?php if ( $counts['na'] > 0 ) : ?>
                    <a class="button" href="<?php echo esc_url( $analyze_url ); ?>"><?php esc_html_e( 'Analisar agora', 'geo-optimizer' ); ?></a>
                <?php endif; ?>
                <span class="description">
                    <?php
                    /* translators: 1: nota mínima de Bom, 2: nota mínima de OK */
                    echo esc_html( sprintf( __( 'Bom: %1$d a 100 pontos. OK: %2$d a %3$d. Precisa melhorar: abaixo de %2$d. A nota é calculada quando o conteúdo é salvo.', 'geo-optimizer' ), self::GOOD_MIN, self::OK_MIN, self::GOOD_MIN - 1 ) );
                    ?>
                </span>
            </p>
        </section>
        <script>
        (function () {
            document.querySelectorAll('[data-geo-filter]').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    var url = new URL(window.location.href);
                    url.searchParams.set(sel.dataset.geoFilter, sel.value);
                    if (sel.dataset.geoFilter === 'geo_type') { url.searchParams.delete('geo_cat'); }
                    url.searchParams.delete('geo_analyzed');
                    url.hash = '#tab-pontuacoes';
                    window.location.href = url.toString();
                });
            });
        })();
        </script>
        <?php
    }
}
