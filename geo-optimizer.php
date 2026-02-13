<?php
/**
 * Plugin Name: GEO Optimizer
 * Description: Otimize seu site para a Era da IA (ChatGPT, Claude, Perplexity, Google SGE).
 * Version: 2.0.0
 * Author: github.com/bg21
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: geo-optimizer
 */

// Se o arquivo for acessado diretamente, aborta.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Classe principal do Plugin
 */
class GEO_Optimizer {

    /**
     * Versão do plugin
     */
    const VERSION = '2.0.0';

    public function __construct() {
        // Define constantes
        $this->define_constants();
        
        // Carrega as dependências
        $this->includes();
        
        // Inicializa os ganchos (hooks) do WordPress
        $this->init_hooks();
        
        // Inicializa classes componentes
        $this->init_components();

        // Registra configurações
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Registra as configurações do plugin
     */
    public function register_settings() {
        register_setting( 'geo_optimizer_settings', 'geo_bots_control', array(
            'sanitize_callback' => array( $this, 'sanitize_bots_control' ),
            'default'           => array(),
        ) );
        // Opção para sameAs da Organization (uma URL por linha)
        register_setting( 'geo_optimizer_settings', 'geo_org_same_as', array(
            'sanitize_callback' => 'sanitize_textarea_field',
            'default'           => '',
        ) );
        // Opção para customizar o urlTemplate do SearchAction
        register_setting( 'geo_optimizer_settings', 'geo_search_url_template', array(
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '/?s={search_term_string}',
        ) );
    }

    /**
     * Sanitiza as configurações dos robôs
     */
    public function sanitize_bots_control( $input ) {
        $new_input = array();
        if ( is_array( $input ) ) {
            foreach ( $input as $key => $value ) {
                $new_input[ sanitize_key( $key ) ] = sanitize_text_field( $value );
            }
        }
        return $new_input;
    }

    /**
     * Define constantes do plugin
     */
    private function define_constants() {
        if ( ! defined( 'GEO_OPTIMIZER_PATH' ) ) {
            define( 'GEO_OPTIMIZER_PATH', plugin_dir_path( __FILE__ ) );
        }
    }

    /**
     * Carrega arquivos necessários
     */
    private function includes() {
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-schema.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-metaboxes.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-blocks.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-shortcodes.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-tinymce.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-expert-profile.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-llms-txt.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-bot-analytics.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-markdown.php';
    }

    /**
     * Inicializa componentes
     */
    private function init_components() {
        new GEO_Schema();
        new GEO_Metaboxes();
        new GEO_Blocks();
        new GEO_Shortcodes();
        new GEO_Tinymce();
        new GEO_Expert_Profile();
        new GEO_LLMS_Txt();
        new GEO_Bot_Analytics();
    }

    /**
     * Inicializa os ganchos (hooks) do WordPress
     */
    private function init_hooks() {
        // Injetar metadados de GEO no <head> do site
        add_action( 'wp_head', array( $this, 'inject_geo_metadata' ) );

        // Adicionar o menu no Painel Administrativo
        add_action( 'admin_menu', array( $this, 'create_admin_menu' ) );

        // Enfileirar scripts e estilos (assets)
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // Gerenciar Robots.txt para IAs
        add_filter( 'robots_txt', array( $this, 'manage_ai_robots' ), 100, 2 );
    }

    /**
     * Gerencia as regras do Robots.txt para bots de IA
     */
    public function manage_ai_robots( $output, $public ) {
        $bots_control = get_option( 'geo_bots_control', array() );
        
        if ( empty( $bots_control ) ) {
            return $output;
        }

        $rules = "\n# GEO Optimizer: AI Bots Control\n";
        
        $bots = array(
            'gptbot' => 'GPTBot',
            'ccbot'  => 'CCBot',
            'perplexity' => 'PerplexityBot',
            'google_extended' => 'Google-Extended'
        );

        foreach ( $bots as $key => $ua ) {
            if ( isset( $bots_control[$key] ) && 'block' === $bots_control[$key] ) {
                $rules .= "User-agent: $ua\nDisallow: /\n";
            }
        }

        return $output . $rules;
    }

    /**
     * Injeta tags específicas que ajudam IAs a entenderem o contexto e autoridade
     */
    public function inject_geo_metadata() {
        if ( is_singular() ) {
            $locale = str_replace( '_', '-', get_locale() );
            echo "\n<!-- GEO Optimizer: Metadata for Generative Engines -->\n";
            echo '<meta name="ai-optimized" content="true">' . "\n";
            echo '<meta name="ai-content-language" content="' . esc_attr( $locale ) . '">' . "\n";
            
            echo "<!-- Fim GEO Optimizer -->\n\n";
        }
    }

    /**
     * Cria o menu no Dashboard
     */
    public function create_admin_menu() {
        add_menu_page(
            esc_html__( 'GEO Optimizer', 'geo-optimizer' ),
            esc_html__( 'GEO Optimizer', 'geo-optimizer' ),
            'manage_options',
            'geo-optimizer',
            array( $this, 'render_admin_page' ),
            'dashicons-chart-area',
            100
        );
    }

    /**
     * Conteúdo da página de configurações
     */
    public function render_admin_page() {
        $bots_control = get_option( 'geo_bots_control', array() );
        ?>
        <div class="wrap">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h1 style="margin: 0;"><?php esc_html_e( 'GEO Optimizer - Configurações', 'geo-optimizer' ); ?></h1>
                <div style="background: #fff; padding: 10px 15px; border-radius: 8px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                    <span style="font-weight: 600; color: #1d2327;">🚀 <?php esc_html_e( 'Desenvolvido por:', 'geo-optimizer' ); ?></span> 
                    <a href="https://github.com/bg21" target="_blank" style="text-decoration: none; font-weight: bold; color: #2271b1;">Juliana Costa</a>
                </div>
            </div>
            
            <form method="post" action="options.php">
                <?php settings_fields( 'geo_optimizer_settings' ); ?>
                
                <div class="nav-tab-wrapper">
                    <a href="#tab-status" class="nav-tab nav-tab-active"><?php esc_html_e( 'Status', 'geo-optimizer' ); ?></a>
                    <a href="#tab-analytics" class="nav-tab"><?php esc_html_e( 'IA Analytics', 'geo-optimizer' ); ?></a>
                    <a href="#tab-auditoria" class="nav-tab"><?php esc_html_e( 'Auditoria GEO', 'geo-optimizer' ); ?></a>
                    <a href="#tab-robots" class="nav-tab"><?php esc_html_e( 'Controle de Robôs', 'geo-optimizer' ); ?></a>
                </div>

                <div id="tab-status" class="tab-content" style="margin-top:20px;">
                    <div class="notice notice-info">
                        <p><?php esc_html_e( 'O GEO (Generative Engine Optimization) foca em tornar seu conteúdo a fonte preferida para IAs.', 'geo-optimizer' ); ?></p>
                    </div>

                    <h2 class="title"><?php esc_html_e( 'Funcionalidades Ativas', 'geo-optimizer' ); ?></h2>
                    <table class="widefat fixed" cellspacing="0" style="margin-bottom:20px;">
                        <thead>
                            <tr>
                                <th class="manage-column" scope="col"><?php esc_html_e( 'Funcionalidade', 'geo-optimizer' ); ?></th>
                                <th class="manage-column" scope="col"><?php esc_html_e( 'Status', 'geo-optimizer' ); ?></th>
                                <th class="manage-column" scope="col"><?php esc_html_e( 'Descrição', 'geo-optimizer' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>llms.txt</strong></td>
                                <td><span style="color: green;">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Sitemap otimizado para crawlers de IA em /llms.txt.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>AI Bot Analytics</strong></td>
                                <td><span style="color: green;">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Monitoramento em tempo real de acessos de modelos de IA.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>GEO Meta Tags</strong></td>
                                <td><span style="color: green;">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Sinaliza para crawlers que o conteúdo está otimizado para IA.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>AI Fact-Sheet</strong></td>
                                <td><span style="color: green;">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Extração de fatos principais para resumos de IA via metadados.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Advanced Schema</strong></td>
                                <td><span style="color: green;">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'JSON-LD estruturado em @graph para máxima autoridade (E-E-A-T).', 'geo-optimizer' ); ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <p style="margin-top:20px;">
                        <label for="geo_org_same_as"><strong><?php esc_html_e( 'Organization sameAs (uma URL por linha):', 'geo-optimizer' ); ?></strong></label><br>
                        <span class="description"><?php esc_html_e( 'Cole URLs de perfis oficiais (LinkedIn, Wikipedia, Twitter) — uma por linha. Usado para aumentar EEAT.', 'geo-optimizer' ); ?></span>
                        <textarea id="geo_org_same_as" name="geo_org_same_as" rows="3" style="width:100%; margin-top:10px;"><?php echo esc_textarea( get_option( 'geo_org_same_as', '' ) ); ?></textarea>
                    </p>
                    <p style="margin-top:10px;">
                        <label for="geo_search_url_template"><strong><?php esc_html_e( 'Search URL Template:', 'geo-optimizer' ); ?></strong></label><br>
                        <span class="description"><?php esc_html_e( 'Template usado no SearchAction (use {search_term_string} como placeholder). Exemplos: /?s={search_term_string} ou /search/{search_term_string}/', 'geo-optimizer' ); ?></span>
                        <input type="text" id="geo_search_url_template" name="geo_search_url_template" value="<?php echo esc_attr( get_option( 'geo_search_url_template', '/?s={search_term_string}' ) ); ?>" style="width:100%; margin-top:8px;">
                    </p>
                </div>

                <div id="tab-analytics" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'IA Analytics - Acessos Recentes', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'Veja quais modelos de IA estão visitando seu site agora.', 'geo-optimizer' ); ?></p>
                    
                    <table class="widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Modelo / Bot', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Página Acessada', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Data/Hora', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Endereço IP', 'geo-optimizer' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $logs = array_reverse( GEO_Bot_Analytics::get_recent_logs() );
                            if ( ! empty( $logs ) ) :
                                foreach ( $logs as $log ) :
                                    ?>
                                    <tr>
                                        <td><strong><?php echo esc_html( $log['bot'] ); ?></strong></td>
                                        <td><a href="<?php echo esc_url( $log['url'] ); ?>" target="_blank"><?php echo esc_html( $log['url'] ); ?></a></td>
                                        <td><?php echo esc_html( $log['time'] ); ?></td>
                                        <td><code><?php echo esc_html( $log['ip'] ); ?></code></td>
                                    </tr>
                                    <?php
                                endforeach;
                            else :
                                ?>
                                <tr><td colspan="4"><?php esc_html_e( 'Nenhum acesso de IA registrado ainda.', 'geo-optimizer' ); ?></td></tr>
                                <?php
                            endif;
                            ?>
                        </tbody>
                    </table>
                </div>

                <div id="tab-auditoria" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'Auditoria de Saúde GEO', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'Verifique o nível de prontidão para IA de cada conteúdo do seu site.', 'geo-optimizer' ); ?></p>
                    
                    <table class="widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Título', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Tipo', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Score GEO', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Prontidão IA', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Ações', 'geo-optimizer' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $query = new WP_Query( array(
                                'post_type'      => array( 'post', 'page' ),
                                'posts_per_page' => 20,
                                'post_status'    => 'publish'
                            ) );

                            if ( $query->have_posts() ) :
                                while ( $query->have_posts() ) : $query->the_post();
                                    $score_meta = get_post_meta( get_the_ID(), '_geo_score', true );
                                    
                                    // Se o score não existir no meta (post antigo), calcula na hora
                                    if ( '' === $score_meta ) {
                                        $score_data = $this->calculate_php_geo_score( get_the_ID() );
                                        $score = $score_data['score'];
                                    } else {
                                        $score = (int) $score_meta;
                                    }

                                    $color = $score > 70 ? '#46b450' : ( $score > 40 ? '#ffb900' : '#dc3232' );
                                    $label = $score > 70 ? esc_html__( 'Excelente', 'geo-optimizer' ) : ( $score > 40 ? esc_html__( 'Melhorável', 'geo-optimizer' ) : esc_html__( 'Crítico', 'geo-optimizer' ) );
                                    ?>
                                    <tr>
                                        <td><strong><?php echo esc_html( get_the_title() ); ?></strong></td>
                                        <td><?php echo get_post_type() === 'post' ? esc_html__( 'Post', 'geo-optimizer' ) : esc_html__( 'Página', 'geo-optimizer' ); ?></td>
                                        <td>
                                            <div style="background:#eee; width:100px; height:10px; border-radius:5px; display:inline-block; margin-right:5px;">
                                                <div style="background:<?php echo esc_attr( $color ); ?>; width:<?php echo esc_attr( $score ); ?>%; height:10px; border-radius:5px;"></div>
                                            </div>
                                            <strong><?php echo esc_html( $score ); ?>/100</strong>
                                        </td>
                                        <td><span style="color:<?php echo esc_attr( $color ); ?>; font-weight:bold;"><?php echo esc_html( $label ); ?></span></td>
                                        <td><a href="<?php echo esc_url( get_edit_post_link() ); ?>" class="button button-small"><?php esc_html_e( 'Otimizar', 'geo-optimizer' ); ?></a></td>
                                    </tr>
                                    <?php
                                endwhile;
                                wp_reset_postdata();
                            else :
                                ?>
                                <tr><td colspan="5"><?php esc_html_e( 'Nenhum conteúdo encontrado.', 'geo-optimizer' ); ?></td></tr>
                                <?php
                            endif;
                            ?>
                        </tbody>
                    </table>
                </div>

                <div id="tab-robots" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'Gestão de Crawlers de IA', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'Escolha quais robôs podem acessar seu conteúdo para treinamento ou citações.', 'geo-optimizer' ); ?></p>
                    
                    <table class="form-table">
                        <tr>
                            <th>GPTBot (OpenAI)</th>
                            <td>
                                <select name="geo_bots_control[gptbot]">
                                    <option value="allow" <?php selected( $bots_control['gptbot'] ?? 'allow', 'allow' ); ?>><?php esc_html_e( 'Permitir (Citações + Treinamento)', 'geo-optimizer' ); ?></option>
                                    <option value="block" <?php selected( $bots_control['gptbot'] ?? 'allow', 'block' ); ?>><?php esc_html_e( 'Bloquear (Recomendado se não quiser ser usado para treino)', 'geo-optimizer' ); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e( 'O robô da OpenAI usado para rastrear a web para o ChatGPT. Permitir ajuda o ChatGPT a citar seu site, mas também permite que ele use seu conteúdo para treinar futuros modelos.', 'geo-optimizer' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th>PerplexityBot</th>
                            <td>
                                <select name="geo_bots_control[perplexity]">
                                    <option value="allow" <?php selected( $bots_control['perplexity'] ?? 'allow', 'allow' ); ?>><?php esc_html_e( 'Permitir (Altamente recomendado para visibilidade)', 'geo-optimizer' ); ?></option>
                                    <option value="block" <?php selected( $bots_control['perplexity'] ?? 'allow', 'block' ); ?>><?php esc_html_e( 'Bloquear', 'geo-optimizer' ); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e( 'Usado pelo Perplexity AI para fornecer respostas em tempo real com fontes citadas. É fundamental para GEO, pois o Perplexity é um dos que mais envia tráfego de volta para os sites.', 'geo-optimizer' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th>Google-Extended (Gemini/SGE)</th>
                            <td>
                                <select name="geo_bots_control[google_extended]">
                                    <option value="allow" <?php selected( $bots_control['google_extended'] ?? 'allow', 'allow' ); ?>><?php esc_html_e( 'Permitir', 'geo-optimizer' ); ?></option>
                                    <option value="block" <?php selected( $bots_control['google_extended'] ?? 'allow', 'block' ); ?>><?php esc_html_e( 'Bloquear (Impede uso no Gemini)', 'geo-optimizer' ); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e( 'Sinalizador do Google que permite gerenciar se o seu site pode ser usado para melhorar os modelos de IA do Google Gemini e Vertex AI.', 'geo-optimizer' ); ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th>CCBot (Common Crawl)</th>
                            <td>
                                <select name="geo_bots_control[ccbot]">
                                    <option value="allow" <?php selected( $bots_control['ccbot'] ?? 'allow', 'allow' ); ?>><?php esc_html_e( 'Permitir', 'geo-optimizer' ); ?></option>
                                    <option value="block" <?php selected( $bots_control['ccbot'] ?? 'allow', 'block' ); ?>><?php esc_html_e( 'Bloquear (Muitos LLMs usam este crawl)', 'geo-optimizer' ); ?></option>
                                </select>
                                <p class="description">
                                    <?php esc_html_e( 'O Common Crawl é um repositório de dados da web aberto. Muitos modelos de IA (incluindo Llama da Meta e Claude da Anthropic) usam esses dados para treinamento inicial.', 'geo-optimizer' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>

        <script>
            jQuery(document).ready(function($) {
                $('.nav-tab').on('click', function(e) {
                    e.preventDefault();
                    $('.nav-tab').removeClass('nav-tab-active');
                    $(this).addClass('nav-tab-active');
                    $('.tab-content').hide();
                    $($(this).attr('href')).show();
                });
            });
        </script>
        <?php
    }

    /**
     * Calcula o score GEO via PHP para o Dashboard
     */
    private function calculate_php_geo_score( $post_id ) {
        $score = 0;
        $content = get_post_field( 'post_content', $post_id );
        
        // 1. Listas (10pts)
        if ( strpos( $content, '<li>' ) !== false ) $score += 10;
        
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

        // 6. Simplicidade (Média fixa para PHP por ser difícil calcular sem DOM real)
        $score += 5; 

        return array( 'score' => min( 100, $score ) );
    }

    /**
     * Enfileira assets para a área administrativa
     */
    public function enqueue_admin_assets( $hook ) {
        // Enfileira o analisador no editor de posts e páginas
        if ( in_array( $hook, array( 'post.php', 'post-new.php' ) ) ) {
            wp_enqueue_script( 
                'geo-optimizer-analyzer', 
                plugin_dir_url( __FILE__ ) . 'assets/js/geo-analyzer.js', 
                array( 'jquery' ), 
                self::VERSION, 
                true 
            );
        }

        if ( 'toplevel_page_geo-optimizer' !== $hook ) {
            return;
        }
    }
}

// Inicializa o plugin
function run_geo_optimizer() {
    $plugin = new GEO_Optimizer();
}
run_geo_optimizer();
