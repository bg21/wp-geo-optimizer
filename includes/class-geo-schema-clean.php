<?php
/**
 * Classe limpa e consolidada para gerar Dados Estruturados (Schema.org) focados em GEO.
 * Arquivo criado para substituir temporariamente versões duplicadas de class-geo-schema.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Schema {

    public function __construct() {
        add_filter( 'wpseo_schema_graph', array( $this, 'integrate_with_yoast' ), 99 );
        add_action( 'wp_head', array( $this, 'output_schema' ), 20 );
        add_action( 'wp_ajax_geo_optimizer_schema_preview', array( $this, 'ajax_schema_preview' ) );
    }

    public function integrate_with_yoast( $graph ) {
        if ( ! is_array( $graph ) ) {
            return $graph;
        }
        global $post;
        if ( ! $post ) return $graph;
        $geo_data = $this->generate_schema_data();
        if ( empty( $geo_data['@graph'] ) ) return $graph;

        $yoast_types = array();
        foreach ( $graph as $node ) {
            if ( isset( $node['@type'] ) ) {
                $t = is_array( $node['@type'] ) ? $node['@type'] : array( $node['@type'] );
                foreach ( $t as $type ) $yoast_types[] = $type;
            }
        }

        foreach ( $geo_data['@graph'] as $geo_node ) {
            $type = $geo_node['@type'] ?? null;
            if ( ! $type ) continue;
            $found = false;
            foreach ( $graph as $key => $yoast_node ) {
                $y_type = isset( $yoast_node['@type'] ) ? ( is_array( $yoast_node['@type'] ) ? $yoast_node['@type'] : array( $yoast_node['@type'] ) ) : array();
                if ( in_array( $type, $y_type, true ) ) {
                    $props = array(
                        'about', 'speakable', 'citation', 'description', 'abstract', 'alternativeHeadline',
                        'offers', 'brand', 'totalTime', 'operatingSystem', 'applicationCategory',
                        'address', 'geo', 'telephone', 'priceRange', 'keywords', 'articleSection',
                        'mainEntityOfPage', 'mainEntity', 'genre'
                    );
                    foreach ( $props as $p ) {
                        if ( ! isset( $geo_node[ $p ] ) ) continue;
                        // FAQPage: soma as perguntas ao FAQ do Yoast (bloco de FAQ do Yoast) sem sobrescrever.
                        if ( 'FAQPage' === $type && 'mainEntity' === $p && ! empty( $graph[ $key ]['mainEntity'] ) && is_array( $graph[ $key ]['mainEntity'] ) ) {
                            $have = array();
                            foreach ( $graph[ $key ]['mainEntity'] as $q ) {
                                if ( is_array( $q ) && isset( $q['name'] ) ) $have[ mb_strtolower( trim( $q['name'] ) ) ] = true;
                            }
                            foreach ( $geo_node['mainEntity'] as $q ) {
                                if ( isset( $q['name'] ) && empty( $have[ mb_strtolower( trim( $q['name'] ) ) ] ) ) {
                                    $graph[ $key ]['mainEntity'][] = $q;
                                }
                            }
                            continue;
                        }
                        $graph[ $key ][ $p ] = $geo_node[ $p ];
                    }
                    $found = true;
                    break;
                }
            }
            if ( ! $found && ! in_array( $type, $yoast_types, true ) ) {
                $graph[] = $geo_node;
            }
        }
        return $graph;
    }

    public function ajax_schema_preview() {
        if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error();
        }
        // Verifica nonce (segurança AJAX)
        if ( ! isset( $_POST['security'] ) || ! check_ajax_referer( 'geo_schema_preview', 'security', false ) ) {
            wp_send_json_error( array( 'message' => 'invalid_nonce' ) );
        }
        $post_id = intval( $_POST['post_id'] ?? 0 );
        global $post; $backup = $post; $post = get_post( $post_id );
        $schema = $this->generate_schema_data();
        $post = $backup;
        wp_send_json_success( $schema );
    }

    public function output_schema() {
        if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Frontend' ) ) return;
        if ( ! is_singular() && ! is_front_page() && ! is_home() ) return;
        $schema_data = $this->generate_schema_data();
        if ( ! empty( $schema_data['@graph'] ) ) {
            echo "\n" . '<script type="application/ld+json" class="geo-optimizer-schema">' . "\n";
            echo json_encode( $schema_data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
            echo "\n" . '</script>' . "\n";
        }
    }

    private function generate_schema_data() {
        global $post;
        if ( ! $post ) return array( '@context' => 'https://schema.org', '@graph' => array() );
        $data = array( '@context' => 'https://schema.org', '@graph' => array() );
        $site_url = untrailingslashit( get_bloginfo( 'url' ) );
        $site_name = get_bloginfo( 'name' );
        $toggles = get_option( 'geo_schema_toggles', array(
            'organization' => '1',
            'localbusiness' => '0',
            'website' => '1',
            'person' => '1',
            'webpage' => '1',
            'breadcrumbs' => '1',
            'faq' => '1',
            'citations' => '1',
        ) );

        // Helper to add node only if unique by a set of keys
        $add_unique = function( &$data, $node, $keys = array('url', '@id', 'name') ) {
            foreach ( $data['@graph'] as $existing ) {
                if ( empty( $existing['@type'] ) || empty( $node['@type'] ) ) continue;
                if ( $existing['@type'] !== $node['@type'] ) continue;
                foreach ( $keys as $k ) {
                    if ( isset( $existing[ $k ] ) && isset( $node[ $k ] ) && $existing[ $k ] === $node[ $k ] ) {
                        return; // duplicate found
                    }
                }
            }
            $data['@graph'][] = $node;
        };

        // Main entity (Article / WebPage)
        $content_type = get_post_meta( $post->ID, '_geo_content_type', true ) ?: 'WebPage';
        $canonical_url = get_permalink();
        $article = array( '@type' => $content_type, '@id' => $canonical_url, 'mainEntityOfPage' => $canonical_url, 'inLanguage' => GEO_Lang::post_bcp47( $post->ID ) );

        $primary_entity = get_post_meta( $post->ID, '_geo_primary_entity', true );
        if ( $primary_entity ) {
            $article['about'] = array( '@type' => 'Thing', 'name' => $primary_entity );
            $pe_url = get_post_meta( $post->ID, '_geo_primary_entity_url', true );
            if ( $pe_url ) $article['about']['sameAs'] = esc_url( $pe_url );
        }

        $fact_sheet = get_post_meta( $post->ID, '_geo_fact_sheet', true );
        $key_claims = get_post_meta( $post->ID, '_geo_key_claims', true );
        $desc_max_len = 160;
        if ( $fact_sheet ) {
            $facts = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $fact_sheet ) ) ) );
            if ( ! empty( $facts ) ) {
                // Remove pontuação final de cada fato para não gerar ".." ao juntar.
                $desc_parts = array_map( function ( $f ) { return rtrim( $f, " 	.!?" ); }, array_slice( $facts, 0, 2 ) );
                $desc_prose = implode( '. ', array_filter( $desc_parts ) ) . '.';
                if ( strlen( $desc_prose ) > $desc_max_len ) {
                    $desc_prose = wp_trim_words( $desc_prose, 25 );
                }
                $article['description'] = sanitize_text_field( $desc_prose );
                if ( count( $facts ) > 2 ) {
                    $article['abstract'] = '• ' . implode( ' • ', array_map( 'sanitize_text_field', $facts ) );
                }
            }
        }
        if ( empty( $article['description'] ) ) {
            $excerpt = has_excerpt( $post->ID ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 );
            if ( ! empty( $excerpt ) ) {
                $article['description'] = sanitize_text_field( substr( $excerpt, 0, $desc_max_len ) );
            } elseif ( $key_claims ) {
                $claims_arr = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $key_claims ) ) ) );
                $first = reset( $claims_arr );
                if ( $first ) $article['description'] = sanitize_text_field( substr( $first, 0, $desc_max_len ) );
            }
        }
        if ( $key_claims ) {
            $claims_arr = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $key_claims ) ) ) );
            if ( ! empty( $claims_arr ) ) {
                $article['mainEntity'] = array_map( function( $c ) {
                    return array( '@type' => 'Claim', 'name' => sanitize_text_field( $c ) );
                }, $claims_arr );
            }
        }

        if ( '1' === get_post_meta( $post->ID, '_geo_is_speakable', true ) ) {
            $config = get_option( 'geo_speakable_config', array(
                'h1' => '.entry-title',
                'faq' => '.geo-ai-faq-question',
                'summary' => '.geo-summary-text',
                'custom' => '.geo-summary-box',
            ) );
            $selectors = array();
            foreach ( array( 'h1', 'faq', 'summary' ) as $k ) {
                if ( ! empty( $config[ $k ] ) ) $selectors[] = $config[ $k ];
            }
            if ( ! empty( $config['custom'] ) ) {
                $custom = preg_split( '/\\r\\n|\\n|\\r|,/', $config['custom'] );
                foreach ( $custom as $c ) { $c = trim( $c ); if ( $c ) $selectors[] = $c; }
            }
            if ( empty( $selectors ) ) $selectors = array( '.entry-title', '.geo-ai-faq-question', '.geo-summary-text', '.geo-summary-box' );
            $article['speakable'] = array( '@type' => 'SpeakableSpecification', 'cssSelector' => array_values( array_unique( $selectors ) ) );
        }

        // Type-specific
        if ( 'Product' === $content_type ) {
            $price = get_post_meta( $post->ID, '_geo_product_price', true );
            $currency = get_post_meta( $post->ID, '_geo_product_currency', true ) ?: 'BRL';
            if ( $price ) $article['offers'] = array( '@type' => 'Offer', 'price' => $price, 'priceCurrency' => $currency, 'availability' => 'https://schema.org/InStock', 'url' => $canonical_url );
            $brand = get_post_meta( $post->ID, '_geo_product_brand', true );
            if ( $brand ) $article['brand'] = array( '@type' => 'Brand', 'name' => $brand );
        } elseif ( 'HowTo' === $content_type ) {
            $time = get_post_meta( $post->ID, '_geo_howto_time', true );
            if ( $time ) $article['totalTime'] = $time;
            $materials = get_post_meta( $post->ID, '_geo_howto_materials', true );
            if ( $materials ) {
                $mat_list = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $materials ) ) ) );
                if ( ! empty( $mat_list ) ) $article['material'] = array_values( array_map( 'sanitize_text_field', $mat_list ) );
            }
            $steps_raw = get_post_meta( $post->ID, '_geo_howto_steps', true );
            if ( $steps_raw ) {
                $steps_list = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r", "", $steps_raw ) ) ) );
                $steps = array();
                foreach ( $steps_list as $i => $line ) {
                    $parts = array_map( 'trim', explode( '|', $line, 2 ) );
                    $name = $parts[0] ?? '';
                    $text = isset( $parts[1] ) && $parts[1] !== '' ? $parts[1] : $name;
                    if ( empty( $text ) ) continue;
                    if ( empty( $name ) ) $name = sprintf( __( 'Step %d', 'geo-optimizer' ), $i + 1 );
                    $steps[] = array( '@type' => 'HowToStep', 'name' => sanitize_text_field( $name ), 'text' => sanitize_text_field( $text ) );
                }
                if ( ! empty( $steps ) ) $article['step'] = $steps;
            }
        } elseif ( 'SoftwareApplication' === $content_type ) {
            $os = get_post_meta( $post->ID, '_geo_soft_os', true );
            $cat = get_post_meta( $post->ID, '_geo_soft_category', true );
            if ( $os ) $article['operatingSystem'] = $os;
            if ( $cat ) $article['applicationCategory'] = $cat;
        } elseif ( 'LocalBusiness' === $content_type ) {
            $article['address'] = array(
                '@type' => 'PostalAddress',
                'streetAddress' => get_post_meta( $post->ID, '_geo_local_address', true ),
                'addressLocality' => get_post_meta( $post->ID, '_geo_local_city', true ),
                'addressRegion' => get_post_meta( $post->ID, '_geo_local_region', true ),
                'postalCode' => get_post_meta( $post->ID, '_geo_local_postcode', true ),
                'addressCountry' => get_post_meta( $post->ID, '_geo_local_country', true ) ?: 'BR',
            );
            $lat = get_post_meta( $post->ID, '_geo_local_lat', true );
            $lng = get_post_meta( $post->ID, '_geo_local_lng', true );
            if ( $lat && $lng ) $article['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => $lat, 'longitude' => $lng );
            $tel = get_post_meta( $post->ID, '_geo_local_tel', true );
            if ( $tel ) $article['telephone'] = $tel;
            $price_range = get_post_meta( $post->ID, '_geo_local_price_range', true );
            if ( $price_range ) $article['priceRange'] = $price_range;
        }

        $keywords = get_post_meta( $post->ID, '_geo_keywords', true );
        if ( $keywords ) $article['keywords'] = array_map( 'trim', explode( ',', $keywords ) );
        $section = get_post_meta( $post->ID, '_geo_article_section', true );
        if ( $section ) $article['articleSection'] = $section;
        $content_tone = get_post_meta( $post->ID, '_geo_content_tone', true );
        if ( $content_tone && in_array( $content_type, array( 'Article', 'NewsArticle' ), true ) ) {
            $article['genre'] = sanitize_text_field( $content_tone );
        }
        // datePublished e dateModified para Article/NewsArticle (freshness para GEO)
        if ( in_array( $content_type, array( 'Article', 'NewsArticle' ), true ) ) {
            $article['datePublished'] = get_the_date( 'c', $post );
            $article['dateModified']  = get_the_modified_date( 'c', $post );
        }

        // primaryImageOfPage / image: imagem em destaque + _geo_image_caption
        $thumb_id = get_post_thumbnail_id( $post->ID );
        if ( $thumb_id ) {
            $img_url = wp_get_attachment_image_url( $thumb_id, 'full' );
            if ( $img_url ) {
                $img_obj = array( '@type' => 'ImageObject', 'url' => esc_url( $img_url ) );
                $src = wp_get_attachment_image_src( $thumb_id, 'full' );
                if ( $src && isset( $src[1], $src[2] ) && $src[1] > 0 && $src[2] > 0 ) {
                    $img_obj['width']  = (int) $src[1];
                    $img_obj['height'] = (int) $src[2];
                }
                $caption = get_post_meta( $post->ID, '_geo_image_caption', true );
                if ( ! empty( $caption ) ) {
                    $img_obj['caption'] = sanitize_text_field( $caption );
                }
                if ( 'WebPage' === $content_type ) {
                    $article['primaryImageOfPage'] = $img_obj;
                } else {
                    $article['image'] = $img_obj;
                }
            }
        }

        // Author: posts = autor do post, páginas = dono/fundador (owner)
        $author_person_id = null;
        if ( ! empty( $toggles['person'] ) && is_singular() ) {
            if ( 'post' === $post->post_type ) {
                $author_id = (int) $post->post_author;
                if ( $author_id ) {
                    $author_person_id = $site_url . '#person-author-' . $author_id;
                }
            } else {
                $org_data = get_option( 'geo_org_data', array() );
                $founder_name = ! empty( $org_data['founder_name'] ) ? trim( $org_data['founder_name'] ) : '';
                if ( $founder_name ) {
                    $author_person_id = $site_url . '#person-owner';
                }
            }
            if ( $author_person_id ) {
                $article['author'] = array( '@id' => $author_person_id );
            }
        }

        if ( ! empty( $toggles['organization'] ) ) {
            $article['publisher'] = array( '@id' => $site_url . '#organization' );
        }

        // Citations
        $citation_items = array();
        $citations = get_post_meta( $post->ID, '_geo_citations', true );
        if ( is_array( $citations ) ) {
            foreach ( $citations as $c ) $citation_items[] = array( '@type' => 'CreativeWork', 'url' => $c['url'], 'name' => $c['name'] );
        }
        if ( preg_match_all( '/\\[geo_source\\b([^\\]]*)\\]/i', $post->post_content, $matches ) ) {
            foreach ( $matches[1] as $at ) {
                $atts = shortcode_parse_atts( $at );
                if ( ! empty( $atts['url'] ) ) $citation_items[] = array( '@type' => 'CreativeWork', 'url' => esc_url( $atts['url'] ), 'name' => $atts['name'] ?? $atts['url'] );
            }
        }
        if ( ! empty( $citation_items ) && ! empty( $toggles['citations'] ) ) {
            $seen = array(); $unique = array();
            foreach ( $citation_items as $ci ) {
                if ( empty( $ci['url'] ) ) continue;
                if ( ! isset( $seen[ $ci['url'] ] ) ) { $seen[ $ci['url'] ] = true; $unique[] = $ci; }
            }
            if ( ! empty( $unique ) ) $article['citation'] = $unique;
        }

        // VideoObject (vídeo embarcado — meta ou auto-detect)
        $video_obj = $this->build_video_object( $post );
        if ( $video_obj ) {
            $video_id = $video_obj['@id'] ?? $canonical_url . '#video';
            $article['video'] = array( '@id' => $video_id );
        }
        if ( count( $article ) > 3 ) $add_unique( $data, $article, array('@id') );
        if ( $video_obj ) $add_unique( $data, $video_obj, array('@id') );

        // FAQPage
        if ( ! empty( $toggles['faq'] ) ) {
            $faq_items = array();
            $post_url = get_permalink( $post->ID );
            $question_index = 0;
            foreach ( GEO_FAQ_Parser::extract( $post->post_content ) as $faq ) {
                $question_index++;
                $question_id = $post_url . '#faq-question-' . $question_index;
                $faq_items[] = array(
                    '@type' => 'Question',
                    '@id' => $question_id,
                    'url' => $question_id,
                    'name' => $faq['question'],
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text' => $faq['answer']
                    )
                );
            }
            if ( ! empty( $faq_items ) ) {
                $faq_page = array(
                    '@type' => 'FAQPage',
                    '@id' => $post_url . '#faqpage',
                    'url' => $post_url,
                    'mainEntity' => $faq_items
                );
                if ( '1' === get_post_meta( $post->ID, '_geo_is_speakable', true ) ) {
                    $config = get_option( 'geo_speakable_config', array( 'faq' => '.geo-ai-faq-question' ) );
                    $faq_sel = ! empty( $config['faq'] ) ? $config['faq'] : '.geo-ai-faq-question';
                    $faq_page['speakable'] = array( '@type' => 'SpeakableSpecification', 'cssSelector' => array( $faq_sel ) );
                }
                $add_unique( $data, $faq_page, array('@type') );
            }
        }

        // Organization (enriquecido com logo, founder, contact, etc.)
        if ( ! empty( $toggles['organization'] ) ) {
            $org = array( '@type' => 'Organization', '@id' => $site_url . '#organization', 'name' => $site_name, 'url' => $site_url );
            $org_same_as = get_option( 'geo_org_same_as', '' );
            if ( ! empty( $org_same_as ) ) {
                $links = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $org_same_as ) ) );
                if ( ! empty( $links ) ) $org['sameAs'] = array_values( array_map( 'esc_url_raw', $links ) );
            }
            $org_data = get_option( 'geo_org_data', array() );
            $logo_obj = $this->build_logo_image_object( $org_data );
            if ( $logo_obj ) {
                $org['logo'] = $logo_obj;
            }
            if ( ! empty( $org_data['description'] ) ) {
                $org['description'] = sanitize_text_field( $org_data['description'] );
            } else {
                $site_desc = get_bloginfo( 'description' );
                if ( ! empty( $site_desc ) ) $org['description'] = $site_desc;
            }
            if ( ! empty( $org_data['founding_date'] ) ) $org['foundingDate'] = sanitize_text_field( $org_data['founding_date'] );
            if ( ! empty( $org_data['email'] ) && is_email( $org_data['email'] ) ) $org['email'] = sanitize_email( $org_data['email'] );
            if ( ! empty( $org_data['telephone'] ) ) $org['telephone'] = sanitize_text_field( $org_data['telephone'] );
            $contact_point = $this->build_contact_point( $org_data['email'] ?? '', $org_data['telephone'] ?? '', $this->parse_area_served_option() );
            if ( $contact_point ) {
                $org['contactPoint'] = $contact_point;
            }
            if ( ! empty( $org_data['legal_name'] ) ) $org['legalName'] = sanitize_text_field( $org_data['legal_name'] );
            if ( ! empty( $org_data['founder_name'] ) ) {
                $founder = array( '@type' => 'Person', 'name' => sanitize_text_field( $org_data['founder_name'] ) );
                if ( ! empty( $org_data['founder_url'] ) && filter_var( $org_data['founder_url'], FILTER_VALIDATE_URL ) ) {
                    $founder['url'] = esc_url_raw( $org_data['founder_url'] );
                }
                $org['founder'] = $founder;
            }
            // Organization: apenas makesOffer (serviceType não é válido para Organization no Schema.org)
            $services_data = $this->parse_services_option();
            if ( ! empty( $services_data['offers'] ) ) {
                $org['makesOffer'] = $services_data['offers'];
            }
            $area_served = $this->parse_area_served_option();
            if ( ! empty( $area_served ) ) {
                $org['areaServed'] = $area_served;
            }
            $add_unique( $data, $org, array( '@id' ) );
        }

        // LocalBusiness (enriquecido com logo, descrição, serviços)
        if ( ! empty( $toggles['localbusiness'] ) ) {
            $local_global = get_option( 'geo_local_business_data', array() );
            $local = array(
                '@type'       => 'LocalBusiness',
                '@id'         => $site_url . '#localbusiness',
                'name'        => $site_name,
                'url'         => $site_url,
                'address'     => array(
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $local_global['address'] ?? '',
                    'addressLocality' => $local_global['city'] ?? '',
                    'addressRegion'   => $local_global['region'] ?? '',
                    'postalCode'      => $local_global['postcode'] ?? '',
                    'addressCountry'  => $local_global['country'] ?? 'BR',
                ),
                'telephone'   => $local_global['telephone'] ?? '',
                'priceRange'  => $local_global['priceRange'] ?? '',
            );
            if ( ! empty( $local_global['lat'] ) && ! empty( $local_global['lng'] ) ) {
                $local['geo'] = array( '@type' => 'GeoCoordinates', 'latitude' => $local_global['lat'], 'longitude' => $local_global['lng'] );
                $local['hasMap'] = 'https://www.google.com/maps?q=' . $local_global['lat'] . ',' . $local_global['lng'];
            }
            $org_data = get_option( 'geo_org_data', array() );
            $logo_obj = $this->build_logo_image_object( $org_data );
            if ( $logo_obj ) {
                $local['logo'] = $logo_obj;
            }
            if ( ! empty( $org_data['description'] ) ) {
                $local['description'] = sanitize_text_field( $org_data['description'] );
            } else {
                $site_desc = get_bloginfo( 'description' );
                if ( ! empty( $site_desc ) ) $local['description'] = $site_desc;
            }
            $org_same_as = get_option( 'geo_org_same_as', '' );
            if ( ! empty( $org_same_as ) ) {
                $links = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $org_same_as ) ) );
                if ( ! empty( $links ) ) $local['sameAs'] = array_values( array_map( 'esc_url_raw', $links ) );
            }
            $services_data = $this->parse_services_option();
            if ( ! empty( $services_data['names'] ) ) {
                $local['serviceType'] = $services_data['names'];
            }
            if ( ! empty( $services_data['offers'] ) ) {
                $local['makesOffer'] = $services_data['offers'];
            }
            $area_served = $this->parse_area_served_option();
            if ( ! empty( $area_served ) ) {
                $local['areaServed'] = $area_served;
            }
            $opening_hours = $this->parse_opening_hours_option();
            if ( ! empty( $opening_hours ) ) {
                $local['openingHoursSpecification'] = $opening_hours;
            }
            $local_email = $org_data['email'] ?? '';
            $local_tel = $local_global['telephone'] ?? $org_data['telephone'] ?? '';
            $contact_point = $this->build_contact_point( $local_email, $local_tel, $area_served );
            if ( $contact_point ) {
                $local['contactPoint'] = $contact_point;
            }
            $add_unique( $data, $local, array( '@id' ) );
        }

        // WebSite (SearchAction / Sitelinks SearchBox)
        if ( ! empty( $toggles['website'] ) ) {
            $search_template = get_option( 'geo_search_url_template', '/?s={search_term_string}' );
            $search_url = home_url( $search_template );
            if ( strpos( $search_url, '{search_term_string}' ) === false ) {
                $search_url = trailingslashit( $site_url ) . ltrim( $search_template, '/' );
            }
            $add_unique( $data, array(
                '@type' => 'WebSite',
                '@id'   => $site_url . '#website',
                'name'  => $site_name,
                'url'   => $site_url,
                'inLanguage' => GEO_Lang::bcp47( GEO_Lang::current_slug() ),
                'potentialAction' => array(
                    '@type'       => 'SearchAction',
                    'target'      => array( '@type' => 'EntryPoint', 'urlTemplate' => $search_url ),
                    'query-input' => 'required name=search_term_string',
                ),
            ), array('@id') );
        }

        // Person (Author/Owner) — posts: autor do post | páginas: dono/fundador
        if ( ! empty( $toggles['person'] ) && is_singular() ) {
            if ( 'post' === $post->post_type ) {
                $author_id = (int) $post->post_author;
                if ( $author_id ) {
                    $person = array(
                        '@type'       => 'Person',
                        '@id'         => $site_url . '#person-author-' . $author_id,
                        'name'        => get_the_author_meta( 'display_name', $author_id ),
                        'url'         => get_author_posts_url( $author_id ),
                        'description' => get_the_author_meta( 'description', $author_id ),
                    );
                    $job_title = get_user_meta( $author_id, 'geo_job_title', true );
                    if ( ! empty( $job_title ) ) $person['jobTitle'] = sanitize_text_field( $job_title );
                    $same_as_urls = array();
                    $same_as = get_user_meta( $author_id, 'geo_author_same_as', true );
                    if ( ! empty( $same_as ) ) {
                        $lines = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $same_as ) ) );
                        foreach ( $lines as $line ) {
                            if ( ! preg_match( '/^https?:\/\//i', $line ) ) $line = 'https://' . $line;
                            if ( filter_var( $line, FILTER_VALIDATE_URL ) ) $same_as_urls[] = esc_url_raw( $line );
                        }
                    }
                    $linkedin = get_user_meta( $author_id, 'geo_linkedin', true );
                    if ( ! empty( $linkedin ) && filter_var( $linkedin, FILTER_VALIDATE_URL ) ) $same_as_urls[] = esc_url_raw( $linkedin );
                    $geo_same_as = get_user_meta( $author_id, 'geo_same_as', true );
                    if ( ! empty( $geo_same_as ) ) {
                        $lines = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $geo_same_as ) ) );
                        foreach ( $lines as $line ) {
                            if ( ! preg_match( '/^https?:\/\//i', $line ) ) $line = 'https://' . $line;
                            if ( filter_var( $line, FILTER_VALIDATE_URL ) ) $same_as_urls[] = esc_url_raw( $line );
                        }
                    }
                    if ( ! empty( $same_as_urls ) ) $person['sameAs'] = array_values( array_unique( $same_as_urls ) );
                    $knows_about = get_user_meta( $author_id, 'geo_knows_about', true );
                    if ( ! empty( $knows_about ) ) {
                        $topics = array_filter( array_map( 'trim', explode( ',', $knows_about ) ) );
                        if ( ! empty( $topics ) ) $person['knowsAbout'] = array_values( $topics );
                    }
                    $add_unique( $data, $person, array( '@id' ) );
                }
            } else {
                $org_data = get_option( 'geo_org_data', array() );
                $founder_name = ! empty( $org_data['founder_name'] ) ? trim( $org_data['founder_name'] ) : '';
                if ( $founder_name ) {
                    $person = array(
                        '@type' => 'Person',
                        '@id'   => $site_url . '#person-owner',
                        'name'  => sanitize_text_field( $founder_name ),
                    );
                    if ( ! empty( $org_data['founder_url'] ) && filter_var( $org_data['founder_url'], FILTER_VALIDATE_URL ) ) {
                        $person['url'] = esc_url_raw( $org_data['founder_url'] );
                    }
                    if ( ! empty( $org_data['founder_same_as'] ) ) {
                        $lines = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $org_data['founder_same_as'] ) ) );
                        $urls = array();
                        foreach ( $lines as $line ) {
                            if ( ! preg_match( '/^https?:\/\//i', $line ) ) $line = 'https://' . $line;
                            if ( filter_var( $line, FILTER_VALIDATE_URL ) ) $urls[] = esc_url_raw( $line );
                        }
                        if ( ! empty( $urls ) ) $person['sameAs'] = array_values( $urls );
                    }
                    $add_unique( $data, $person, array( '@id' ) );
                }
            }
        }

        // BreadcrumbList (hierárquico: Home → categorias/ancestors → atual)
        if ( ! empty( $toggles['breadcrumbs'] ) ) {
            $items = array();
            $pos   = 1;
            $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => 'Home', 'item' => $site_url );
            if ( is_singular() ) {
                if ( 'post' === $post->post_type ) {
                    $cats = get_the_category( $post->ID );
                    if ( ! empty( $cats ) ) {
                        $cat = $cats[0];
                        $ancestors = get_ancestors( $cat->term_id, 'category' );
                        $ancestors = array_reverse( $ancestors );
                        foreach ( $ancestors as $aid ) {
                            $t = get_term( $aid, 'category' );
                            if ( $t && ! is_wp_error( $t ) ) {
                                $link = get_term_link( $t );
                                if ( ! is_wp_error( $link ) ) {
                                    $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $t->name, 'item' => $link );
                                }
                            }
                        }
                        $link = get_term_link( $cat );
                        if ( ! is_wp_error( $link ) ) {
                            $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $cat->name, 'item' => $link );
                        }
                    }
                } elseif ( is_post_type_hierarchical( $post->post_type ) ) {
                    $ancestors = array_reverse( get_post_ancestors( $post->ID ) );
                    foreach ( $ancestors as $aid ) {
                        $p = get_post( $aid );
                        if ( $p ) {
                            $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $p->post_title, 'item' => get_permalink( $p ) );
                        }
                    }
                } elseif ( 'page' !== $post->post_type ) {
                    // Tipos próprios com arquivo (ex.: Cases): Home → Arquivo → item.
                    $type_object  = get_post_type_object( $post->post_type );
                    $archive_link = $type_object && $type_object->has_archive ? get_post_type_archive_link( $post->post_type ) : '';
                    if ( $archive_link ) {
                        $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $type_object->labels->name, 'item' => $archive_link );
                    }
                }
                $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => get_the_title(), 'item' => get_permalink() );
            }
            if ( ! empty( $items ) ) $add_unique( $data, array( '@type' => 'BreadcrumbList', 'itemListElement' => $items ), array('@type') );
        }

        // Final dedupe por assinatura JSON (protege contra múltiplas entradas idênticas geradas em chamadas repetidas)
        $unique_graph = array();
        $seen = array();
        foreach ( $data['@graph'] as $node ) {
            $sig = md5( wp_json_encode( $node ) );
            if ( ! isset( $seen[ $sig ] ) ) {
                $seen[ $sig ] = true;
                $unique_graph[] = $node;
            }
        }
        $data['@graph'] = $unique_graph;

        return $data;
    }

    /**
     * Build ContactPoint schema from email and/or telephone.
     *
     * @param string $email    Email address.
     * @param string $telephone Telephone number.
     * @param array  $area_served Optional areaServed from parse_area_served_option().
     * @return array|null ContactPoint array or null if no contact info.
     */
    private function build_contact_point( $email, $telephone, $area_served = array() ) {
        $email    = trim( $email ?? '' );
        $telephone = trim( $telephone ?? '' );
        if ( empty( $email ) && empty( $telephone ) ) {
            return null;
        }
        $cp = array(
            '@type'       => 'ContactPoint',
            'contactType' => 'customer support',
        );
        if ( ! empty( $email ) && is_email( $email ) ) {
            $cp['email'] = sanitize_email( $email );
        }
        if ( ! empty( $telephone ) ) {
            $cp['telephone'] = sanitize_text_field( $telephone );
        }
        if ( ! empty( $area_served ) ) {
            $first = reset( $area_served );
            if ( isset( $first['name'] ) ) {
                $cp['areaServed'] = $first['name'];
            }
        }
        return $cp;
    }

    /**
     * Build ImageObject for logo with width and height (recommended for GEO/LLMs).
     *
     * @param array $org_data geo_org_data option.
     * @return array|null ImageObject array or null if no logo.
     */
    private function build_logo_image_object( $org_data ) {
        $org_data = is_array( $org_data ) ? $org_data : array();
        $logo_url = null;
        $logo_id  = null;
        if ( ! empty( $org_data['logo'] ) && filter_var( $org_data['logo'], FILTER_VALIDATE_URL ) ) {
            $logo_url = esc_url_raw( $org_data['logo'] );
        } elseif ( has_custom_logo() ) {
            $logo_id = get_theme_mod( 'custom_logo' );
            if ( $logo_id ) {
                $logo_url = wp_get_attachment_image_url( $logo_id, 'full' );
            }
        }
        if ( empty( $logo_url ) ) {
            return null;
        }
        $width  = 512;
        $height = 128;
        if ( $logo_id ) {
            $src = wp_get_attachment_image_src( $logo_id, 'full' );
            if ( $src && isset( $src[1], $src[2] ) && $src[1] > 0 && $src[2] > 0 ) {
                $width  = (int) $src[1];
                $height = (int) $src[2];
            }
        }
        return array(
            '@type'  => 'ImageObject',
            'url'    => $logo_url,
            'width'  => $width,
            'height' => $height,
        );
    }

    /**
     * Build VideoObject from meta ou auto-detect (YouTube, Vimeo) no conteúdo.
     *
     * @param WP_Post $post Post object.
     * @return array|null VideoObject array or null.
     */
    private function build_video_object( $post ) {
        $embed_url = get_post_meta( $post->ID, '_geo_video_embed_url', true );
        $name      = get_post_meta( $post->ID, '_geo_video_name', true );
        $desc      = get_post_meta( $post->ID, '_geo_video_description', true );
        $thumb     = get_post_meta( $post->ID, '_geo_video_thumbnail', true );
        $content_url = get_post_meta( $post->ID, '_geo_video_content_url', true );
        if ( empty( $embed_url ) ) {
            if ( preg_match( '/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $post->post_content, $m ) ) {
                $embed_url = 'https://www.youtube.com/embed/' . $m[1];
                if ( empty( $thumb ) ) $thumb = 'https://img.youtube.com/vi/' . $m[1] . '/maxresdefault.jpg';
            } elseif ( preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/', $post->post_content, $m ) ) {
                $embed_url = 'https://player.vimeo.com/video/' . $m[1];
            }
        }
        if ( empty( $embed_url ) || ! filter_var( $embed_url, FILTER_VALIDATE_URL ) ) {
            return null;
        }
        $post_url = get_permalink( $post->ID );
        $video = array(
            '@type'    => 'VideoObject',
            '@id'      => $post_url . '#video',
            'embedUrl' => esc_url_raw( $embed_url ),
        );
        if ( ! empty( $name ) ) $video['name'] = sanitize_text_field( $name );
        else $video['name'] = get_the_title( $post );
        if ( ! empty( $desc ) ) $video['description'] = sanitize_text_field( $desc );
        elseif ( ! empty( $post->post_excerpt ) ) $video['description'] = wp_trim_words( $post->post_excerpt, 30 );
        if ( ! empty( $thumb ) && filter_var( $thumb, FILTER_VALIDATE_URL ) ) $video['thumbnailUrl'] = esc_url_raw( $thumb );
        if ( ! empty( $content_url ) && filter_var( $content_url, FILTER_VALIDATE_URL ) ) $video['contentUrl'] = esc_url_raw( $content_url );
        return $video;
    }

    /**
     * Parse geo_services option into serviceType names and makesOffer array.
     *
     * @return array{names: string[], offers: array[]}
     */
    private function parse_services_option() {
        $raw   = get_option( 'geo_services', '' );
        $lines = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $raw ) ) );
        $names  = array();
        $offers = array();
        foreach ( $lines as $line ) {
            if ( empty( $line ) ) {
                continue;
            }
            $parts = explode( '|', $line, 2 );
            $name = trim( sanitize_text_field( $parts[0] ) );
            if ( empty( $name ) ) {
                continue;
            }
            $names[] = $name;
            $url = isset( $parts[1] ) ? trim( $parts[1] ) : '';
            if ( ! empty( $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) {
                $offers[] = array(
                    '@type' => 'Offer',
                    'itemOffered' => array(
                        '@type' => 'Service',
                        'name'  => $name,
                    ),
                    'url' => esc_url( $url ),
                );
            }
        }
        return array( 'names' => $names, 'offers' => $offers );
    }

    /**
     * Parse geo_local_opening_hours option into openingHoursSpecification array.
     * Format: one line per spec — "dayOfWeek|opens|closes"
     * Example: "Monday,Tuesday,Wednesday,Thursday,Friday|09:00|18:00"
     *          "Saturday|10:00|14:00"
     * Supports "Monday-Friday" as day range.
     *
     * @return array
     */
    private function parse_opening_hours_option() {
        $raw    = get_option( 'geo_local_opening_hours', '' );
        $lines  = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $raw ) ) );
        $days   = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
        $result = array();
        foreach ( $lines as $line ) {
            $parts = array_map( 'trim', explode( '|', $line, 3 ) );
            if ( count( $parts ) < 3 || empty( $parts[0] ) || empty( $parts[1] ) || empty( $parts[2] ) ) {
                continue;
            }
            $day_str = $parts[0];
            $opens   = preg_replace( '/[^0-9:]/', '', $parts[1] );
            $closes  = preg_replace( '/[^0-9:]/', '', $parts[2] );
            if ( empty( $opens ) || empty( $closes ) ) {
                continue;
            }
            if ( strlen( $opens ) === 4 ) {
                $opens = substr( $opens, 0, 2 ) . ':' . substr( $opens, 2, 2 );
            }
            if ( strlen( $closes ) === 4 ) {
                $closes = substr( $closes, 0, 2 ) . ':' . substr( $closes, 2, 2 );
            }
            $day_list   = array();
            $days_lower = array_map( 'strtolower', $days );
            $tokens     = array_map( 'trim', explode( ',', $day_str ) );
            foreach ( $tokens as $t ) {
                if ( preg_match( '/^([A-Za-z]+)\s*-\s*([A-Za-z]+)$/i', $t, $m ) ) {
                    $start = array_search( strtolower( $m[1] ), $days_lower, true );
                    $end   = array_search( strtolower( $m[2] ), $days_lower, true );
                    if ( false !== $start && false !== $end && $start <= $end ) {
                        for ( $i = $start; $i <= $end; $i++ ) {
                            $day_list[] = $days[ $i ];
                        }
                    }
                } else {
                    $idx = array_search( strtolower( $t ), $days_lower, true );
                    if ( false !== $idx ) {
                        $day_list[] = $days[ $idx ];
                    }
                }
            }
            if ( empty( $day_list ) ) {
                continue;
            }
            $result[] = array(
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => array_values( array_unique( $day_list ) ),
                'opens'     => $opens,
                'closes'     => $closes,
            );
        }
        return $result;
    }

    /**
     * Parse geo_area_served option into areaServed schema array.
     * Countries become Country type; regions become Place.
     *
     * @return array
     */
    private function parse_area_served_option() {
        $raw   = get_option( 'geo_area_served', '' );
        $lines = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $raw ) ) );
        $countries = array(
            'portugal' => 'Portugal',
            'brasil'   => 'Brasil',
            'brazil'   => 'Brasil',
            'espanha'  => 'Espanha',
            'spain'    => 'Espanha',
            'frança'   => 'França',
            'france'   => 'França',
            'itália'   => 'Itália',
            'italy'    => 'Itália',
            'estados unidos' => 'Estados Unidos',
            'united states'  => 'Estados Unidos',
            'usa'      => 'Estados Unidos',
            'uk'       => 'Reino Unido',
            'reino unido' => 'Reino Unido',
            'united kingdom' => 'Reino Unido',
            'alemania' => 'Alemanha',
            'germany'  => 'Alemanha',
            'argentina'=> 'Argentina',
            'méxico'   => 'México',
            'mexico'   => 'México',
            'colômbia' => 'Colômbia',
            'colombia' => 'Colômbia',
            'chile'    => 'Chile',
            'peru'     => 'Peru',
            'angola'   => 'Angola',
            'moçambique' => 'Moçambique',
            'mozambique' => 'Moçambique',
        );
        $result = array();
        foreach ( $lines as $line ) {
            $line = trim( sanitize_text_field( $line ) );
            if ( empty( $line ) ) {
                continue;
            }
            $key = strtolower( $line );
            if ( isset( $countries[ $key ] ) ) {
                $result[] = array( '@type' => 'Country', 'name' => $countries[ $key ] );
            } else {
                $result[] = array( '@type' => 'Place', 'name' => $line );
            }
        }
        return $result;
    }
}

