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
        // Perfil do usuário: campos GEO (sameAs para autor)
        add_action( 'show_user_profile', array( $this, 'render_user_profile_fields' ) );
        add_action( 'edit_user_profile', array( $this, 'render_user_profile_fields' ) );
        add_action( 'personal_options_update', array( $this, 'save_user_profile_fields' ) );
        add_action( 'edit_user_profile_update', array( $this, 'save_user_profile_fields' ) );
    }

    /**
     * Tipos de conteúdo que recebem a caixa GEO. Por padrão: posts e páginas.
     * Filtrável (geo_optimizer_metabox_post_types) para incluir tipos próprios, como Cases.
     *
     * @return string[]
     */
    public function post_types() {
        $types = apply_filters( 'geo_optimizer_metabox_post_types', array( 'post', 'page' ) );

        return array_values( array_unique( array_filter( (array) $types, 'post_type_exists' ) ) );
    }

    /**
     * Registra a Meta Box de GEO
     */
    public function register_meta_boxes() {
        add_meta_box(
            'geo_optimizer_box',
            esc_html__( 'GEO Optimizer - Dados para IA', 'geo-optimizer' ),
            array( $this, 'render_meta_box' ),
            $this->post_types(),
            'normal',
            'high'
        );
    }

    /**
     * Renderiza campos adicionais no perfil do usuário (Author sameAs links)
     */
    public function render_user_profile_fields( $user ) {
        // Nonce para segurança ao salvar o campo do perfil
        wp_nonce_field( 'geo_author_same_as_save', 'geo_author_same_as_nonce' );
        $same_as = get_user_meta( $user->ID, 'geo_author_same_as', true );
        ?>
        <h3><?php esc_html_e( 'GEO Optimizer - Autor / E-E-A-T', 'geo-optimizer' ); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="geo_author_same_as"><?php esc_html_e( 'SameAs (URLs) do Autor', 'geo-optimizer' ); ?></label></th>
                <td>
                    <textarea name="geo_author_same_as" id="geo_author_same_as" rows="3" cols="30" style="width:100%;"><?php echo esc_textarea( $same_as ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'Uma URL por linha (LinkedIn, Wikipedia, Twitter). Usado no schema Person.sameAs.', 'geo-optimizer' ); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Salva os campos do perfil do usuário
     */
    public function save_user_profile_fields( $user_id ) {
        if ( ! current_user_can( 'edit_user', $user_id ) ) {
            return false;
        }
        // Verifica nonce
        $nonce = isset( $_POST['geo_author_same_as_nonce'] ) ? wp_unslash( $_POST['geo_author_same_as_nonce'] ) : '';
        $nonce = sanitize_text_field( $nonce );
        if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'geo_author_same_as_save' ) ) {
            return false;
        }
        if ( isset( $_POST['geo_author_same_as'] ) ) {
            $raw = sanitize_textarea_field( wp_unslash( $_POST['geo_author_same_as'] ) );
            // Normaliza quebras e valida URLs individualmente
            $lines = array_filter( array_map( 'trim', preg_split( "/\r\n|\n|\r/", $raw ) ) );
            $outs = array();
            foreach ( $lines as $line ) {
                if ( empty( $line ) ) continue;
                // adiciona https se necessário
                if ( ! preg_match( '/^https?:\/\//i', $line ) ) {
                    $line = 'https://' . $line;
                }
                if ( filter_var( $line, FILTER_VALIDATE_URL ) ) {
                    $outs[] = esc_url_raw( $line );
                }
            }
            update_user_meta( $user_id, 'geo_author_same_as', implode( "\n", $outs ) );
        }
        return true;
    }

    /**
     * Renderiza o conteúdo da Meta Box
     *
     * Layout em abas (Conteúdo, Autoridade, Mídia, Tipo específico, Checklist e prévia).
     * Os estilos ficam em assets/css/geo-admin.css e o comportamento em assets/js/geo-admin.js.
     * IDs, names e data-attributes dos campos são usados por geo-analyzer.js e pelo save_meta_boxes().
     */
    public function render_meta_box( $post ) {
        // Nonce para segurança
        wp_nonce_field( 'geo_optimizer_save', 'geo_optimizer_nonce' );

        $fact_sheet         = get_post_meta( $post->ID, '_geo_fact_sheet', true );
        $is_speakable       = get_post_meta( $post->ID, '_geo_is_speakable', true );
        $citations          = get_post_meta( $post->ID, '_geo_citations_raw', true );
        $reviewed_by        = get_post_meta( $post->ID, '_geo_reviewed_by', true );
        $last_fact_checked  = get_post_meta( $post->ID, '_geo_last_fact_checked', true );
        $image_caption      = get_post_meta( $post->ID, '_geo_image_caption', true );
        $primary_entity     = get_post_meta( $post->ID, '_geo_primary_entity', true );
        $primary_entity_url = get_post_meta( $post->ID, '_geo_primary_entity_url', true );
        $key_claims         = get_post_meta( $post->ID, '_geo_key_claims', true );
        $content_type       = get_post_meta( $post->ID, '_geo_content_type', true );
        $content_tone       = get_post_meta( $post->ID, '_geo_content_tone', true ) ?: 'Objective';
        ?>
        <div class="geo-metabox-content geo-ui">

            <!-- Score (preenchido por geo-analyzer.js) -->
            <div id="geo-score-container" class="geo-score-card" aria-live="polite">
                <div class="geo-score-body">
                    <span class="geo-score-title"><?php esc_html_e( 'Analisando o conteúdo…', 'geo-optimizer' ); ?></span>
                </div>
            </div>

            <div class="geo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Seções do GEO Optimizer', 'geo-optimizer' ); ?>">
                <button type="button" class="geo-tab" role="tab" id="geo-tab-conteudo" aria-controls="geo-panel-conteudo" aria-selected="true"><?php esc_html_e( 'Conteúdo', 'geo-optimizer' ); ?></button>
                <button type="button" class="geo-tab" role="tab" id="geo-tab-autoridade" aria-controls="geo-panel-autoridade" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Autoridade', 'geo-optimizer' ); ?></button>
                <button type="button" class="geo-tab" role="tab" id="geo-tab-midia" aria-controls="geo-panel-midia" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Mídia', 'geo-optimizer' ); ?></button>
                <button type="button" class="geo-tab" role="tab" id="geo-tab-tipo" aria-controls="geo-panel-tipo" aria-selected="false" tabindex="-1" hidden><?php esc_html_e( 'Tipo específico', 'geo-optimizer' ); ?></button>
                <button type="button" class="geo-tab" role="tab" id="geo-tab-checklist" aria-controls="geo-panel-checklist" aria-selected="false" tabindex="-1"><?php esc_html_e( 'Checklist e prévia', 'geo-optimizer' ); ?></button>
            </div>

            <!-- ============ Aba: Conteúdo ============ -->
            <div class="geo-panel" role="tabpanel" id="geo-panel-conteudo" aria-labelledby="geo-tab-conteudo">

                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Classificação', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field" for="geo_content_type">
                            <span class="geo-label"><?php esc_html_e( 'Tipo de conteúdo (Schema)', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Como a IA deve classificar este conteúdo?', 'geo-optimizer' ); ?></span>
                            <select id="geo_content_type" name="geo_content_type">
                                <option value="Article" <?php selected( $content_type, 'Article' ); ?>><?php esc_html_e( 'Artigo / Post de Blog', 'geo-optimizer' ); ?></option>
                                <option value="WebPage" <?php selected( $content_type, 'WebPage' ); ?>><?php esc_html_e( 'WebPage / Página Genérica', 'geo-optimizer' ); ?></option>
                                <option value="Product" <?php selected( $content_type, 'Product' ); ?>><?php esc_html_e( 'Produto / Serviço', 'geo-optimizer' ); ?></option>
                                <option value="SoftwareApplication" <?php selected( $content_type, 'SoftwareApplication' ); ?>><?php esc_html_e( 'Software / App / Ferramenta', 'geo-optimizer' ); ?></option>
                                <option value="HowTo" <?php selected( $content_type, 'HowTo' ); ?>><?php esc_html_e( 'Tutorial / Como Fazer (HowTo)', 'geo-optimizer' ); ?></option>
                                <option value="LocalBusiness" <?php selected( $content_type, 'LocalBusiness' ); ?>><?php esc_html_e( 'LocalBusiness (Negócio Local)', 'geo-optimizer' ); ?></option>
                            </select>
                        </label>

                        <label class="geo-field" for="geo_content_tone">
                            <span class="geo-label"><?php esc_html_e( 'Tom e natureza do conteúdo', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Fato objetivo, análise ou opinião?', 'geo-optimizer' ); ?></span>
                            <select id="geo_content_tone" name="geo_content_tone">
                                <option value="Objective" <?php selected( $content_tone, 'Objective' ); ?>><?php esc_html_e( 'Objetivo (Fatos e Pesquisa)', 'geo-optimizer' ); ?></option>
                                <option value="Analytical" <?php selected( $content_tone, 'Analytical' ); ?>><?php esc_html_e( 'Analítico (Análise de Especialista)', 'geo-optimizer' ); ?></option>
                                <option value="Tutorial" <?php selected( $content_tone, 'Tutorial' ); ?>><?php esc_html_e( 'Prático (Tutorial/Passo-a-passo)', 'geo-optimizer' ); ?></option>
                                <option value="Subjective" <?php selected( $content_tone, 'Subjective' ); ?>><?php esc_html_e( 'Subjetivo (Opinião/Editorial)', 'geo-optimizer' ); ?></option>
                            </select>
                        </label>

                        <label class="geo-field" for="geo_article_section">
                            <span class="geo-label"><?php esc_html_e( 'Seção / categoria', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Ex: SEO, Tecnologia, Saúde.', 'geo-optimizer' ); ?></span>
                            <input type="text" id="geo_article_section" name="geo_article_section" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_article_section', true ) ); ?>">
                        </label>

                        <label class="geo-field" for="geo_keywords">
                            <span class="geo-label"><?php esc_html_e( 'Palavras-chave (IA Keywords)', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Termos semânticos cruciais, separados por vírgula.', 'geo-optimizer' ); ?></span>
                            <input type="text" id="geo_keywords" name="geo_keywords" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_keywords', true ) ); ?>" data-geo-max-chars="500" maxlength="500">
                            <span id="geo_keywords_counter" class="geo-char-counter" aria-live="polite"></span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Assunto (Entidade principal)', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field" for="geo_primary_entity">
                            <span class="geo-label"><?php esc_html_e( 'Entidade principal', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Sobre o que exatamente é este conteúdo? Ex: iPhone 15 Pro, Estratégia de SEO 2024.', 'geo-optimizer' ); ?></span>
                            <input type="text" id="geo_primary_entity" name="geo_primary_entity" value="<?php echo esc_attr( $primary_entity ); ?>" data-geo-max-chars="150" maxlength="150">
                            <span id="geo_primary_entity_counter" class="geo-char-counter" aria-live="polite"></span>
                        </label>

                        <label class="geo-field" for="geo_primary_entity_url">
                            <span class="geo-label"><?php esc_html_e( 'URL da entidade (Wikipedia/Wikidata)', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Link da entidade para remover ambiguidade (Wikificação).', 'geo-optimizer' ); ?></span>
                            <input type="url" id="geo_primary_entity_url" name="geo_primary_entity_url" value="<?php echo esc_attr( $primary_entity_url ); ?>" placeholder="https://pt.wikipedia.org/wiki/Entidade">
                        </label>
                    </div>
                </fieldset>

                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Resumo para IA', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field geo-col-2" for="geo_fact_sheet">
                            <span class="geo-label"><?php esc_html_e( 'Fatos principais (AI Fact-Sheet)', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Liste 3 a 5 fatos cruciais, um por linha. As IAs usam isso para gerar resumos precisos. Os 2 primeiros viram a description no schema (máx. 160 caracteres).', 'geo-optimizer' ); ?></span>
                            <textarea id="geo_fact_sheet" name="geo_fact_sheet" rows="5" data-geo-description-preview="160"><?php echo esc_textarea( $fact_sheet ); ?></textarea>
                            <span id="geo_fact_sheet_counter" class="geo-char-counter" aria-live="polite"></span>
                        </label>

                        <label class="geo-field geo-col-2" for="geo_key_claims">
                            <span class="geo-label"><?php esc_html_e( 'Afirmações principais (Key Claims)', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'As 3 principais descobertas ou declarações diretas (ex: "O PIB cresceu 2%"), uma por linha. A 1ª pode virar description (máx. 160 caracteres).', 'geo-optimizer' ); ?></span>
                            <textarea id="geo_key_claims" name="geo_key_claims" rows="3" data-geo-first-line-max="160"><?php echo esc_textarea( $key_claims ); ?></textarea>
                            <span id="geo_key_claims_counter" class="geo-char-counter" aria-live="polite"></span>
                        </label>
                    </div>
                </fieldset>
            </div>

            <!-- ============ Aba: Autoridade ============ -->
            <div class="geo-panel" role="tabpanel" id="geo-panel-autoridade" aria-labelledby="geo-tab-autoridade" hidden>
                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Revisão e verificação (E-E-A-T)', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field" for="geo_reviewed_by">
                            <span class="geo-label"><?php esc_html_e( 'Revisado por', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Especialista que revisou o conteúdo para garantir precisão.', 'geo-optimizer' ); ?></span>
                            <input type="text" id="geo_reviewed_by" name="geo_reviewed_by" value="<?php echo esc_attr( $reviewed_by ); ?>">
                        </label>

                        <label class="geo-field" for="geo_last_fact_checked">
                            <span class="geo-label"><?php esc_html_e( 'Última verificação de fatos', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Data da última validação das informações.', 'geo-optimizer' ); ?></span>
                            <input type="date" id="geo_last_fact_checked" name="geo_last_fact_checked" value="<?php echo esc_attr( $last_fact_checked ); ?>">
                        </label>

                        <label class="geo-field geo-col-2" for="geo_citations">
                            <span class="geo-label"><?php esc_html_e( 'Fontes e citações', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Uma fonte por linha. Formato: Nome - URL, ou apenas a URL.', 'geo-optimizer' ); ?></span>
                            <textarea id="geo_citations" name="geo_citations" rows="3"><?php echo esc_textarea( $citations ); ?></textarea>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Voz', 'geo-optimizer' ); ?></legend>
                    <div class="geo-switch">
                        <input type="checkbox" id="geo_is_speakable" name="geo_is_speakable" value="1" <?php checked( $is_speakable, '1' ); ?>>
                        <label for="geo_is_speakable">
                            <span class="geo-label"><?php esc_html_e( 'Habilitar otimização para voz (Speakable)', 'geo-optimizer' ); ?></span>
                            <span class="geo-hint"><?php esc_html_e( 'Marca os fatos principais para serem lidos por assistentes de voz (Alexa, Google Assistant).', 'geo-optimizer' ); ?></span>
                        </label>
                    </div>
                </fieldset>
            </div>

            <!-- ============ Aba: Mídia ============ -->
            <div class="geo-panel" role="tabpanel" id="geo-panel-midia" aria-labelledby="geo-tab-midia" hidden>
                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Imagem', 'geo-optimizer' ); ?></legend>
                    <label class="geo-field" for="geo_image_caption">
                        <span class="geo-label"><?php esc_html_e( 'Legenda multimodal para IA', 'geo-optimizer' ); ?></span>
                        <span class="geo-hint"><?php esc_html_e( 'Descrição visual detalhada da imagem de destaque para IAs de visão (ex: GPT-4o, Gemini).', 'geo-optimizer' ); ?></span>
                        <textarea id="geo_image_caption" name="geo_image_caption" rows="3"><?php echo esc_textarea( $image_caption ); ?></textarea>
                    </label>
                </fieldset>

                <fieldset class="geo-section">
                    <legend><?php esc_html_e( 'Vídeo (VideoObject)', 'geo-optimizer' ); ?></legend>
                    <p class="geo-hint"><?php esc_html_e( 'Opcional. Preencha para adicionar VideoObject ao schema. Deixe vazio para auto-detectar YouTube/Vimeo no conteúdo.', 'geo-optimizer' ); ?></p>
                    <div class="geo-grid">
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'URL do vídeo (embed)', 'geo-optimizer' ); ?></span>
                            <input type="url" name="geo_video_embed_url" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_video_embed_url', true ) ); ?>" placeholder="https://www.youtube.com/embed/VIDEO_ID">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Nome do vídeo', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_video_name" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_video_name', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'URL da miniatura', 'geo-optimizer' ); ?></span>
                            <input type="url" name="geo_video_thumbnail" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_video_thumbnail', true ) ); ?>">
                        </label>
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'Descrição do vídeo', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_video_description" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_video_description', true ) ); ?>">
                        </label>
                    </div>
                </fieldset>
            </div>

            <!-- ============ Aba: Tipo específico (aparece conforme o tipo escolhido) ============ -->
            <div class="geo-panel" role="tabpanel" id="geo-panel-tipo" aria-labelledby="geo-tab-tipo" hidden>

                <!-- Produto -->
                <fieldset class="geo-section geo-field-group geo-type-Product" hidden>
                    <legend><?php esc_html_e( 'Produto / Serviço', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'Marca (Brand)', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_product_brand" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_product_brand', true ) ); ?>" placeholder="Ex: Digidop">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Preço', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_product_price" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_product_price', true ) ); ?>" placeholder="29.90">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Moeda (ISO)', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_product_currency" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_product_currency', true ) ?: 'BRL' ); ?>">
                        </label>
                    </div>
                </fieldset>

                <!-- Software -->
                <fieldset class="geo-section geo-field-group geo-type-SoftwareApplication" hidden>
                    <legend><?php esc_html_e( 'Software / App', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Sistema operacional', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_soft_os" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_soft_os', true ) ?: 'Web, iOS, Android' ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Categoria do app', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_soft_category" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_soft_category', true ) ?: 'BusinessApplication' ); ?>">
                        </label>
                    </div>
                </fieldset>

                <!-- HowTo -->
                <fieldset class="geo-section geo-field-group geo-type-HowTo" hidden>
                    <legend><?php esc_html_e( 'Tutorial (HowTo)', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'Tempo total (ISO 8601)', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_howto_time" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_howto_time', true ) ?: 'PT15M' ); ?>" placeholder="PT15M (15 min)">
                        </label>
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'Materiais (um por linha)', 'geo-optimizer' ); ?></span>
                            <textarea name="geo_howto_materials" rows="3" placeholder="Farinha&#10;Ovos&#10;Manteiga"><?php echo esc_textarea( get_post_meta( $post->ID, '_geo_howto_materials', true ) ); ?></textarea>
                        </label>
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'Passos (um por linha, formato: Nome|Texto ou só Texto)', 'geo-optimizer' ); ?></span>
                            <textarea name="geo_howto_steps" rows="5" placeholder="Pré-aqueça o forno|Ligue o forno a 180°C&#10;Misture os ingredientes|Em uma tigela..."><?php echo esc_textarea( get_post_meta( $post->ID, '_geo_howto_steps', true ) ); ?></textarea>
                        </label>
                    </div>
                </fieldset>

                <!-- LocalBusiness -->
                <fieldset class="geo-section geo-field-group geo-type-LocalBusiness" hidden>
                    <legend><?php esc_html_e( 'Negócio local', 'geo-optimizer' ); ?></legend>
                    <div class="geo-grid">
                        <label class="geo-field geo-col-2">
                            <span class="geo-label"><?php esc_html_e( 'Endereço', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_address" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_address', true ) ); ?>" placeholder="Rua Exemplo, 123">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Cidade', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_city" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_city', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Estado/Região', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_region" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_region', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'CEP', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_postcode" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_postcode', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'País (ISO 2 letras)', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_country" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_country', true ) ?: 'BR' ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Latitude', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_lat" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_lat', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Longitude', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_lng" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_lng', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Telefone', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_tel" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_tel', true ) ); ?>">
                        </label>
                        <label class="geo-field">
                            <span class="geo-label"><?php esc_html_e( 'Faixa de preço (ex: $$, $$$)', 'geo-optimizer' ); ?></span>
                            <input type="text" name="geo_local_price_range" value="<?php echo esc_attr( get_post_meta( $post->ID, '_geo_local_price_range', true ) ); ?>">
                        </label>
                    </div>
                </fieldset>
            </div>

            <!-- ============ Aba: Checklist e prévia ============ -->
            <div class="geo-panel" role="tabpanel" id="geo-panel-checklist" aria-labelledby="geo-tab-checklist" hidden>

                <div id="geo-checklist-container" class="geo-card" aria-live="polite">
                    <h4 class="geo-card-title"><?php esc_html_e( 'Checklist: pronto para IA', 'geo-optimizer' ); ?></h4>
                    <p class="geo-hint"><?php esc_html_e( 'Analisando o conteúdo…', 'geo-optimizer' ); ?></p>
                </div>

                <!-- Snippet Viewer -->
                <div id="geo-snippet-viewer" class="geo-card">
                    <div class="geo-card-head">
                        <h4 class="geo-card-title"><?php esc_html_e( 'Prévia do snippet (Google/IA)', 'geo-optimizer' ); ?></h4>
                        <div class="geo-card-actions">
                            <button type="button" id="geo-llm-preview-btn" class="button button-secondary"><?php esc_html_e( 'Ver como LLM (IA)', 'geo-optimizer' ); ?></button>
                            <button type="button" id="geo-schema-preview-btn" class="button button-secondary"><?php esc_html_e( 'Pré‑visualizar JSON‑LD', 'geo-optimizer' ); ?></button>
                        </div>
                    </div>
                    <div id="google-preview">
                        <div class="geo-snippet-title"><?php esc_html_e( 'Título do seu post aparecerá aqui', 'geo-optimizer' ); ?></div>
                        <div class="geo-snippet-text" id="snippet-preview-text">
                            <?php esc_html_e( 'Comece a preencher o Fact-Sheet ou o FAQ para ver a prévia…', 'geo-optimizer' ); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LLM Preview Modal -->
            <div id="geo-llm-modal" class="geo-modal">
                <div class="geo-modal-box">
                    <div class="geo-modal-head">
                        <h2><?php esc_html_e( 'LLM-View: O que a IA enxerga', 'geo-optimizer' ); ?></h2>
                        <button type="button" id="close-geo-modal" class="geo-modal-close" aria-label="<?php esc_attr_e( 'Fechar', 'geo-optimizer' ); ?>">&times;</button>
                    </div>
                    <div id="geo-llm-content" class="geo-modal-content"></div>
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
            'geo_product_brand',
            'geo_product_price',
            'geo_product_currency',
            'geo_soft_os',
            'geo_soft_category',
            'geo_howto_time',
            'geo_howto_materials',
            'geo_howto_steps',
            'geo_local_address',
            'geo_local_city',
            'geo_local_region',
            'geo_local_postcode',
            'geo_local_country',
            'geo_local_lat',
            'geo_local_lng',
            'geo_local_tel',
            'geo_local_price_range',
            'geo_keywords',
            'geo_article_section'
        );

        foreach ( $fields_to_save as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                $val = in_array( $field, array( 'geo_howto_materials', 'geo_howto_steps' ), true )
                    ? sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) )
                    : sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
                update_post_meta( $post_id, '_' . $field, $val );
            }
        }

        if ( isset( $_POST['geo_video_embed_url'] ) ) {
            update_post_meta( $post_id, '_geo_video_embed_url', esc_url_raw( wp_unslash( $_POST['geo_video_embed_url'] ) ) );
        }
        if ( isset( $_POST['geo_video_name'] ) ) {
            update_post_meta( $post_id, '_geo_video_name', sanitize_text_field( wp_unslash( $_POST['geo_video_name'] ) ) );
        }
        if ( isset( $_POST['geo_video_description'] ) ) {
            update_post_meta( $post_id, '_geo_video_description', sanitize_text_field( wp_unslash( $_POST['geo_video_description'] ) ) );
        }
        if ( isset( $_POST['geo_video_thumbnail'] ) ) {
            update_post_meta( $post_id, '_geo_video_thumbnail', esc_url_raw( wp_unslash( $_POST['geo_video_thumbnail'] ) ) );
        }

        // Salvar Entidade Principal
        if ( isset( $_POST['geo_primary_entity'] ) ) {
            update_post_meta( $post_id, '_geo_primary_entity', sanitize_text_field( wp_unslash( $_POST['geo_primary_entity'] ) ) );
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
        self::update_official_geo_score( $post_id );
    }

    /**
     * Calcula e salva o score oficial no banco de dados
     */
    public static function update_official_geo_score( $post_id ) {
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
        
        // 5. Metadados (10+10+10+5+5+5+5+5 = 55pts)
        if ( get_post_meta( $post_id, '_geo_primary_entity', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_primary_entity_url', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_reviewed_by', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_last_fact_checked', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_key_claims', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_image_caption', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_keywords', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_citations', true ) ) $score += 5;

        // 6. Simplicidade (Média fixa para salvamento PHP)
        $score += 5; 

        update_post_meta( $post_id, '_geo_score', min( 100, $score ) );
    }
}
