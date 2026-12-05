<?php
/**
 * Plugin Name: GEO Optimizer
 * Description: Otimize seu site para a Era da IA (ChatGPT, Claude, Perplexity, Google SGE).
 * Version: 2.2.0
 * Author: github.com/bg21
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: geo-optimizer
 */

// Se o arquivo for acessado diretamente, aborta.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Requisitos mínimos: PHP 7.4 e WordPress 5.8
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
    add_action( 'admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>GEO Optimizer:</strong> ' .
            esc_html__( 'Requer PHP 7.4 ou superior. Seu servidor usa', 'geo-optimizer' ) . ' PHP ' . esc_html( PHP_VERSION ) . '.</p></div>';
    } );
    return;
}
$wp_version_check = ( isset( $GLOBALS['wp_version'] ) && version_compare( $GLOBALS['wp_version'], '5.8', '<' ) );
if ( $wp_version_check ) {
    add_action( 'admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>GEO Optimizer:</strong> ' .
            esc_html__( 'Requer WordPress 5.8 ou superior.', 'geo-optimizer' ) . '</p></div>';
    } );
    return;
}
if ( ! defined( 'GEO_OPTIMIZER_FILE' ) ) {
    define( 'GEO_OPTIMIZER_FILE', __FILE__ );
}

/**
 * Classe principal do Plugin
 */
class GEO_Optimizer {

    /**
     * Versão do plugin
     */
    const VERSION = '2.2.0';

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

        // IndexNow (chave gerada e preservada pelo sanitize)
        register_setting( 'geo_optimizer_settings', GEO_IndexNow::OPTION, array(
            'type'              => 'array',
            'sanitize_callback' => array( 'GEO_IndexNow', 'sanitize_settings' ),
            'default'           => array(),
        ) );

        // Organization sameAs (newline separated URLs)
        register_setting( 'geo_optimizer_settings', 'geo_org_same_as', array(
            'sanitize_callback' => array( $this, 'sanitize_same_as' ),
            'default'           => '',
        ) );

        // Organization extended data (founder/owner, logo, contact, etc.)
        register_setting( 'geo_optimizer_settings', 'geo_org_data', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_org_data' ),
            'default'           => array(
                'founder_name'   => '',
                'founder_url'    => '',
                'founder_same_as'=> '',
                'logo'           => '',
                'description'    => '',
                'founding_date'  => '',
                'email'          => '',
                'telephone'      => '',
                'legal_name'     => '',
            ),
        ) );

        // Schema component toggles
        register_setting( 'geo_optimizer_settings', 'geo_schema_toggles', array(
            'type' => 'array',
            'default' => array(
                'organization' => '1',
                'localbusiness'=> '0',
                'website'      => '1',
                'person'       => '1',
                'webpage'      => '1',
                'breadcrumbs'  => '1',
                'faq'          => '1',
                'citations'    => '1'
            )
        ) );

        // Global LocalBusiness data
        register_setting( 'geo_optimizer_settings', 'geo_local_business_data', array(
            'type'              => 'array',
            'sanitize_callback' => array( $this, 'sanitize_local_business_data' ),
            'default'           => array(),
        ) );

        // Serviços oferecidos (Organization + LocalBusiness) — "Nome" ou "Nome|URL" por linha
        register_setting( 'geo_optimizer_settings', 'geo_services', array(
            'sanitize_callback' => array( $this, 'sanitize_services' ),
            'default'           => '',
        ) );

        // Horário de funcionamento (LocalBusiness) — openingHoursSpecification
        register_setting( 'geo_optimizer_settings', 'geo_local_opening_hours', array(
            'sanitize_callback' => array( $this, 'sanitize_opening_hours' ),
            'default'           => '',
        ) );

        // Área de atuação (Organization + LocalBusiness) — areaServed, um por linha
        register_setting( 'geo_optimizer_settings', 'geo_area_served', array(
            'sanitize_callback' => array( $this, 'sanitize_area_served' ),
            'default'           => '',
        ) );

        // Speakable Config
        register_setting( 'geo_optimizer_settings', 'geo_speakable_config', array(
            'type' => 'array',
            'sanitize_callback' => array( $this, 'sanitize_speakable_config' ),
            'default' => array(
                'h1'      => '.entry-title',
                'faq'     => '.geo-ai-faq-question',
                'summary' => '.geo-summary-text',
                'custom'  => '.geo-summary-box'
            )
        ) );

        // Search URL template
        register_setting( 'geo_optimizer_settings', 'geo_search_url_template', array(
            'sanitize_callback' => array( $this, 'sanitize_search_template' ),
            'default'           => '/?s={search_term_string}',
        ) );
        
        // Enable IA Analytics (off by default)
        register_setting( 'geo_optimizer_settings', 'geo_enable_analytics', array(
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '0',
        ) );

        // Internal Links Mapping (Services -> URLs)
        register_setting( 'geo_optimizer_settings', 'geo_internal_links', array(
            'type' => 'array',
            'sanitize_callback' => array( $this, 'sanitize_internal_links' ),
            'default' => array(
                'Branding' => '',
                'Social Media' => '',
                'SEO' => '',
                'Marketing Digital' => '',
            )
        ) );
    }

    /**
     * Sanitiza o mapeamento de links internos
     */
    public function sanitize_internal_links( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        $output = array();
        foreach ( $input as $item ) {
            // Formato pode ser: array('service' => 'Branding', 'url' => '/url') ou array('Branding' => '/url')
            if ( isset( $item['service'] ) && isset( $item['url'] ) ) {
                // Formato novo do formulário
                $service_clean = trim( sanitize_text_field( $item['service'] ) );
                $url_clean = ! empty( $item['url'] ) ? esc_url_raw( trim( $item['url'] ) ) : '';
                if ( ! empty( $service_clean ) ) {
                    $output[ $service_clean ] = $url_clean;
                }
            } elseif ( is_string( $item ) ) {
                // Formato antigo (string direta)
                $service_clean = sanitize_text_field( $item );
                if ( ! empty( $service_clean ) ) {
                    $output[ $service_clean ] = '';
                }
            }
        }
        // Remove entradas vazias
        return array_filter( $output, function( $url, $service ) {
            return ! empty( $service );
        }, ARRAY_FILTER_USE_BOTH );
    }

    /**
     * Sanitiza as configurações do SpeakableSpecification
     */
    public function sanitize_speakable_config( $input ) {
        $output = array();
        if ( is_array( $input ) ) {
            foreach ( $input as $key => $value ) {
                $output[ sanitize_key( $key ) ] = sanitize_textarea_field( $value );
            }
        }
        return $output;
    }

    public function sanitize_same_as( $input ) {
        if ( empty( $input ) ) {
            return '';
        }
        // allow newline separated list or comma separated
        $lines = preg_split( "/\r\n|\n|\r|,/", $input );
        $out = array();
        foreach ( $lines as $line ) {
            $url = trim( $line );
            if ( empty( $url ) ) {
                continue;
            }
            if ( filter_var( $url, FILTER_VALIDATE_URL ) ) {
                $out[] = esc_url_raw( $url );
            }
        }
        return implode( "\n", $out );
    }

    /**
     * Sanitiza os dados extendidos da Organization (founder, logo, contact, etc.)
     */
    public function sanitize_org_data( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        $allowed = array( 'founder_name', 'founder_url', 'founder_same_as', 'logo', 'description', 'founding_date', 'email', 'telephone', 'legal_name' );
        $output = array();
        foreach ( $allowed as $key ) {
            if ( ! isset( $input[ $key ] ) ) {
                continue;
            }
            $val = $input[ $key ];
            if ( in_array( $key, array( 'founder_url', 'logo' ), true ) ) {
                $output[ $key ] = esc_url_raw( trim( $val ) );
            } elseif ( 'founder_same_as' === $key ) {
                $lines = preg_split( "/\r\n|\n|\r|,/", $val );
                $urls = array();
                foreach ( $lines as $line ) {
                    $url = trim( $line );
                    if ( ! empty( $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) {
                        $urls[] = esc_url_raw( $url );
                    }
                }
                $output[ $key ] = implode( "\n", $urls );
            } else {
                $output[ $key ] = sanitize_text_field( $val );
            }
        }
        return wp_parse_args( $output, array(
            'founder_name'   => '',
            'founder_url'    => '',
            'founder_same_as'=> '',
            'logo'           => '',
            'description'    => '',
            'founding_date'  => '',
            'email'          => '',
            'telephone'      => '',
            'legal_name'     => '',
        ) );
    }

    /**
     * Sanitiza os dados do LocalBusiness
     */
    public function sanitize_local_business_data( $input ) {
        if ( ! is_array( $input ) ) {
            return array();
        }
        $allowed = array( 'address', 'city', 'region', 'postcode', 'country', 'lat', 'lng', 'telephone', 'priceRange' );
        $output = array();
        foreach ( $allowed as $key ) {
            if ( isset( $input[ $key ] ) ) {
                $output[ $key ] = sanitize_text_field( $input[ $key ] );
            }
        }
        if ( ! empty( $output['country'] ) && strlen( $output['country'] ) > 2 ) {
            $output['country'] = substr( $output['country'], 0, 2 );
        }
        return $output;
    }

    /**
     * Sanitiza horário de funcionamento (formato: "dia|abre|fecha" por linha)
     */
    public function sanitize_opening_hours( $input ) {
        if ( empty( $input ) ) {
            return '';
        }
        $lines = preg_split( "/\r\n|\n|\r/", $input );
        $out   = array();
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) {
                continue;
            }
            $parts = array_map( 'trim', explode( '|', $line, 3 ) );
            if ( count( $parts ) >= 3 && ! empty( $parts[0] ) && ! empty( $parts[1] ) && ! empty( $parts[2] ) ) {
                $out[] = sanitize_text_field( $parts[0] ) . '|' . sanitize_text_field( $parts[1] ) . '|' . sanitize_text_field( $parts[2] );
            }
        }
        return implode( "\n", $out );
    }

    /**
     * Sanitiza a lista de serviços (uma por linha: "Nome" ou "Nome|URL")
     */
    public function sanitize_services( $input ) {
        if ( empty( $input ) ) {
            return '';
        }
        $lines = preg_split( "/\r\n|\n|\r/", $input );
        $out = array();
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) {
                continue;
            }
            $parts = explode( '|', $line, 2 );
            $name = trim( sanitize_text_field( $parts[0] ) );
            $url  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
            if ( ! empty( $name ) ) {
                if ( ! empty( $url ) ) {
                    if ( ! preg_match( '/^https?:\/\//i', $url ) ) {
                        $url = home_url( $url );
                    }
                    if ( filter_var( $url, FILTER_VALIDATE_URL ) ) {
                        $out[] = $name . '|' . esc_url_raw( $url );
                    } else {
                        $out[] = $name;
                    }
                } else {
                    $out[] = $name;
                }
            }
        }
        return implode( "\n", $out );
    }

    /**
     * Sanitiza a lista de áreas de atuação (areaServed)
     */
    public function sanitize_area_served( $input ) {
        if ( empty( $input ) ) {
            return '';
        }
        $lines = preg_split( "/\r\n|\n|\r/", $input );
        $out = array();
        foreach ( $lines as $line ) {
            $line = trim( sanitize_text_field( $line ) );
            if ( ! empty( $line ) ) {
                $out[] = $line;
            }
        }
        return implode( "\n", $out );
    }

    /**
     * Sanitiza o template de busca evitando duplicações e problemas com caracteres especiais.
     */
    public function sanitize_search_template( $input ) {
        $input = trim( $input );
        if ( empty( $input ) ) {
            return '/?s={search_term_string}';
        }
        
        // Decodifica para evitar que %7B vire um novo parâmetro na checagem
        $decoded = urldecode($input);

        if ( strpos( $decoded, '{search_term_string}' ) === false ) {
            if ( strpos( $input, '?' ) === false ) {
                $input = rtrim( $input, '/' ) . '/?s={search_term_string}';
            } else {
                $input .= '&s={search_term_string}';
            }
        }
        return $input; // Retorna sem esc_url_raw para não quebrar os brackets {}
    }

    /**
     * Sanitiza as configurações dos robôs
     */
    public function sanitize_bots_control( $input ) {
        $new_input = array();
        if ( is_array( $input ) ) {
            $known = self::ai_bots();
            foreach ( $input as $key => $value ) {
                $key   = sanitize_key( $key );
                $value = sanitize_text_field( $value );
                if ( isset( $known[ $key ] ) && in_array( $value, array( 'allow', 'block' ), true ) ) {
                    $new_input[ $key ] = $value;
                }
            }
        }
        return $new_input;
    }

    /**
     * Sanitiza os seletores para o SpeakableSpecification.
     * Aceita array ou texto com quebras de linha/virgulas.
     */
    public function sanitize_speakable_selectors( $input ) {
        if ( empty( $input ) ) {
            return array( '.entry-title', '.geo-ai-faq-question', '.geo-summary-text', '.geo-summary-box' );
        }

        $selectors = array();
        if ( is_array( $input ) ) {
            $raw = $input;
        } else {
            $raw = preg_split( "/\r\n|\n|\r|,/", $input );
        }

        foreach ( $raw as $s ) {
            $s = trim( $s );
            if ( $s === '' ) continue;
            // basic cleanup: remove surrounding quotes if present
            $s = trim( $s, "'\" " );
            $selectors[] = $s;
        }

        // Garantir array único e sem vazios
        $selectors = array_values( array_filter( array_unique( $selectors ) ) );
        if ( empty( $selectors ) ) {
            return array( '.entry-title', '.geo-ai-faq-question', '.geo-summary-text', '.geo-summary-box' );
        }
        return $selectors;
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
        // Carrega a classe de Schema (consolidada)
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-schema-clean.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-lang.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-faq-parser.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-content-checklist.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-indexnow.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-metaboxes.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-scores.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-blocks.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-expert-profile.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-llms-txt.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-bot-analytics.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-markdown.php';
        // Shortcodes and TinyMCE integration for Classic Editor
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-shortcodes.php';
        require_once GEO_OPTIMIZER_PATH . 'includes/class-geo-tinymce.php';
    }

    /**
     * Inicializa componentes
     */
    private function init_components() {
        new GEO_Schema();
        new GEO_Metaboxes();
        new GEO_Scores();
        if ( is_admin() ) {
            new GEO_Content_Checklist();
        }
        new GEO_Blocks();
        new GEO_Expert_Profile();
        new GEO_LLMS_Txt();
        new GEO_IndexNow();
        // Instancia o módulo de IA Analytics apenas se habilitado nas opções
        if ( '1' === get_option( 'geo_enable_analytics', '0' ) ) {
            new GEO_Bot_Analytics();
        }
        // Compatibilidade com Classic Editor: shortcodes e botão TinyMCE
        if ( class_exists( 'GEO_Shortcodes' ) ) {
            new GEO_Shortcodes();
        }
        if ( class_exists( 'GEO_Tinymce' ) ) {
            new GEO_Tinymce();
        }
    }

    /**
     * Inicializa os ganchos (hooks) do WordPress
     */
    private function init_hooks() {
        add_action( 'init', function () {
            load_plugin_textdomain( 'geo-optimizer', false, dirname( plugin_basename( GEO_OPTIMIZER_FILE ) ) . '/languages' );
        } );


        // Adicionar o menu no Painel Administrativo
        add_action( 'admin_menu', array( $this, 'create_admin_menu' ) );

        // Enfileirar scripts e estilos (assets)
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        // Visual dos blocos/shortcodes: carrega no site e dentro do editor.
        add_action( 'enqueue_block_assets', array( $this, 'enqueue_content_styles' ) );

        // Gerenciar Robots.txt para IAs
        add_filter( 'robots_txt', array( $this, 'manage_ai_robots' ), 100, 2 );

        // Download da documentação (antes de qualquer output no admin)
        add_action( 'admin_init', array( $this, 'maybe_serve_doc_download' ) );
    }

    /**
     * Serve o arquivo de documentação para download (Doc.pdf ou doc.txt).
     * Roda em admin_init para não enviar HTML antes do PDF.
     */
    public function maybe_serve_doc_download() {
        if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'geo-optimizer' || ! isset( $_GET['geo_download_doc'] ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $pdf_file = GEO_OPTIMIZER_PATH . 'Doc.pdf';
        $txt_file = GEO_OPTIMIZER_PATH . 'doc.txt';
        if ( file_exists( $pdf_file ) ) {
            header( 'Content-Type: application/pdf' );
            header( 'Content-Disposition: attachment; filename="Doc.pdf"' );
            header( 'Content-Length: ' . filesize( $pdf_file ) );
            header( 'Cache-Control: no-store, no-cache, must-revalidate' );
            header( 'Pragma: no-cache' );
            header( 'Content-Description: File Transfer' );
            readfile( $pdf_file );
            exit;
        }
        if ( file_exists( $txt_file ) ) {
            header( 'Content-Type: text/plain; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="geo-optimizer-documentacao.txt"' );
            header( 'Content-Length: ' . filesize( $txt_file ) );
            header( 'Cache-Control: no-store, no-cache, must-revalidate' );
            header( 'Pragma: no-cache' );
            header( 'Content-Description: File Transfer' );
            readfile( $txt_file );
            exit;
        }
    }

    /**
     * Gerencia as regras do Robots.txt para bots de IA
     */
    public function manage_ai_robots( $output, $public ) {
        $bots_control = get_option( 'geo_bots_control', array() );

        // Site oculto aos buscadores (robots.txt já bloqueia tudo): nada a acrescentar.
        if ( empty( $bots_control ) || ! $public ) {
            return $output;
        }

        $rules = "
# GEO Optimizer: AI Bots Control
";
        $count = 0;

        foreach ( self::ai_bots() as $key => $ua ) {
            if ( empty( $bots_control[ $key ] ) ) {
                continue;
            }
            if ( 'block' === $bots_control[ $key ] ) {
                $rules .= "User-agent: {$ua}
Disallow: /

";
                $count++;
            } elseif ( 'allow' === $bots_control[ $key ] ) {
                $rules .= "User-agent: {$ua}
Allow: /

";
                $count++;
            }
        }

        return $count ? $output . $rules : $output;
    }

    /**
     * Robôs de IA gerenciáveis: chave da opção => User-agent no robots.txt.
     */
    public static function ai_bots() {
        return array(
            'gptbot'            => 'GPTBot',
            'oai_searchbot'     => 'OAI-SearchBot',
            'chatgpt_user'      => 'ChatGPT-User',
            'claudebot'         => 'ClaudeBot',
            'perplexity'        => 'PerplexityBot',
            'google_extended'   => 'Google-Extended',
            'applebot_extended' => 'Applebot-Extended',
            'ccbot'             => 'CCBot',
        );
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
        $enable_analytics = get_option( 'geo_enable_analytics', '0' );

        // Números do cabeçalho (lidos das opções reais do plugin).
        $schema_toggles = get_option( 'geo_schema_toggles', array() );
        $schema_ativos  = count( array_filter( (array) $schema_toggles, static fn( $v ) => '1' === (string) $v ) );
        $bots_bloqueados = count( array_filter( (array) $bots_control, static fn( $v ) => 'block' === $v ) );
        $indexnow_ativo = GEO_IndexNow::is_enabled();
        ?>
        <div class="wrap geo-settings">
            <header class="geo-hero">
                <div class="geo-hero__main">
                    <span class="geo-hero__eyebrow"><?php esc_html_e( 'Generative Engine Optimization', 'geo-optimizer' ); ?></span>
                    <h1><?php esc_html_e( 'GEO Optimizer', 'geo-optimizer' ); ?></h1>
                    <p><?php esc_html_e( 'Deixe o conteúdo do site pronto para ser citado por ChatGPT, Gemini, Claude e Perplexity.', 'geo-optimizer' ); ?></p>
                </div>
                <dl class="geo-hero__stats">
                    <div>
                        <dt><?php esc_html_e( 'Schemas ativos', 'geo-optimizer' ); ?></dt>
                        <dd><?php echo (int) $schema_ativos; ?></dd>
                    </div>
                    <div>
                        <dt><?php esc_html_e( 'Robôs bloqueados', 'geo-optimizer' ); ?></dt>
                        <dd><?php echo (int) $bots_bloqueados; ?></dd>
                    </div>
                    <div>
                        <dt>IndexNow</dt>
                        <dd class="<?php echo $indexnow_ativo ? 'is-on' : 'is-off'; ?>"><?php echo $indexnow_ativo ? esc_html__( 'Ativo', 'geo-optimizer' ) : esc_html__( 'Inativo', 'geo-optimizer' ); ?></dd>
                    </div>
                    <div>
                        <dt>IA Analytics</dt>
                        <dd class="<?php echo '1' === $enable_analytics ? 'is-on' : 'is-off'; ?>"><?php echo '1' === $enable_analytics ? esc_html__( 'Ativo', 'geo-optimizer' ) : esc_html__( 'Inativo', 'geo-optimizer' ); ?></dd>
                    </div>
                </dl>
            </header>
            <hr class="wp-header-end">

            <form method="post" action="options.php">
                <?php settings_fields( 'geo_optimizer_settings' ); ?>
                
                <div class="nav-tab-wrapper">
                    <a href="#tab-status" class="nav-tab nav-tab-active"><?php esc_html_e( 'Status', 'geo-optimizer' ); ?></a>
                    <a href="#tab-pontuacoes" class="nav-tab"><?php esc_html_e( 'Pontuações GEO', 'geo-optimizer' ); ?></a>
                    <?php if ( '1' === $enable_analytics ) : ?>
                        <a href="#tab-analytics" class="nav-tab"><?php esc_html_e( 'IA Analytics', 'geo-optimizer' ); ?></a>
                    <?php endif; ?>
                    
                    <a href="#tab-robots" class="nav-tab"><?php esc_html_e( 'Controle de Robôs', 'geo-optimizer' ); ?></a>
                    <a href="#tab-indexnow" class="nav-tab"><?php esc_html_e( 'IndexNow', 'geo-optimizer' ); ?></a>
                    <a href="#tab-site" class="nav-tab"><?php esc_html_e( 'Site & Schema', 'geo-optimizer' ); ?></a>
                    <a href="#tab-documentacao" class="nav-tab"><?php esc_html_e( 'Documentação', 'geo-optimizer' ); ?></a>
                </div>

                <div id="tab-status" class="tab-content active" style="display: block;">
                    <p class="geo-intro"><?php esc_html_e( 'O GEO (Generative Engine Optimization) foca em tornar seu conteúdo a fonte preferida para IAs.', 'geo-optimizer' ); ?></p>

                    <h2 class="geo-section-title"><?php esc_html_e( 'Funcionalidades Ativas', 'geo-optimizer' ); ?></h2>
                    <table class="widefat fixed geo-features" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="manage-column" scope="col"><?php esc_html_e( 'Funcionalidade', 'geo-optimizer' ); ?></th>
                                <th class="manage-column" scope="col"><?php esc_html_e( 'Status', 'geo-optimizer' ); ?></th>
                                <th class="manage-column" scope="col"><?php esc_html_e( 'Descrição', 'geo-optimizer' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- <tr>
                                <td><strong>llms.txt</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Sumário e export em texto em /llms.txt e /llms-full.txt para crawlers de IA.', 'geo-optimizer' ); ?></td>
                            </tr> -->
                            <tr class="alternate">
                                <td><strong>AI Bot Analytics</strong></td>
                                <td>
                                    <?php if ( '1' === $enable_analytics ) : ?>
                                        <span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span>
                                    <?php else : ?>
                                        <span class="geo-pill is-off">— <?php esc_html_e( 'Desativado', 'geo-optimizer' ); ?></span> <a href="#tab-robots" class="geo-link-tab"><?php esc_html_e( 'Ativar', 'geo-optimizer' ); ?></a>
                                    <?php endif; ?>
                                </td>
                                <td><?php esc_html_e( 'Monitoramento em tempo real de acessos de modelos de IA.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>AI Fact-Sheet</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Extração de fatos principais para resumos de IA via metadados.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Advanced Schema</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'JSON-LD estruturado em @graph para máxima autoridade (E-E-A-T).', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>FAQPage</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Schema FAQPage a partir de blocos/shortcodes de FAQ; primeira camada e links internos automáticos.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Speakable</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'SpeakableSpecification no JSON-LD para assistentes de voz (Google Assistant, Alexa).', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>Person (E-E-A-T)</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Schema Person do autor com jobTitle, sameAs (LinkedIn etc.) e knowsAbout (especialidades).', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Citações</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Citation no Article e blocos/shortcodes de fontes para autoridade.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>BreadcrumbList</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Schema BreadcrumbList (Home + página atual) no JSON-LD.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Blocos / Shortcodes GEO</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Resumo, FAQ, Citação, Fontes e Tabela de comparação (Gutenberg + Classic Editor).', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>Links internos em FAQ</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Substituição automática de serviços (ex.: Branding) por links nas respostas de FAQ.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Controle de robôs de IA</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Configuração de robots.txt para GPTBot, PerplexityBot, Google-Extended, CCBot.', 'geo-optimizer' ); ?></td>
                            </tr>
                            <tr class="alternate">
                                <td><strong>Integração Yoast SEO</strong></td>
                                <td><span class="geo-pill is-on">✔ <?php esc_html_e( 'Ativo', 'geo-optimizer' ); ?></span></td>
                                <td><?php esc_html_e( 'Enriquecimento do gráfico de schema do Yoast com dados GEO quando o Yoast está ativo.', 'geo-optimizer' ); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div id="tab-pontuacoes" class="tab-content" style="display:none;">
                    <?php GEO_Scores::render(); ?>
                </div>

                <?php if ( '1' === $enable_analytics ) : ?>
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
                <?php endif; ?>

               

                <div id="tab-robots" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'Gestão de Crawlers de IA', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'Escolha quais robôs podem acessar seu conteúdo para treinamento ou citações.', 'geo-optimizer' ); ?></p>
                    <?php if ( file_exists( ABSPATH . 'robots.txt' ) ) : ?>
                        <div class="notice notice-warning inline"><p><?php esc_html_e( 'Existe um arquivo robots.txt físico na raiz do site. Enquanto ele existir, o WordPress não gera o robots.txt virtual e estas regras não serão aplicadas. Apague o arquivo ou copie as regras para ele.', 'geo-optimizer' ); ?></p></div>
                    <?php endif; ?>
                    
                    <table class="form-table">
                        <tr>
                            <th><?php esc_html_e( 'Registrar visitas de robôs de IA', 'geo-optimizer' ); ?></th>
                            <td>
                                <input type="hidden" name="geo_enable_analytics" value="0">
                                <label>
                                    <input type="checkbox" name="geo_enable_analytics" value="1" <?php checked( $enable_analytics, '1' ); ?>>
                                    <?php esc_html_e( 'Ativar o AI Bot Analytics', 'geo-optimizer' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'Guarda quando um robô de IA (GPTBot, ClaudeBot, PerplexityBot e outros) visita uma página do site. Depois de salvar, aparece a aba "IA Analytics" com as 100 visitas mais recentes: robô, página, data e IP (anonimizado). Só robôs que se identificam são detectados, e o registro começa a contar a partir do momento em que você ativa.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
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
                        <?php
                        $extra_bots = array(
                            'oai_searchbot'     => array( 'OAI-SearchBot (ChatGPT Search)', __( 'Rastreador de busca do ChatGPT. Permitir ajuda a aparecer nas respostas do ChatGPT Search.', 'geo-optimizer' ) ),
                            'chatgpt_user'      => array( 'ChatGPT-User', __( 'Acessos feitos quando um usuário pede ao ChatGPT para abrir uma página.', 'geo-optimizer' ) ),
                            'claudebot'         => array( 'ClaudeBot (Anthropic)', __( 'Rastreador da Anthropic (Claude).', 'geo-optimizer' ) ),
                            'applebot_extended' => array( 'Applebot-Extended (Apple)', __( 'Controla o uso do conteúdo para treinar os modelos de IA da Apple.', 'geo-optimizer' ) ),
                        );
                        foreach ( $extra_bots as $bot_key => $bot_info ) :
                            $current = isset( $bots_control[ $bot_key ] ) ? $bots_control[ $bot_key ] : '';
                            ?>
                        <tr>
                            <th><?php echo esc_html( $bot_info[0] ); ?></th>
                            <td>
                                <select name="geo_bots_control[<?php echo esc_attr( $bot_key ); ?>]">
                                    <option value="" <?php selected( $current, '' ); ?>><?php esc_html_e( 'Não alterar (padrão do robots.txt)', 'geo-optimizer' ); ?></option>
                                    <option value="allow" <?php selected( $current, 'allow' ); ?>><?php esc_html_e( 'Permitir', 'geo-optimizer' ); ?></option>
                                    <option value="block" <?php selected( $current, 'block' ); ?>><?php esc_html_e( 'Bloquear', 'geo-optimizer' ); ?></option>
                                </select>
                                <p class="description"><?php echo esc_html( $bot_info[1] ); ?></p>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <div id="tab-indexnow" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'IndexNow', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'Avisa Bing, Yandex e outros buscadores participantes assim que uma página é publicada, atualizada ou despublicada. O Google não participa do IndexNow: para ele, mantenha o sitemap.', 'geo-optimizer' ); ?></p>
                    <?php
                    $inx     = GEO_IndexNow::settings();
                    $inx_log = GEO_IndexNow::get_log();
                    ?>
                    <?php if ( ! GEO_IndexNow::is_reachable_site() ) : ?>
                        <div class="notice notice-warning inline"><p><?php esc_html_e( 'O endereço atual do site não é público (ambiente local). Os envios serão ignorados até o site estar em um domínio acessível pela internet.', 'geo-optimizer' ); ?></p></div>
                    <?php endif; ?>
                    <table class="form-table">
                        <tr>
                            <th><?php esc_html_e( 'Ativar IndexNow', 'geo-optimizer' ); ?></th>
                            <td>
                                <input type="hidden" name="<?php echo esc_attr( GEO_IndexNow::OPTION ); ?>[_present]" value="1">
                                <label>
                                    <input type="checkbox" name="<?php echo esc_attr( GEO_IndexNow::OPTION ); ?>[enabled]" value="1" <?php checked( $inx['enabled'], '1' ); ?>>
                                    <?php esc_html_e( 'Enviar URLs automaticamente ao publicar, atualizar ou remover conteúdo', 'geo-optimizer' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Arquivo da chave', 'geo-optimizer' ); ?></th>
                            <td>
                                <?php if ( $inx['key'] ) : ?>
                                    <a href="<?php echo esc_url( GEO_IndexNow::key_url() ); ?>" target="_blank" rel="noopener"><code><?php echo esc_html( GEO_IndexNow::key_url() ); ?></code></a>
                                    <p class="description"><?php esc_html_e( 'Este endereço precisa abrir no navegador mostrando a chave. É assim que os buscadores confirmam que o site é seu.', 'geo-optimizer' ); ?></p>
                                    <p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=geo_indexnow_regen' ), 'geo_indexnow_regen' ) ); ?>"><?php esc_html_e( 'Gerar nova chave', 'geo-optimizer' ); ?></a></p>
                                <?php else : ?>
                                    <p class="description"><?php esc_html_e( 'A chave é criada ao salvar com o IndexNow ativado.', 'geo-optimizer' ); ?></p>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ( GEO_IndexNow::is_enabled() ) : ?>
                        <tr>
                            <th><?php esc_html_e( 'Teste', 'geo-optimizer' ); ?></th>
                            <td><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=geo_indexnow_ping' ), 'geo_indexnow_ping' ) ); ?>"><?php esc_html_e( 'Enviar a página inicial agora', 'geo-optimizer' ); ?></a></td>
                        </tr>
                        <?php endif; ?>
                    </table>

                    <h3><?php esc_html_e( 'Últimos envios', 'geo-optimizer' ); ?></h3>
                    <?php if ( empty( $inx_log ) ) : ?>
                        <p class="description"><?php esc_html_e( 'Nenhum envio registrado ainda.', 'geo-optimizer' ); ?></p>
                    <?php else : ?>
                        <table class="widefat striped" style="max-width:900px;">
                            <thead><tr>
                                <th><?php esc_html_e( 'Data', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'URL', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'HTTP', 'geo-optimizer' ); ?></th>
                                <th><?php esc_html_e( 'Resultado', 'geo-optimizer' ); ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ( array_slice( $inx_log, 0, 20 ) as $entry ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $entry['time'] ); ?></td>
                                    <td><?php echo esc_html( $entry['url'] ); ?><?php echo ( $entry['count'] > 1 ) ? ' +' . (int) ( $entry['count'] - 1 ) : ''; ?></td>
                                    <td><?php echo $entry['code'] ? (int) $entry['code'] : '—'; ?></td>
                                    <td><?php echo esc_html( $entry['message'] ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=geo_indexnow_clear' ), 'geo_indexnow_clear' ) ); ?>"><?php esc_html_e( 'Limpar registro', 'geo-optimizer' ); ?></a></p>
                    <?php endif; ?>
                </div>

                <div id="tab-site" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'Site & Schema', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'Configurações para organização, logo e mecanismo de busca (usado no JSON-LD).', 'geo-optimizer' ); ?></p>

                    <?php
                    $org_same_as = get_option( 'geo_org_same_as', '' );
                    $search_template = get_option( 'geo_search_url_template', '/?s={search_term_string}' );
                    $local_data = get_option( 'geo_local_business_data', array() );
                    $toggles = get_option( 'geo_schema_toggles', array(
                        'organization' => '1',
                        'localbusiness'=> '0',
                        'website'      => '1',
                        'person'       => '1',
                        'webpage'      => '1',
                        'breadcrumbs'  => '1',
                        'faq'          => '1',
                        'citations'    => '1'
                    ) );
                    ?>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Componentes JSON-LD', 'geo-optimizer' ); ?></th>
                            <td>
                                <fieldset>
                                    <label><input type="checkbox" name="geo_schema_toggles[organization]" value="1" <?php checked( $toggles['organization'] ?? '0', '1' ); ?>> <?php esc_html_e( 'Organization (Marca)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Dados da empresa (nome, logo, redes sociais) para as IAs saberem quem é a marca.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[localbusiness]" value="1" <?php checked( $toggles['localbusiness'] ?? '0', '1' ); ?>> <?php esc_html_e( 'LocalBusiness (Negócio Local)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Só use se atende clientes num endereço físico. Libera os campos de endereço abaixo.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[website]" value="1" <?php checked( $toggles['website'] ?? '0', '1' ); ?>> <?php esc_html_e( 'WebSite (Busca)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Informa que o site tem busca interna, para buscadores e IAs usarem.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[person]" value="1" <?php checked( $toggles['person'] ?? '0', '1' ); ?>> <?php esc_html_e( 'Person (Autor/E-E-A-T)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Mostra o autor do texto como pessoa real, o que reforça a confiança no conteúdo.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[webpage]" value="1" <?php checked( $toggles['webpage'] ?? '0', '1' ); ?>> <?php esc_html_e( 'WebPage / Article (Conteúdo)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Descreve cada página ou artigo: título, data de publicação e autor.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[breadcrumbs]" value="1" <?php checked( $toggles['breadcrumbs'] ?? '0', '1' ); ?>> <?php esc_html_e( 'BreadcrumbList', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Caminho de navegação (Início > Blog > Artigo) em cada página.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[faq]" value="1" <?php checked( $toggles['faq'] ?? '0', '1' ); ?>> <?php esc_html_e( 'FAQPage (Auto-detect)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Encontra perguntas e respostas nos blocos de FAQ e gera o schema automaticamente.', 'geo-optimizer' ); ?></small></label>
                                    <label><input type="checkbox" name="geo_schema_toggles[citations]" value="1" <?php checked( $toggles['citations'] ?? '0', '1' ); ?>> <?php esc_html_e( 'Citations (Fontes)', 'geo-optimizer' ); ?><small class="geo-hint"><?php esc_html_e( 'Registra as fontes citadas no texto, o que passa credibilidade.', 'geo-optimizer' ); ?></small></label>
                                </fieldset>
                                <p class="description"><?php esc_html_e( 'Escolha quais blocos de dados o plugin deve tentar injetar.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr class="localbusiness-fields" style="<?php echo (isset($toggles['localbusiness']) && $toggles['localbusiness'] == '1') ? '' : 'display:none;'; ?>">
                            <th scope="row"><?php esc_html_e( 'Dados do Negócio Local', 'geo-optimizer' ); ?></th>
                            <td>
                                <label><?php esc_html_e( 'Endereço:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[address]" value="<?php echo esc_attr($local_data['address'] ?? ''); ?>" placeholder="Rua das Flores, 123, sala 4" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Cidade:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[city]" value="<?php echo esc_attr($local_data['city'] ?? ''); ?>" placeholder="São Paulo" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Estado/Região:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[region]" value="<?php echo esc_attr($local_data['region'] ?? ''); ?>" placeholder="SP" style="width:100%;"><br>
                                <label><?php esc_html_e( 'CEP:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[postcode]" value="<?php echo esc_attr($local_data['postcode'] ?? ''); ?>" placeholder="01234-567" style="width:100%;"><br>
                                <label><?php esc_html_e( 'País (sigla de 2 letras):', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[country]" value="<?php echo esc_attr($local_data['country'] ?? 'BR'); ?>" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Latitude:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[lat]" value="<?php echo esc_attr($local_data['lat'] ?? ''); ?>" placeholder="-23.550520" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Longitude:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[lng]" value="<?php echo esc_attr($local_data['lng'] ?? ''); ?>" placeholder="-46.633308" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Telefone:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[telephone]" value="<?php echo esc_attr($local_data['telephone'] ?? ''); ?>" placeholder="+55 11 99999-9999" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Faixa de Preço:', 'geo-optimizer' ); ?></label><br>
                                <input type="text" name="geo_local_business_data[priceRange]" value="<?php echo esc_attr($local_data['priceRange'] ?? ''); ?>" placeholder="$$" style="width:100%;"><br>
                                <label><?php esc_html_e( 'Horário de funcionamento:', 'geo-optimizer' ); ?></label><br>
                                <?php $opening_hours = get_option( 'geo_local_opening_hours', '' ); ?>
                                <textarea name="geo_local_opening_hours" rows="4" style="width:100%;" placeholder="Monday,Tuesday,Wednesday,Thursday,Friday|09:00|18:00&#10;Saturday|10:00|14:00"><?php echo esc_textarea( $opening_hours ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Formato: dia|abre|fecha por linha. Ex: Monday-Friday|09:00|18:00 ou Saturday|10:00|14:00. Vai para openingHoursSpecification no schema.', 'geo-optimizer' ); ?></p>
                                <p class="description"><?php esc_html_e( 'Estes dados serão usados globalmente se o componente LocalBusiness estiver ativo.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Organization sameAs (URLs)', 'geo-optimizer' ); ?></th>
                            <td>
                                <textarea name="geo_org_same_as" rows="4" cols="50" style="width:100%;" placeholder="https://www.linkedin.com/company/sua-empresa&#10;https://www.instagram.com/sua-empresa&#10;https://www.youtube.com/@sua-empresa"><?php echo esc_textarea( $org_same_as ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Perfis oficiais da empresa em outros sites (LinkedIn, Instagram, YouTube, Wikipedia). Cole um link por linha, com o endereço completo começando em https://. Assim as IAs confirmam que todos esses perfis pertencem à mesma marca.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Dados da Organization (logo, dono, contato)', 'geo-optimizer' ); ?></th>
                            <td>
                                <?php
                                $org_data = get_option( 'geo_org_data', array() );
                                $org_data = wp_parse_args( $org_data, array(
                                    'founder_name'   => '',
                                    'founder_url'    => '',
                                    'founder_same_as'=> '',
                                    'logo'           => '',
                                    'description'    => '',
                                    'founding_date'  => '',
                                    'email'          => '',
                                    'telephone'      => '',
                                    'legal_name'     => '',
                                ) );
                                ?>
                                <p class="description" style="margin-bottom: 15px;"><?php esc_html_e( 'O dono/fundador é usado como autor em páginas. Em posts, o autor do post é usado. Logo pode ser deixado em branco para usar o ícone do site (Aparência → Personalizar).', 'geo-optimizer' ); ?></p>
                                <div class="geo-fields">
                                    <p class="geo-fields__group"><?php esc_html_e( 'Dono/Fundador (para páginas)', 'geo-optimizer' ); ?></p>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Nome', 'geo-optimizer' ); ?></span>
                                        <input type="text" name="geo_org_data[founder_name]" value="<?php echo esc_attr( $org_data['founder_name'] ); ?>" placeholder="<?php esc_attr_e( 'Nome do dono', 'geo-optimizer' ); ?>">
                                    </label>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'URL', 'geo-optimizer' ); ?></span>
                                        <input type="url" name="geo_org_data[founder_url]" value="<?php echo esc_attr( $org_data['founder_url'] ); ?>" placeholder="<?php esc_attr_e( 'LinkedIn, site', 'geo-optimizer' ); ?>">
                                    </label>
                                    <label class="geo-field geo-field--full">
                                        <span><?php esc_html_e( 'Outras URLs', 'geo-optimizer' ); ?></span>
                                        <textarea name="geo_org_data[founder_same_as]" rows="2" placeholder="<?php esc_attr_e( 'Uma por linha', 'geo-optimizer' ); ?>"><?php echo esc_textarea( $org_data['founder_same_as'] ); ?></textarea>
                                    </label>

                                    <p class="geo-fields__group"><?php esc_html_e( 'Empresa', 'geo-optimizer' ); ?></p>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Razão social', 'geo-optimizer' ); ?></span>
                                        <input type="text" name="geo_org_data[legal_name]" value="<?php echo esc_attr( $org_data['legal_name'] ); ?>" placeholder="<?php esc_attr_e( 'Nome legal da empresa', 'geo-optimizer' ); ?>">
                                    </label>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Data de fundação', 'geo-optimizer' ); ?></span>
                                        <input type="text" name="geo_org_data[founding_date]" value="<?php echo esc_attr( $org_data['founding_date'] ); ?>" placeholder="2015 ou 2015-03-15">
                                    </label>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Email', 'geo-optimizer' ); ?></span>
                                        <input type="email" name="geo_org_data[email]" value="<?php echo esc_attr( $org_data['email'] ); ?>">
                                    </label>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Telefone', 'geo-optimizer' ); ?></span>
                                        <input type="text" name="geo_org_data[telephone]" value="<?php echo esc_attr( $org_data['telephone'] ); ?>" placeholder="+55 11 99999-9999">
                                    </label>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Logo (URL)', 'geo-optimizer' ); ?></span>
                                        <input type="url" name="geo_org_data[logo]" value="<?php echo esc_attr( $org_data['logo'] ); ?>" placeholder="<?php esc_attr_e( 'Vazio usa o ícone do site', 'geo-optimizer' ); ?>">
                                    </label>
                                    <label class="geo-field">
                                        <span><?php esc_html_e( 'Descrição', 'geo-optimizer' ); ?></span>
                                        <input type="text" name="geo_org_data[description]" value="<?php echo esc_attr( $org_data['description'] ); ?>" placeholder="<?php esc_attr_e( 'Vazio usa a descrição do site', 'geo-optimizer' ); ?>">
                                    </label>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Serviços oferecidos', 'geo-optimizer' ); ?></th>
                            <td>
                                <?php $geo_services = get_option( 'geo_services', '' ); ?>
                                <textarea name="geo_services" rows="6" cols="50" style="width:100%;" placeholder="Rebranding&#10;Branding|/servicos/branding&#10;Social Media|/servicos/social-media"><?php echo esc_textarea( $geo_services ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Um serviço por linha. Use "Nome" ou "Nome|URL" (ex: Rebranding ou Branding|/servicos/branding). Organization: makesOffer. LocalBusiness: serviceType e makesOffer.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Onde atuamos (areaServed)', 'geo-optimizer' ); ?></th>
                            <td>
                                <?php $geo_area_served = get_option( 'geo_area_served', '' ); ?>
                                <textarea name="geo_area_served" rows="4" cols="50" style="width:100%;" placeholder="Portugal&#10;Brasil"><?php echo esc_textarea( $geo_area_served ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Países ou regiões onde vocês atuam (um por linha). Ex: Portugal, Brasil, São Paulo. Aparece em Organization e LocalBusiness como areaServed no schema.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Search URL Template', 'geo-optimizer' ); ?></th>
                            <td>
                                <input type="text" name="geo_search_url_template" value="<?php echo esc_attr( $search_template ); ?>" placeholder="/?s={search_term_string}" style="width:100%;" />
                                <p class="description"><?php esc_html_e( 'Endereço que o site usa quando alguém faz uma busca. Deixe {search_term_string} onde entra o termo buscado. No WordPress padrão, não precisa mudar: /?s={search_term_string}.', 'geo-optimizer' ); ?></p>
                                <p class="description"><?php esc_html_e( 'Dica: Defina o ícone do site em Aparência → Personalizar → Identidade do site para preencher automaticamente o logo no Schema.', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Speakable CSS Selectors', 'geo-optimizer' ); ?></th>
                            <td>
                                <?php
                                $speakable_config = get_option( 'geo_speakable_config', array(
                                    'h1'      => '.entry-title',
                                    'faq'     => '.geo-ai-faq-question',
                                    'summary' => '.geo-summary-text',
                                    'custom'  => '.geo-summary-box'
                                ) );
                                ?>
                                <div style="margin-bottom: 10px;">
                                    <label style="display:inline-block; width:100px;"><strong>H1 / Title:</strong></label>
                                    <input type="text" name="geo_speakable_config[h1]" value="<?php echo esc_attr( $speakable_config['h1'] ?? '.entry-title' ); ?>" placeholder=".entry-title" style="width:300px;">
                                </div>
                                <div style="margin-bottom: 10px;">
                                    <label style="display:inline-block; width:100px;"><strong>FAQ:</strong></label>
                                    <input type="text" name="geo_speakable_config[faq]" value="<?php echo esc_attr( $speakable_config['faq'] ?? '.geo-ai-faq-question' ); ?>" placeholder=".geo-ai-faq-question" style="width:300px;">
                                </div>
                                <div style="margin-bottom: 10px;">
                                    <label style="display:inline-block; width:100px;"><strong>Summary:</strong></label>
                                    <input type="text" name="geo_speakable_config[summary]" value="<?php echo esc_attr( $speakable_config['summary'] ?? '.geo-summary-text' ); ?>" placeholder=".geo-summary-text" style="width:300px;">
                                </div>
                                <div style="margin-bottom: 10px;">
                                    <label style="display:inline-block; width:100px;"><strong>Custom:</strong></label>
                                    <textarea name="geo_speakable_config[custom]" rows="2" style="width:300px;" placeholder=".geo-summary-box"><?php echo esc_textarea( $speakable_config['custom'] ?? '' ); ?></textarea>
                                </div>
                                <p class="description"><?php esc_html_e( 'Seletores CSS para elementos que devem ser destacados para assistentes de voz (Google Assistant, Alexa).', 'geo-optimizer' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e( 'Links Internos Automáticos (FAQ)', 'geo-optimizer' ); ?></th>
                            <td>
                                <?php
                                $internal_links = get_option( 'geo_internal_links', array(
                                    'Branding' => '',
                                    'Social Media' => '',
                                    'SEO' => '',
                                    'Marketing Digital' => '',
                                ) );
                                ?>
                                <p class="description" style="margin-bottom: 15px;">
                                    <?php esc_html_e( 'Configure serviços que devem ser automaticamente linkados quando mencionados nas respostas de FAQ. Exemplo: se você mencionar "Branding" em uma resposta, será criado um link automático para a página configurada.', 'geo-optimizer' ); ?>
                                </p>
                                <div id="geo-internal-links-list" style="margin-bottom: 15px;">
                                    <?php
                                    $link_index = 0;
                                    foreach ( $internal_links as $service => $url ) {
                                        ?>
                                        <div class="geo-internal-link-row" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                                            <input type="text" 
                                                   name="geo_internal_links[<?php echo esc_attr( $link_index ); ?>][service]" 
                                                   value="<?php echo esc_attr( $service ); ?>" 
                                                   placeholder="<?php esc_attr_e( 'Nome do Serviço (ex: Branding)', 'geo-optimizer' ); ?>"
                                                   style="flex: 1; min-width: 200px;" />
                                            <input type="url" 
                                                   name="geo_internal_links[<?php echo esc_attr( $link_index ); ?>][url]" 
                                                   value="<?php echo esc_attr( $url ); ?>" 
                                                   placeholder="<?php esc_attr_e( 'URL da página (ex: /servicos/branding)', 'geo-optimizer' ); ?>"
                                                   style="flex: 2; min-width: 300px;" />
                                            <button type="button" class="button button-secondary geo-remove-link" style="flex-shrink: 0;"><?php esc_html_e( 'Remover', 'geo-optimizer' ); ?></button>
                                        </div>
                                        <?php
                                        $link_index++;
                                    }
                                    ?>
                                </div>
                                <button type="button" id="geo-add-internal-link" class="button button-secondary"><?php esc_html_e( '+ Adicionar Serviço', 'geo-optimizer' ); ?></button>
                                <p class="description" style="margin-top: 10px;">
                                    <?php esc_html_e( '💡 Dica: Use nomes exatos dos serviços como aparecem no conteúdo. Os links serão criados automaticamente quando esses termos forem mencionados nas respostas de FAQ.', 'geo-optimizer' ); ?>
                                </p>
                                <script>
                                (function() {
                                    let linkIndex = <?php echo $link_index; ?>;
                                    document.getElementById('geo-add-internal-link').addEventListener('click', function() {
                                        const row = document.createElement('div');
                                        row.className = 'geo-internal-link-row';
                                        row.style.cssText = 'display: flex; gap: 10px; margin-bottom: 10px; align-items: center;';
                                        row.innerHTML = '<input type="text" name="geo_internal_links[' + linkIndex + '][service]" value="" placeholder="<?php esc_attr_e( 'Nome do Serviço', 'geo-optimizer' ); ?>" style="flex: 1; min-width: 200px;" />' +
                                                       '<input type="url" name="geo_internal_links[' + linkIndex + '][url]" value="" placeholder="<?php esc_attr_e( 'URL da página', 'geo-optimizer' ); ?>" style="flex: 2; min-width: 300px;" />' +
                                                       '<button type="button" class="button button-secondary geo-remove-link" style="flex-shrink: 0;"><?php esc_html_e( 'Remover', 'geo-optimizer' ); ?></button>';
                                        document.getElementById('geo-internal-links-list').appendChild(row);
                                        linkIndex++;
                                        row.querySelector('.geo-remove-link').addEventListener('click', function() {
                                            row.remove();
                                        });
                                    });
                                    document.querySelectorAll('.geo-remove-link').forEach(function(btn) {
                                        btn.addEventListener('click', function() {
                                            this.closest('.geo-internal-link-row').remove();
                                        });
                                    });
                                })();
                                </script>
                            </td>
                        </tr>
                    </table>
                </div>

                <div id="tab-documentacao" class="tab-content" style="display:none; margin-top:20px;">
                    <h2><?php esc_html_e( 'Documentação', 'geo-optimizer' ); ?></h2>
                    <p><?php esc_html_e( 'O GEO Optimizer é um plugin de WordPress focado em Generative Engine Optimization (GEO): torna o conteúdo do site legível e confiável para motores de busca e para modelos de linguagem (ChatGPT, Gemini, Claude, Perplexity, SGE). Ele gera dados estruturados (Schema.org), FAQPage, Speakable, perfis de autor (E-E-A-T), citações e blocos/shortcodes para resumo, FAQ e fontes.', 'geo-optimizer' ); ?></p>
                    <p><strong><?php esc_html_e( 'Feito para:', 'geo-optimizer' ); ?></strong> <a href="https://agenciafome.com/" target="_blank" rel="noopener">Agência FOME</a> — <a href="https://agenciafome.com/" target="_blank" rel="noopener">https://agenciafome.com/</a></p>
                    <p>
                        <a href="<?php echo esc_url( add_query_arg( 'geo_download_doc', '1', admin_url( 'admin.php?page=geo-optimizer' ) ) ); ?>" class="button button-primary" download="Doc.pdf">
                            <?php esc_html_e( 'Baixar Documentação', 'geo-optimizer' ); ?>
                        </a>
                        <span class="description" style="margin-left:10px;"><?php esc_html_e( 'Faz o download do arquivo com todas as funcionalidades, configurações, shortcodes e campos do plugin.', 'geo-optimizer' ); ?></span>
                    </p>
                </div>

                <?php submit_button(); ?>
            </form>

            <p class="geo-credit">
                <?php esc_html_e( 'Desenvolvido por', 'geo-optimizer' ); ?>
                <a href="https://github.com/bg21" target="_blank" rel="noopener">Juliana Costa</a>
            </p>
        </div>

        <script>
            (function() {
                console.log('GEO Optimizer: Script de abas carregado');
                
                function switchTab(targetId) {
                    if (!targetId || targetId === '#') return;
                    
                    const tabs = document.querySelectorAll('.nav-tab');
                    const contents = document.querySelectorAll('.tab-content');
                    
                    // Remove classes ativas de todas as abas
                    tabs.forEach(tab => tab.classList.remove('nav-tab-active'));
                    
                    // Ativa a aba correta
                    const activeTab = document.querySelector('.nav-tab[href="' + targetId + '"]');
                    if (activeTab) activeTab.classList.add('nav-tab-active');

                    // Esconde todos os conteúdos
                    contents.forEach(content => {
                        content.style.display = 'none';
                        content.classList.remove('active');
                    });

                    // Mostra o conteúdo selecionado
                    const targetContent = document.querySelector(targetId);
                    if (targetContent) {
                        targetContent.style.display = 'block';
                        targetContent.classList.add('active');
                        console.log('GEO Optimizer: Mudou para ' + targetId);
                    }
                }

                // Delegação de evento de clique para as abas
                document.addEventListener('click', function(e) {
                    const tab = e.target.closest('.nav-tab, .geo-link-tab');
                    if (tab) {
                        const href = tab.getAttribute('href');
                        if (href && href.indexOf('#') === 0) {
                            e.preventDefault();
                            switchTab(href);
                            if (history.pushState) {
                                history.pushState(null, null, href);
                            } else {
                                location.hash = href;
                            }
                        }
                    }
                });

                // Lógica de LocalBusiness Toggle
                const toggleLocal = document.querySelector('input[name="geo_schema_toggles[localbusiness]"]');
                if (toggleLocal) {
                    toggleLocal.addEventListener('change', function() {
                        const localFields = document.querySelector('.localbusiness-fields');
                        if (localFields) localFields.style.display = this.checked ? 'table-row' : 'none';
                    });
                }

                // Inicialização por Hash ou default
                const initialHash = window.location.hash || '#tab-status';
                switchTab(initialHash);
            })();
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
        
        // 5. Metadados (10+10+10+5+5+5+5+5 = 55pts)
        if ( get_post_meta( $post_id, '_geo_primary_entity', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_primary_entity_url', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_reviewed_by', true ) ) $score += 10;
        if ( get_post_meta( $post_id, '_geo_last_fact_checked', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_key_claims', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_image_caption', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_keywords', true ) ) $score += 5;
        if ( get_post_meta( $post_id, '_geo_citations', true ) ) $score += 5;

        // 6. Simplicidade (Média fixa para PHP por ser difícil calcular sem DOM real)
        $score += 5; 

        return array( 'score' => min( 100, $score ) );
    }

    /**
     * CSS dos blocos e shortcodes (resumo, citação, fontes, tabela comparativa).
     */
    public function enqueue_content_styles() {
        wp_enqueue_style(
            'geo-optimizer-content',
            plugin_dir_url( __FILE__ ) . 'assets/css/geo-frontend.css',
            array(),
            filemtime( plugin_dir_path( __FILE__ ) . 'assets/css/geo-frontend.css' )
        );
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
                filemtime( plugin_dir_path( __FILE__ ) . 'assets/js/geo-analyzer.js' ), 
                true 
            );
            // Visual (abas, grid, score) e comportamento das abas do metabox
            wp_enqueue_style(
                'geo-optimizer-admin',
                plugin_dir_url( __FILE__ ) . 'assets/css/geo-admin.css',
                array( 'dashicons' ),
                filemtime( plugin_dir_path( __FILE__ ) . 'assets/css/geo-admin.css' )
            );
            wp_enqueue_script(
                'geo-optimizer-admin',
                plugin_dir_url( __FILE__ ) . 'assets/js/geo-admin.js',
                array( 'jquery' ),
                filemtime( plugin_dir_path( __FILE__ ) . 'assets/js/geo-admin.js' ),
                true
            );
            // Localize nonce for AJAX preview
            wp_localize_script( 'geo-optimizer-analyzer', 'GEO_ANALYZER', array(
                'ajax_nonce' => wp_create_nonce( 'geo_schema_preview' ),
                'checklist_nonce' => wp_create_nonce( 'geo_checklist' ),
            ) );
        }

        if ( 'toplevel_page_geo-optimizer' !== $hook ) {
            return;
        }

        // Visual da página de configurações.
        wp_enqueue_style(
            'geo-optimizer-settings',
            plugin_dir_url( __FILE__ ) . 'assets/css/geo-settings.css',
            array(),
            filemtime( plugin_dir_path( __FILE__ ) . 'assets/css/geo-settings.css' )
        );
    }
}

// Inicializa o plugin
function run_geo_optimizer() {
    $plugin = new GEO_Optimizer();
}
run_geo_optimizer();
