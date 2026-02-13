<?php
/**
 * Classe responsável por gerar Dados Estruturados (Schema.org) focados em GEO.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Schema {

    public function __construct() {
        add_action( 'wp_head', array( $this, 'output_schema' ), 20 );
    }

    /**
     * Gera e imprime o JSON-LD no head
     */
    public function output_schema() {
        // Mostrar schema em singular (posts/páginas) e também na página inicial (front page/home)
        if ( ! ( is_singular() || is_front_page() || is_home() ) ) {
            return;
        }

        $schema_data = $this->generate_schema_data();

        if ( ! empty( $schema_data ) ) {
            echo "\n" . '<script type="application/ld+json" class="geo-optimizer-schema">' . "\n";
            echo json_encode( $schema_data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
            echo "\n" . '</script>' . "\n";
        }
    }

    /**
     * Constrói o array de dados para o Schema
     */
    private function generate_schema_data() {
        // Garantir que temos um objeto $post válido mesmo na front page
        $queried = get_queried_object();
        if ( $queried instanceof WP_Post ) {
            $post = $queried;
        } else {
            $front_id = (int) get_option( 'page_on_front' );
            $post = $front_id ? get_post( $front_id ) : null;
        }

        if ( ! $post || ! ( $post instanceof WP_Post ) ) {
            return array();
        }

        $data = array(
            '@context' => 'https://schema.org',
            '@graph'   => array()
        );

        $site_url  = get_bloginfo( 'url' );
        $site_name = get_bloginfo( 'name' );
        $locale    = str_replace( '_', '-', get_locale() );

        // 1. Organização (Marca)
        $organization = array(
            '@type' => 'Organization',
            '@id'   => $site_url . '/#organization',
            'name'  => $site_name,
            'url'   => $site_url,
            'logo'  => array(
                '@type' => 'ImageObject',
                'url'   => get_site_icon_url()
            )
        );
        // Preencher sameAs a partir de opção (uma URL por linha) se definida
        // Preferência: override por post (meta) -> opcao global
        $org_same_as_raw = get_post_meta( $post->ID, '_geo_org_same_as_override', true );
        if ( empty( $org_same_as_raw ) ) {
            $org_same_as_raw = get_option( 'geo_org_same_as', '' );
        }
        if ( ! empty( $org_same_as_raw ) ) {
            $org_links = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $org_same_as_raw ) ) ) );
            $org_links = array_values( array_filter( $org_links, function( $u ){ return filter_var( $u, FILTER_VALIDATE_URL ); } ) );
            if ( ! empty( $org_links ) ) {
                $organization['sameAs'] = $org_links;
            }
        }

        $data['@graph'][] = $organization;

        // Adicionar objeto WebSite para relacionar a Organization ao site
        $website = array(
            '@type' => 'WebSite',
            '@id'   => $site_url . '/#website',
            'url'   => $site_url,
            'name'  => $site_name,
            'publisher' => array( '@id' => $site_url . '/#organization' ),
        );

        // SearchAction: usar opção configurável geo_search_url_template (fallback para /?s={search_term_string})
        $search_template = get_option( 'geo_search_url_template', '/?s={search_term_string}' );
        if ( strpos( $search_template, '{search_term_string}' ) === false ) {
            $search_template = '/?s={search_term_string}';
        }
        $full_template = $search_template;
        if ( substr( $search_template, 0, 1 ) === '/' ) {
            $full_template = rtrim( $site_url, '/' ) . $search_template;
        } elseif ( stripos( $search_template, 'http' ) !== 0 ) {
            $full_template = rtrim( $site_url, '/' ) . '/' . ltrim( $search_template, '/' );
        }

        $website['potentialAction'] = array(
            '@type' => 'SearchAction',
            'target' => array(
                '@type' => 'EntryPoint',
                'urlTemplate' => $full_template
            ),
            'query-input' => 'required name=search_term_string'
        );

        $data['@graph'][] = $website;

        // 2. Autor com EEAT expandido
        $author_id = get_the_author_meta( 'ID' );
        $job_title = get_the_author_meta( 'geo_job_title', $author_id );
        $linkedin  = get_the_author_meta( 'geo_linkedin', $author_id );
        $knows     = get_the_author_meta( 'geo_knows_about', $author_id );
        $same_as_raw = get_the_author_meta( 'geo_same_as', $author_id );

        $author_data = array(
            '@type' => 'Person',
            '@id'   => get_author_posts_url( $author_id ) . '#person',
            'name'  => get_the_author(),
            'url'   => get_author_posts_url( $author_id ),
            'worksFor' => array( '@id' => $site_url . '/#organization' )
        );

        if ( ! empty( $job_title ) ) {
            $author_data['jobTitle'] = $job_title;
        }

        $same_as = array();
        if ( ! empty( $linkedin ) ) {
            $same_as[] = $linkedin;
        }
        if ( ! empty( $same_as_raw ) ) {
            $extra_links = explode( "\n", str_replace( "\r", "", $same_as_raw ) );
            foreach ( $extra_links as $link ) {
                $link = trim( $link );
                if ( filter_var( $link, FILTER_VALIDATE_URL ) ) {
                    $same_as[] = $link;
                }
            }
        }

        if ( ! empty( $same_as ) ) {
            $author_data['sameAs'] = $same_as;
        }

        if ( ! empty( $knows ) ) {
            $author_data['knowsAbout'] = array_map( 'trim', explode( ',', $knows ) );
        }
        $data['@graph'][] = $author_data;

        $primary_entity = get_post_meta( $post->ID, '_geo_primary_entity', true );
        $reviewed_by    = get_post_meta( $post->ID, '_geo_reviewed_by', true );
        $last_checked   = get_post_meta( $post->ID, '_geo_last_fact_checked', true );
        $content_type   = get_post_meta( $post->ID, '_geo_content_type', true );
        $content_tone   = get_post_meta( $post->ID, '_geo_content_tone', true ) ?: 'Objective';
        
        $schema_type    = ! empty( $content_type ) ? $content_type : 'Article';

        // Refinamento do tipo baseado no tom se for Article
        if ( 'Article' === $schema_type ) {
            switch ( $content_tone ) {
                case 'Analytical':
                    $schema_type = 'AnalysisNewsArticle';
                    break;
                case 'Tutorial':
                    $schema_type = 'TechArticle';
                    break;
                case 'Subjective':
                    $schema_type = 'OpinionNewsArticle';
                    break;
                case 'Objective':
                default:
                    $schema_type = 'ScholarlyArticle';
                    break;
            }
        }

        $article = array(
            '@type'    => $schema_type,
            '@id'      => get_permalink() . '#main-entity',
            'inLanguage' => $locale,
            'headline' => get_the_title(),
            'datePublished' => get_the_date( 'c' ),
            'dateModified'  => get_the_modified_date( 'c' ),
            'author'   => array( '@id' => $author_data['@id'] ),
            'publisher' => array( '@id' => $site_url . '/#organization' ),
            'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink() )
        );

        // Adicionar campos específicos para tipos especiais (GEO v2)
        if ( $content_type === 'SoftwareApplication' ) {
            $article['applicationCategory'] = get_post_meta( $post->ID, '_geo_soft_category', true ) ?: 'BusinessApplication';
            $article['operatingSystem'] = get_post_meta( $post->ID, '_geo_soft_os', true ) ?: 'Any';
        }

        if ( $content_type === 'Product' ) {
            $price = get_post_meta( $post->ID, '_geo_product_price', true );
            if ( ! empty( $price ) ) {
                $article['offers'] = array(
                    '@type' => 'Offer',
                    'price' => $price,
                    'priceCurrency' => get_post_meta( $post->ID, '_geo_product_currency', true ) ?: 'BRL',
                    'availability' => 'https://schema.org/InStock'
                );
            }
        }

        if ( $content_type === 'HowTo' ) {
            $article['totalTime'] = get_post_meta( $post->ID, '_geo_howto_time', true ) ?: 'PT15M';
        }

        // Imagem de Destaque Multimodal
        if ( has_post_thumbnail( $post->ID ) ) {
            $thumb_id = get_post_thumbnail_id( $post->ID );
            $thumb_url = get_the_post_thumbnail_url( $post->ID, 'full' );
            $image_caption = get_post_meta( $post->ID, '_geo_image_caption', true );
            
            $article['image'] = array(
                '@type' => 'ImageObject',
                'url'   => $thumb_url,
                'caption' => $image_caption ? $image_caption : get_post_field( 'post_excerpt', $thumb_id )
            );
        }

        if ( ! empty( $last_checked ) ) {
            $article['lastReviewed'] = $last_checked;
        }

        if ( ! empty( $primary_entity ) ) {
            $primary_entity_url = get_post_meta( $post->ID, '_geo_primary_entity_url', true );
            $article['about'] = array(
                '@type' => 'Thing',
                'name'  => $primary_entity
            );
            if ( ! empty( $primary_entity_url ) ) {
                $article['about']['sameAs'] = esc_url( $primary_entity_url );
            }
        }

        if ( ! empty( $reviewed_by ) ) {
            $article['reviewedBy'] = array(
                '@type' => 'Person',
                'name'  => $reviewed_by
            );
        }

        // Adicionar Fact-Sheet como descrição se existir
        $fact_sheet = get_post_meta( $post->ID, '_geo_fact_sheet', true );
        $is_speakable = get_post_meta( $post->ID, '_geo_is_speakable', true );
        
        if ( ! empty( $fact_sheet ) ) {
            $facts = explode( "\n", str_replace( "\r", "", $fact_sheet ) );
            $facts = array_filter( array_map( 'trim', $facts ) );
            
            if ( ! empty( $facts ) ) {
                $article['description'] = '• ' . implode( ' • ', $facts );
            }
        }

        // Adicionar Key Claims como afirmações diretas
        $key_claims = get_post_meta( $post->ID, '_geo_key_claims', true );
        if ( ! empty( $key_claims ) ) {
            $claims = explode( "\n", str_replace( "\r", "", $key_claims ) );
            $claims = array_filter( array_map( 'trim', $claims ) );
            if ( ! empty( $claims ) ) {
                $article['alternativeHeadline'] = implode( ' | ', $claims );
            }
        }

        // Otimização para Voz (Speakable)
        if ( '1' === $is_speakable ) {
            $article['speakable'] = array(
                '@type' => 'SpeakableSpecification',
                'cssSelector' => array( '.entry-title', '.geo-ai-faq-question', '.geo-summary-text' )
            );
        }

        // Citações do Metabox
        $citations = get_post_meta( $post->ID, '_geo_citations', true );
        if ( ! empty( $citations ) && is_array( $citations ) ) {
            if ( ! isset( $article['citation'] ) ) {
                $article['citation'] = array();
            }
            foreach ( $citations as $citation ) {
                $article['citation'][] = array(
                    '@type' => 'CreativeWork',
                    'url'   => esc_url( $citation['url'] ),
                    'name'  => sanitize_text_field( $citation['name'] )
                );
            }
        }

        // --- NOVO: Detecção de Blocos de Fontes para Schema citation ---
        if ( has_blocks( $post->post_content ) ) {
            $blocks = parse_blocks( $post->post_content );
            foreach ( $blocks as $block ) {
                if ( $block['blockName'] === 'geo-optimizer/sources' ) {
                    $sources = isset( $block['attrs']['sources'] ) ? $block['attrs']['sources'] : array();
                    if ( ! empty( $sources ) ) {
                        if ( ! isset( $article['citation'] ) ) {
                            $article['citation'] = array();
                        }
                        foreach ( $sources as $source ) {
                            if ( ! empty( $source['url'] ) ) {
                                $article['citation'][] = array(
                                    '@type' => 'CreativeWork',
                                    'url'   => esc_url( $source['url'] ),
                                    'name'  => sanitize_text_field( $source['name'] )
                                );
                            }
                        }
                    }
                }
            }
        }

        // Fallback: detectar shortcodes [geo_sources] / [geo_source] para citações
        if ( empty( $article['citation'] ) ) {
            $pattern = get_shortcode_regex( array( 'geo_sources', 'geo_source' ) );
            if ( preg_match_all( '/' . $pattern . '/s', $post->post_content, $matches, PREG_SET_ORDER ) ) {
                foreach ( $matches as $m ) {
                    // $m[2] = shortcode name, $m[3] = attributes, $m[5] = content
                    $name = $m[2];
                    $attrs = shortcode_parse_atts( $m[3] );
                    if ( 'geo_source' === $name ) {
                        $sname = isset( $attrs['name'] ) ? $attrs['name'] : '';
                        $surl  = isset( $attrs['url'] ) ? $attrs['url'] : '';
                        if ( $sname ) {
                            if ( ! isset( $article['citation'] ) ) $article['citation'] = array();
                            $article['citation'][] = array(
                                '@type' => 'CreativeWork',
                                'url'   => esc_url( $surl ),
                                'name'  => sanitize_text_field( $sname )
                            );
                        }
                    } elseif ( 'geo_sources' === $name && ! empty( $m[5] ) ) {
                        // parse nested geo_source shortcodes inside content
                        $inner = $m[5];
                        $inner_pattern = get_shortcode_regex( array( 'geo_source' ) );
                        if ( preg_match_all( '/' . $inner_pattern . '/s', $inner, $inner_matches, PREG_SET_ORDER ) ) {
                            foreach ( $inner_matches as $im ) {
                                $iattrs = shortcode_parse_atts( $im[3] );
                                $sname = isset( $iattrs['name'] ) ? $iattrs['name'] : '';
                                $surl  = isset( $iattrs['url'] ) ? $iattrs['url'] : '';
                                if ( $sname ) {
                                    if ( ! isset( $article['citation'] ) ) $article['citation'] = array();
                                    $article['citation'][] = array(
                                        '@type' => 'CreativeWork',
                                        'url'   => esc_url( $surl ),
                                        'name'  => sanitize_text_field( $sname )
                                    );
                                }
                            }
                        }
                    }
                }
            }
        }

        // Ajustes para homepage/front page: tratar como WebPage e apontar mainEntity para a Organization/WebSite
        $is_front = ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) || is_front_page();
        if ( $is_front ) {
            $article['@type'] = 'WebPage';
            if ( isset( $article['datePublished'] ) ) {
                unset( $article['datePublished'] );
            }
            if ( isset( $article['dateModified'] ) ) {
                unset( $article['dateModified'] );
            }
            // Fazer mainEntity apontar para o WebSite (indica que a página representa o site/marca)
            $article['mainEntityOfPage'] = array( '@id' => $site_url . '/#website' );
        }

        $data['@graph'][] = $article;

        // 4. Breadcrumbs
        $breadcrumbs = array(
            '@type' => 'BreadcrumbList',
            '@id'   => get_permalink() . '#breadcrumb',
            'itemListElement' => array()
        );

        $breadcrumbs['itemListElement'][] = array(
            '@type' => 'ListItem',
            'position' => 1,
            'item' => array(
                '@id' => $site_url,
                'name' => __( 'Home', 'geo-optimizer' )
            )
        );

        // Se tiver categorias
        $categories = get_the_category( $post->ID );
        if ( ! empty( $categories ) ) {
            $breadcrumbs['itemListElement'][] = array(
                '@type' => 'ListItem',
                'position' => 2,
                'item' => array(
                    '@id' => get_category_link( $categories[0]->term_id ),
                    'name' => $categories[0]->name
                )
            );
            $breadcrumbs['itemListElement'][] = array(
                '@type' => 'ListItem',
                'position' => 3,
                'item' => array(
                    '@id' => get_permalink(),
                    'name' => get_the_title()
                )
            );
        } else {
            $breadcrumbs['itemListElement'][] = array(
                '@type' => 'ListItem',
                'position' => 2,
                'item' => array(
                    '@id' => get_permalink(),
                    'name' => get_the_title()
                )
            );
        }
        $data['@graph'][] = $breadcrumbs;

        // --- NOVO: Detecção de Blocos de FAQ para Schema FAQPage ---
        if ( has_blocks( $post->post_content ) ) {
            $blocks = parse_blocks( $post->post_content );
            $faq_items = array();

            foreach ( $blocks as $block ) {
                if ( $block['blockName'] === 'geo-optimizer/ai-faq' ) {
                    $question = isset( $block['attrs']['question'] ) ? $block['attrs']['question'] : '';
                    $answer   = isset( $block['attrs']['answer'] ) ? $block['attrs']['answer'] : '';

                    if ( ! empty( $question ) && ! empty( $answer ) ) {
                        $faq_items[] = array(
                            '@type' => 'Question',
                            'name'  => wp_strip_all_tags( $question ),
                            'acceptedAnswer' => array(
                                '@type' => 'Answer',
                                'text'  => wp_strip_all_tags( $answer )
                            )
                        );
                    }
                }
            }

            if ( ! empty( $faq_items ) ) {
                // Deduplicar FAQs por pergunta (normalizada)
                $unique = array();
                foreach ( $faq_items as $q ) {
                    $key = trim( strtolower( wp_strip_all_tags( $q['name'] ) ) );
                    if ( $key === '' ) continue;
                    if ( ! isset( $unique[ $key ] ) ) {
                        $unique[ $key ] = $q;
                    }
                }
                $faq_items = array_values( $unique );

                if ( ! empty( $faq_items ) ) {
                    $data['@graph'][] = array(
                        '@type' => 'FAQPage',
                        'mainEntity' => $faq_items
                    );
                }
            }
        }

        // Fallback: detectar shortcodes [geo_ai_faq] para incluir no schema FAQPage
        if ( ! isset( $faq_items ) || empty( $faq_items ) ) {
            $pattern = get_shortcode_regex( array( 'geo_ai_faq' ) );
            $found_faqs = array();
            if ( preg_match_all( '/' . $pattern . '/s', $post->post_content, $matches, PREG_SET_ORDER ) ) {
                foreach ( $matches as $m ) {
                    // $m[2] = shortcode name, $m[3] = attributes string, $m[5] = content
                    $attrs = shortcode_parse_atts( $m[3] );
                    $question = isset( $attrs['question'] ) ? $attrs['question'] : '';
                    $answer = isset( $attrs['answer'] ) ? $attrs['answer'] : '';
                    if ( empty( $answer ) && ! empty( $m[5] ) ) {
                        $answer = $m[5];
                    }
                    if ( ! empty( $question ) && ! empty( $answer ) ) {
                        $found_faqs[] = array(
                            '@type' => 'Question',
                            'name'  => wp_strip_all_tags( $question ),
                            'acceptedAnswer' => array(
                                '@type' => 'Answer',
                                'text'  => wp_strip_all_tags( $answer )
                            )
                        );
                    }
                }
            }

            if ( ! empty( $found_faqs ) ) {
                // dedupe found_faqs
                $unique2 = array();
                foreach ( $found_faqs as $q ) {
                    $key = trim( strtolower( wp_strip_all_tags( $q['name'] ) ) );
                    if ( $key === '' ) continue;
                    if ( ! isset( $unique2[ $key ] ) ) {
                        $unique2[ $key ] = $q;
                    }
                }
                $found_faqs = array_values( $unique2 );

                if ( ! empty( $found_faqs ) ) {
                    $data['@graph'][] = array(
                        '@type' => 'FAQPage',
                        'mainEntity' => $found_faqs
                    );
                }
            }
        }

        return apply_filters( 'geo_optimizer_schema_data', $data );
    }
}
