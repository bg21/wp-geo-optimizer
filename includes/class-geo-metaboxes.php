<?php
/**
 * Gerencia os campos personalizados (Meta Boxes) no editor de posts.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Metaboxes {

    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_meta_boxes' ) );
    }

    /**
     * Registra a Meta Box de GEO
     */
    public function register_meta_boxes() {
        add_meta_box(
            'geo_optimizer_box',
            esc_html__( 'GEO Optimizer - Dados para IA', 'geo-optimizer' ),
            array( $this, 'render_meta_box' ),
            array( 'post', 'page' ),
            'normal',
            'high'
        );
    }

    /**
     * Renderiza o conteúdo da Meta Box
     */
    public function render_meta_box( $post ) {
        // Nonce para segurança
        wp_nonce_field( 'geo_optimizer_save', 'geo_optimizer_nonce' );

        $fact_sheet = get_post_meta( $post->ID, '_geo_fact_sheet', true );
        $is_speakable = get_post_meta( $post->ID, '_geo_is_speakable', true );
        $citations = get_post_meta( $post->ID, '_geo_citations_raw', true );
        $reviewed_by = get_post_meta( $post->ID, '_geo_reviewed_by', true );
        $last_fact_checked = get_post_meta( $post->ID, '_geo_last_fact_checked', true );
        $image_caption = get_post_meta( $post->ID, '_geo_image_caption', true );
        $primary_entity = get_post_meta( $post->ID, '_geo_primary_entity', true );
        $primary_entity_url = get_post_meta( $post->ID, '_geo_primary_entity_url', true );
        $key_claims = get_post_meta( $post->ID, '_geo_key_claims', true );
        $content_type = get_post_meta( $post->ID, '_geo_content_type', true );
        $org_same_as_override = get_post_meta( $post->ID, '_geo_org_same_as_override', true );

        // Se for a página inicial (Front Page) e não houver tipo definido, use WebPage
        $is_front = ( (int) get_option( 'page_on_front' ) === (int) $post->ID );
        if ( $is_front && empty( $content_type ) ) {
            $content_type = 'WebPage';
        }

        // Se for a página inicial e não houver Entidade Principal preenchida, preencha com o nome do site
        if ( $is_front && empty( $primary_entity ) ) {
            $primary_entity = get_bloginfo( 'name' );
        }

        ?>
        <div class="geo-metabox-content">
            <!-- Snippet Viewer (Novo) -->
            <div id="geo-snippet-viewer" style="background: #fff; border: 1px solid #ddd; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-family: arial, sans-serif;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 style="margin: 0; color: #202124; font-size: 14px;"><?php esc_html_e( 'Prévia do Snippet (Google/IA)', 'geo-optimizer' ); ?></h4>
                    <button type="button" id="geo-llm-preview-btn" class="button button-secondary"><?php esc_html_e( 'Ver como LLM (IA)', 'geo-optimizer' ); ?></button>
                </div>
                <div id="google-preview" style="max-width: 600px;">
                    <div style="color: #202124; font-size: 18px; margin-bottom: 3px; cursor: pointer;">Título do seu post aparecerá aqui</div>
                    <div style="color: #4d5156; font-size: 14px; line-height: 1.58;" id="snippet-preview-text">
                        Comece a preencher o Fact-Sheet ou o FAQ para ver a mágica acontecer...
                    </div>
                </div>
            </div>
            
            <p>
                <label for="geo_content_type"><strong><?php esc_html_e( 'Tipo de Conteúdo (Schema):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Como a IA deve classificar este conteúdo?', 'geo-optimizer' ); ?></span>
                <select id="geo_content_type" name="geo_content_type" style="width:100%; margin-top:10px;">
                    <option value="Article" <?php selected( $content_type, 'Article' ); ?>><?php esc_html_e( 'Artigo / Post de Blog', 'geo-optimizer' ); ?></option>
                    <option value="WebPage" <?php selected( $content_type, 'WebPage' ); ?>><?php esc_html_e( 'Página Web (WebPage)', 'geo-optimizer' ); ?></option>
                    <option value="Product" <?php selected( $content_type, 'Product' ); ?>><?php esc_html_e( 'Produto / Serviço', 'geo-optimizer' ); ?></option>
                    <option value="SoftwareApplication" <?php selected( $content_type, 'SoftwareApplication' ); ?>><?php esc_html_e( 'Software / App / Ferramenta', 'geo-optimizer' ); ?></option>
                    <option value="HowTo" <?php selected( $content_type, 'HowTo' ); ?>><?php esc_html_e( 'Tutorial / Como Fazer (HowTo)', 'geo-optimizer' ); ?></option>
                </select>
            </p>

            <?php $content_tone = get_post_meta( $post->ID, '_geo_content_tone', true ) ?: 'Objective'; ?>
            <p>
                <label for="geo_content_tone"><strong><?php esc_html_e( 'Tom e Natureza do Conteúdo:', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Sinalize se este é um fato objetivo, uma análise ou opinião.', 'geo-optimizer' ); ?></span>
                <select id="geo_content_tone" name="geo_content_tone" style="width:100%; margin-top:10px;">
                    <option value="Objective" <?php selected( $content_tone, 'Objective' ); ?>><?php esc_html_e( 'Objetivo (Fatos e Pesquisa)', 'geo-optimizer' ); ?></option>
                    <option value="Analytical" <?php selected( $content_tone, 'Analytical' ); ?>><?php esc_html_e( 'Analítico (Análise de Especialista)', 'geo-optimizer' ); ?></option>
                    <option value="Tutorial" <?php selected( $content_tone, 'Tutorial' ); ?>><?php esc_html_e( 'Prático (Tutorial/Passo-a-passo)', 'geo-optimizer' ); ?></option>
                    <option value="Subjective" <?php selected( $content_tone, 'Subjective' ); ?>><?php esc_html_e( 'Subjetivo (Opinião/Editorial)', 'geo-optimizer' ); ?></option>
                </select>
            </p>

            <!-- Campos Específicos (Dinâmicos via JS no analyzer) -->
            <div id="geo-special-fields" style="background: #f9f9f9; padding: 10px; border: 1px solid #ddd; border-radius: 4px; margin-top: 10px; display: none;">
                
                <!-- Produto -->
                <div class="geo-field-group geo-type-Product" style="display:none;">
                    <label><strong><?php esc_html_e( 'Preço:', 'geo-optimizer' ); ?></strong></label>
                    <input type="text" name="geo_product_price" value="<?php echo esc_attr( get_post_meta($post->ID, '_geo_product_price', true) ); ?>" placeholder="29.90" style="width:100%;">
                    <label><strong><?php esc_html_e( 'Moeda (ISO):', 'geo-optimizer' ); ?></strong></label>
                    <input type="text" name="geo_product_currency" value="<?php echo esc_attr( get_post_meta($post->ID, '_geo_product_currency', true) ?: 'BRL' ); ?>" style="width:100%;">
                </div>

                <!-- Software -->
                <div class="geo-field-group geo-type-SoftwareApplication" style="display:none;">
                    <label><strong><?php esc_html_e( 'Sistema Operacional:', 'geo-optimizer' ); ?></strong></label>
                    <input type="text" name="geo_soft_os" value="<?php echo esc_attr( get_post_meta($post->ID, '_geo_soft_os', true) ?: 'Web, iOS, Android' ); ?>" style="width:100%;">
                    <label><strong><?php esc_html_e( 'Categoria do App:', 'geo-optimizer' ); ?></strong></label>
                    <input type="text" name="geo_soft_category" value="<?php echo esc_attr( get_post_meta($post->ID, '_geo_soft_category', true) ?: 'BusinessApplication' ); ?>" style="width:100%;">
                </div>

                <!-- HowTo -->
                <div class="geo-field-group geo-type-HowTo" style="display:none;">
                    <label><strong><?php esc_html_e( 'Tempo Total (ISO 8601):', 'geo-optimizer' ); ?></strong></label>
                    <input type="text" name="geo_howto_time" value="<?php echo esc_attr( get_post_meta($post->ID, '_geo_howto_time', true) ?: 'PT15M' ); ?>" placeholder="PT15M (15 min)" style="width:100%;">
                </div>
            </div>

            <script>
                jQuery(document).ready(function($) {
                    function toggleGeoFields() {
                        var type = $('#geo_content_type').val();
                        $('#geo-special-fields').show();
                        $('.geo-field-group').hide();
                        $('.geo-type-' + type).show();
                        if (type === 'Article') $('#geo-special-fields').hide();
                    }
                    $('#geo_content_type').on('change', toggleGeoFields);
                    toggleGeoFields();
                });
            </script>

            <p>
                <label for="geo_primary_entity"><strong><?php esc_html_e( 'Entidade Principal (Assunto):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Sobre o que exatamente é este conteúdo? (Ex: iPhone 15 Pro, Estratégia de SEO 2024)', 'geo-optimizer' ); ?></span>
                <input type="text" id="geo_primary_entity" name="geo_primary_entity" value="<?php echo esc_attr( $primary_entity ); ?>" style="width:100%; margin-top:10px;">
            </p>

            <p>
                <label for="geo_org_same_as_override"><strong><?php esc_html_e( 'Organization sameAs (override por página, uma URL por linha):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Opcional: URLs oficiais para a organização (LinkedIn, Wikipedia). Substitui a configuração global para esta página.', 'geo-optimizer' ); ?></span>
                <textarea id="geo_org_same_as_override" name="geo_org_same_as_override" rows="2" style="width:100%; margin-top:10px;"><?php echo esc_textarea( $org_same_as_override ); ?></textarea>
            </p>

            <p>
                <label for="geo_primary_entity_url"><strong><?php esc_html_e( 'URL da Entidade (Wikipedia/Wikidata):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Link para a entidade na Wikipedia para remover ambiguidade (Wikificação).', 'geo-optimizer' ); ?></span>
                <input type="url" id="geo_primary_entity_url" name="geo_primary_entity_url" value="<?php echo esc_attr( $primary_entity_url ); ?>" placeholder="https://pt.wikipedia.org/wiki/Entidade" style="width:100%; margin-top:10px;">
            </p>

            <p>
                <label for="geo_fact_sheet"><strong><?php esc_html_e( 'Fatos Principais (AI Fact-Sheet):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Liste 3 a 5 fatos cruciais deste post. IAs usam isso para gerar resumos precisos.', 'geo-optimizer' ); ?></span>
                <textarea id="geo_fact_sheet" name="geo_fact_sheet" rows="5" style="width:100%; margin-top:10px;"><?php echo esc_textarea( $fact_sheet ); ?></textarea>
            </p>

            <p>
                <label for="geo_image_caption"><strong><?php esc_html_e( 'Legenda Multimodal para IA (Imagens):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Descrição visual detalhada da imagem de destaque para IAs de visão (ex: GPT-4o, Gemini).', 'geo-optimizer' ); ?></span>
                <textarea id="geo_image_caption" name="geo_image_caption" rows="2" style="width:100%; margin-top:10px;"><?php echo esc_textarea( $image_caption ); ?></textarea>
            </p>

            <p>
                <label for="geo_key_claims"><strong><?php esc_html_e( 'Afirmações Principais (Key Claims):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Liste as 3 principais descobertas ou declarações diretas (ex: "O PIB cresceu 2%"). Uma por linha.', 'geo-optimizer' ); ?></span>
                <textarea id="geo_key_claims" name="geo_key_claims" rows="3" style="width:100%; margin-top:10px;"><?php echo esc_textarea( $key_claims ); ?></textarea>
            </p>

            <p>
                <input type="checkbox" id="geo_is_speakable" name="geo_is_speakable" value="1" <?php checked( $is_speakable, '1' ); ?>>
                <label for="geo_is_speakable"><strong><?php esc_html_e( 'Habilitar Otimização para Voz (Speakable)', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Marca os fatos principais para serem lidos por assistentes de voz (Alexa, Google Assistant).', 'geo-optimizer' ); ?></span>
            </p>

            <p>
                <label for="geo_last_fact_checked"><strong><?php esc_html_e( 'Última Verificação de Fatos:', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Data em que as informações deste post foram validadas pela última vez.', 'geo-optimizer' ); ?></span>
                <input type="date" id="geo_last_fact_checked" name="geo_last_fact_checked" value="<?php echo esc_attr( $last_fact_checked ); ?>" style="width:100%; margin-top:10px;">
            </p>

            <p>
                <label for="geo_reviewed_by"><strong><?php esc_html_e( 'Revisado por (Autoridade):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Nome do especialista que revisou este conteúdo para garantir precisão.', 'geo-optimizer' ); ?></span>
                <input type="text" id="geo_reviewed_by" name="geo_reviewed_by" value="<?php echo esc_attr( $reviewed_by ); ?>" style="width:100%; margin-top:10px;">
            </p>

            <p>
                <label for="geo_citations"><strong><?php esc_html_e( 'Fontes e Citações (Autoridade):', 'geo-optimizer' ); ?></strong></label><br>
                <span class="description"><?php esc_html_e( 'Adicione as fontes citadas (uma por linha). Formato: Nome - URL ou apenas a URL.', 'geo-optimizer' ); ?></span>
                <textarea id="geo_citations" name="geo_citations" rows="3" style="width:100%; margin-top:10px;"><?php echo esc_textarea( $citations ); ?></textarea>
            </p>

            <!-- LLM Preview Modal -->
            <div id="geo-llm-modal" style="display:none; position:fixed; z-index:10000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.7);">
                <div style="background:#fff; margin:5% auto; padding:20px; width:80%; max-height:80%; overflow-y:auto; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.5);">
                    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:20px;">
                        <h2 style="margin:0;"><?php esc_html_e( 'LLM-View: O que a IA enxerga', 'geo-optimizer' ); ?></h2>
                        <span id="close-geo-modal" style="cursor:pointer; font-size:24px;">&times;</span>
                    </div>
                    <div id="geo-llm-content" style="font-family: monospace; background:#f4f4f4; padding:20px; white-space: pre-wrap; border-radius:5px;">
                        <!-- Conteúdo será injetado via JS -->
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Salva os dados da Meta Box
     */
    public function save_meta_boxes( $post_id ) {
        if ( ! isset( $_POST['geo_optimizer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['geo_optimizer_nonce'] ) ), 'geo_optimizer_save' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Se for a Front Page e nenhum tipo foi enviado, assegura WebPage
        $page_on_front = (int) get_option( 'page_on_front' );
        if ( $page_on_front === (int) $post_id ) {
            if ( ! isset( $_POST['geo_content_type'] ) ) {
                update_post_meta( $post_id, '_geo_content_type', 'WebPage' );
            }
            // Se não foi enviada entidade principal, grava o nome do site como fallback
            if ( ! isset( $_POST['geo_primary_entity'] ) || empty( trim( $_POST['geo_primary_entity'] ) ) ) {
                update_post_meta( $post_id, '_geo_primary_entity', sanitize_text_field( get_bloginfo( 'name' ) ) );
            }
        }

        // Salvar Fact-Sheet
        if ( isset( $_POST['geo_fact_sheet'] ) ) {
            update_post_meta( $post_id, '_geo_fact_sheet', sanitize_textarea_field( wp_unslash( $_POST['geo_fact_sheet'] ) ) );
        }

        // Salvar Key Claims
        if ( isset( $_POST['geo_key_claims'] ) ) {
            update_post_meta( $post_id, '_geo_key_claims', sanitize_textarea_field( wp_unslash( $_POST['geo_key_claims'] ) ) );
        }

        // Salvar Legenda de Imagem
        if ( isset( $_POST['geo_image_caption'] ) ) {
            update_post_meta( $post_id, '_geo_image_caption', sanitize_textarea_field( wp_unslash( $_POST['geo_image_caption'] ) ) );
        }

        // Salvar Tipo de Conteúdo
        if ( isset( $_POST['geo_content_type'] ) ) {
            update_post_meta( $post_id, '_geo_content_type', sanitize_text_field( wp_unslash( $_POST['geo_content_type'] ) ) );
        }

        // Salvar Tom do Conteúdo
        if ( isset( $_POST['geo_content_tone'] ) ) {
            update_post_meta( $post_id, '_geo_content_tone', sanitize_text_field( wp_unslash( $_POST['geo_content_tone'] ) ) );
        }

        // Salvar campos específicos
        $fields_to_save = array(
            'geo_product_price',
            'geo_product_currency',
            'geo_soft_os',
            'geo_soft_category',
            'geo_howto_time'
        );

        foreach ( $fields_to_save as $field ) {
            if ( isset( $_POST[$field] ) ) {
                update_post_meta( $post_id, '_' . $field, sanitize_text_field( wp_unslash( $_POST[$field] ) ) );
            }
        }

        // Salvar Entidade Principal
        if ( isset( $_POST['geo_primary_entity'] ) ) {
            update_post_meta( $post_id, '_geo_primary_entity', sanitize_text_field( wp_unslash( $_POST['geo_primary_entity'] ) ) );
        }

        // Salvar override de sameAs da Organization (opcional)
        if ( isset( $_POST['geo_org_same_as_override'] ) ) {
            $raw = sanitize_textarea_field( wp_unslash( $_POST['geo_org_same_as_override'] ) );
            update_post_meta( $post_id, '_geo_org_same_as_override', $raw );
        }

        // Salvar URL da Entidade Principal
        if ( isset( $_POST['geo_primary_entity_url'] ) ) {
            update_post_meta( $post_id, '_geo_primary_entity_url', esc_url_raw( wp_unslash( $_POST['geo_primary_entity_url'] ) ) );
        }

        // Salvar Revisado Por
        if ( isset( $_POST['geo_reviewed_by'] ) ) {
            update_post_meta( $post_id, '_geo_reviewed_by', sanitize_text_field( wp_unslash( $_POST['geo_reviewed_by'] ) ) );
        }

        // Salvar Última Verificação de Fatos
        if ( isset( $_POST['geo_last_fact_checked'] ) ) {
            update_post_meta( $post_id, '_geo_last_fact_checked', sanitize_text_field( wp_unslash( $_POST['geo_last_fact_checked'] ) ) );
        }

        // Salvar Speakable
        $speakable_val = isset( $_POST['geo_is_speakable'] ) ? '1' : '0';
        update_post_meta( $post_id, '_geo_is_speakable', $speakable_val );

        // Salvar Citações (Texto bruto e Processado para o Schema)
        if ( isset( $_POST['geo_citations'] ) ) {
            $raw_citations = sanitize_textarea_field( wp_unslash( $_POST['geo_citations'] ) );
            update_post_meta( $post_id, '_geo_citations_raw', $raw_citations );

            // Processa as URLs para o Schema
            $lines = explode( "\n", str_replace( "\r", "", $raw_citations ) );
            $processed_citations = array();
            foreach ( $lines as $line ) {
                $line = trim( $line );
                if ( empty( $line ) ) continue;

                $name = '';
                $url  = '';

                // Verifica se tem o formato "Nome - URL" ou apenas a URL
                if ( preg_match( '/^(.*?)\s*[\-\:\|]\s*([a-z0-9\.\/].*)$/i', $line, $matches ) ) {
                    $name = trim( $matches[1] );
                    $url  = trim( $matches[2] );
                } else {
                    $url  = $line;
                    $name = $line;
                }

                // Se a URL não começar com http, adiciona https://
                if ( ! empty( $url ) && ! preg_match( '/^https?:\/\//i', $url ) ) {
                    $url = 'https://' . $url;
                }

                if ( ! empty( $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) {
                    $processed_citations[] = array(
                        'url'  => esc_url_raw( $url ),
                        'name' => sanitize_text_field( $name )
                    );
                }
            }
            update_post_meta( $post_id, '_geo_citations', $processed_citations );
        }

        // --- NOVO: Calcular e Salvar Score GEO Oficial ---
        $this->update_official_geo_score( $post_id );
    }

    /**
     * Calcula e salva o score oficial no banco de dados
     */
    private function update_official_geo_score( $post_id ) {
        $score = 0;
        $content = get_post_field( 'post_content', $post_id );
        
        // 1. Listas (10pts)
        if ( strpos( $content, '<li>' ) !== false || strpos( $content, 'wp:list' ) !== false ) $score += 10;
        
        // 2. Perguntas em Headers (10pts)
        if ( preg_match( '/<h[2-3][^>]*>[^<]*\?[^<]*<\/h[2-3]>/', $content ) ) $score += 10;
        
        // 3. Densidade de Dados (10pts)
        preg_match_all( '/\d+/', $content, $matches );
        if ( count( $matches[0] ) > 5 ) $score += 10;
        
        // 4. Blocos GEO (10+5+5 = 20pts)
        if ( strpos( $content, 'wp:geo-optimizer/summary' ) !== false ) $score += 10;
        if ( strpos( $content, 'wp:geo-optimizer/comparison' ) !== false ) $score += 5;
        if ( strpos( $content, 'wp:geo-optimizer/citation' ) !== false ) $score += 5;
        
        // 5. Metadados (10+10+10+5+5+5 = 45pts)
        if ( get_post_meta( $post_id, '_geo_primary_entity', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_primary_entity_url', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_reviewed_by', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_last_fact_checked', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_key_claims', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_image_caption', true ) ) $score += 5;

        // 6. Simplicidade (Média fixa para salvamento PHP)
        $score += 5; 

        update_post_meta( $post_id, '_geo_score', min( 100, $score ) );
    }
}
