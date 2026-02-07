<?php
/**
 * Gerencia os campos de autoridade (EEAT) no perfil do usuário.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class GEO_Expert_Profile {

    public function __construct() {
        // Exibir campos no perfil
        add_action( 'show_user_profile', array( $this, 'add_expert_fields' ) );
        add_action( 'edit_user_profile', array( $this, 'add_expert_fields' ) );

        // Salvar campos do perfil
        add_action( 'personal_options_update', array( $this, 'save_expert_fields' ) );
        add_action( 'edit_user_profile_update', array( $this, 'save_expert_fields' ) );
    }

    /**
     * Adiciona os campos de GEO & EEAT na página de perfil
     */
    public function add_expert_fields( $user ) {
        // Nonce for security
        wp_nonce_field( 'geo_expert_profile_save', 'geo_expert_profile_nonce' );
        ?>
        <h3><?php esc_html_e( 'GEO & EEAT - Autoridade do Especialista', 'geo-optimizer' ); ?></h3>

        <table class="form-table">
            <tr>
                <th><label for="geo_job_title"><?php esc_html_e( 'Título Profissional', 'geo-optimizer' ); ?></label></th>
                <td>
                    <input type="text" name="geo_job_title" id="geo_job_title" value="<?php echo esc_attr( get_the_author_meta( 'geo_job_title', $user->ID ) ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Ex: Diretor de Branding, Especialista em Marketing Sênior.', 'geo-optimizer' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="geo_linkedin"><?php esc_html_e( 'LinkedIn URL', 'geo-optimizer' ); ?></label></th>
                <td>
                    <input type="url" name="geo_linkedin" id="geo_linkedin" value="<?php echo esc_attr( get_the_author_meta( 'geo_linkedin', $user->ID ) ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Link completo para seu perfil no LinkedIn.', 'geo-optimizer' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="geo_knows_about"><?php esc_html_e( 'Especialidades (separadas por vírgula)', 'geo-optimizer' ); ?></label></th>
                <td>
                    <input type="text" name="geo_knows_about" id="geo_knows_about" value="<?php echo esc_attr( get_the_author_meta( 'geo_knows_about', $user->ID ) ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Ex: Branding, Social Media, Design Estratégico.', 'geo-optimizer' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="geo_same_as"><?php esc_html_e( 'Outros Links de Autoridade (um por linha)', 'geo-optimizer' ); ?></label></th>
                <td>
                    <textarea name="geo_same_as" id="geo_same_as" rows="3" cols="30"><?php echo esc_textarea( get_the_author_meta( 'geo_same_as', $user->ID ) ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'Portfólios, prêmios ou outros sites onde você é citado.', 'geo-optimizer' ); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Salva os campos de autoridade
     */
    public function save_expert_fields( $user_id ) {
        if ( ! current_user_can( 'edit_user', $user_id ) ) {
            return false;
        }

        if ( ! isset( $_POST['geo_expert_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['geo_expert_profile_nonce'] ) ), 'geo_expert_profile_save' ) ) {
            return false;
        }

        if ( isset( $_POST['geo_job_title'] ) ) {
            update_user_meta( $user_id, 'geo_job_title', sanitize_text_field( wp_unslash( $_POST['geo_job_title'] ) ) );
        }
        if ( isset( $_POST['geo_linkedin'] ) ) {
            update_user_meta( $user_id, 'geo_linkedin', esc_url_raw( wp_unslash( $_POST['geo_linkedin'] ) ) );
        }
        if ( isset( $_POST['geo_knows_about'] ) ) {
            update_user_meta( $user_id, 'geo_knows_about', sanitize_text_field( wp_unslash( $_POST['geo_knows_about'] ) ) );
        }
        if ( isset( $_POST['geo_same_as'] ) ) {
            update_user_meta( $user_id, 'geo_same_as', sanitize_textarea_field( wp_unslash( $_POST['geo_same_as'] ) ) );
        }
    }
}
