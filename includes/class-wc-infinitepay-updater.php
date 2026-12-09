<?php
/** Atualizações de versões estáveis publicadas no GitHub. */
defined( 'ABSPATH' ) || exit;

final class WC_InfinitePay_Updater {
    const REPO = 'https://github.com/diegozanquin86/satdz-infinitepay';
    const API = 'https://api.github.com/repos/diegozanquin86/satdz-infinitepay/releases/latest';
    const CACHE = 'satdz_infinitepay_release_v3';
    const CHECK_STATUS = 'satdz_infinitepay_check_status';

    public static function init() {
        add_filter( 'update_plugins_github.com', array( __CLASS__, 'update' ), 10, 4 );
        add_filter( 'upgrader_pre_download', array( __CLASS__, 'verify_download' ), 10, 4 );
        add_action( 'upgrader_process_complete', array( __CLASS__, 'after_upgrade' ), 20, 2 );
        add_filter( 'plugin_action_links_' . plugin_basename( WC_INFINITEPAY_FILE ), array( __CLASS__, 'action_link' ) );
        add_filter( 'network_admin_plugin_action_links_' . plugin_basename( WC_INFINITEPAY_FILE ), array( __CLASS__, 'action_link' ) );
        add_action( 'admin_post_satdz_infinitepay_check_update', array( __CLASS__, 'manual_check' ) );
        add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
        add_action( 'after_plugin_row_' . plugin_basename( WC_INFINITEPAY_FILE ), array( __CLASS__, 'native_update_row' ), 20, 2 );
        add_action( 'network_admin_notices', array( __CLASS__, 'notice' ) );
    }

    public static function after_upgrade( $upgrader, $options ) {
        if ( ( $options['type'] ?? '' ) !== 'plugin' || ( $options['action'] ?? '' ) !== 'update' ) return;
        $plugins = (array) ( $options['plugins'] ?? array() );
        if ( isset( $options['plugin'] ) ) $plugins[] = $options['plugin'];
        if ( ! in_array( plugin_basename( WC_INFINITEPAY_FILE ), $plugins, true ) ) return;
        // Core owns the update_plugins cache during installation. Do not invalidate
        // release metadata midway through an update or trigger another check here.
        delete_site_transient( self::CHECK_STATUS );
    }

    public static function action_link( $links ) {
        if ( current_user_can( 'update_plugins' ) ) {
            $url = wp_nonce_url( admin_url( 'admin-post.php?action=satdz_infinitepay_check_update' ), 'satdz_infinitepay_check_update' );
            $links[] = '<a href="' . esc_url( $url ) . '">Verificar atualização agora</a>';
        }
        return $links;
    }

    public static function manual_check() {
        if ( ! current_user_can( 'update_plugins' ) ) wp_die( 'Sem permissão.', '', array( 'response' => 403 ) );
        check_admin_referer( 'satdz_infinitepay_check_update' );
        // Limpa somente metadados de atualização, nunca dados ou configurações do pagamento.
        delete_site_transient( self::CACHE );
        delete_site_transient( 'update_plugins' );
        self::release();
        wp_update_plugins();
        $url = is_multisite() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' );
        wp_safe_redirect( add_query_arg( 'satdz_update_checked', '1', $url ) );
        exit;
    }

    public static function native_update_row( $plugin_file, $plugin_data ) {
        if ( ! current_user_can( 'update_plugins' ) ) return;
        $updates = get_site_transient( 'update_plugins' );
        $entry = $updates->response[ $plugin_file ] ?? null;
        $disk = get_file_data( WC_INFINITEPAY_FILE, array( 'Version' => 'Version' ) );
        if ( ! is_object( $entry ) || empty( $entry->new_version ) || empty( $disk['Version'] ) || ! version_compare( $entry->new_version, $disk['Version'], '>' ) ) return;
        if ( empty( $entry->package ) || 0 !== strpos( $entry->package, self::REPO . '/releases/download/' ) ) return;
        $url = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $plugin_file ) ), 'upgrade-plugin_' . $plugin_file );
        echo '<tr class="satdz-native-update"><td colspan="4" style="padding:10px 14px;"><a class="button button-secondary" href="' . esc_url( $url ) . '">' . esc_html( 'Atualizar em página dedicada' ) . '</a> ';
        echo esc_html( 'Alternativa à atualização rápida: acompanha o resultado real da instalação pelo WordPress.' ) . '</td></tr>';
    }

    public static function notice() {
        if ( ! current_user_can( 'update_plugins' ) || ! function_exists( 'get_current_screen' ) ) return;
        $screen = get_current_screen();
        if ( ! $screen || 'plugins' !== $screen->base ) return;
        if ( empty( $_GET['satdz_update_checked'] ) ) return;
        $status = get_site_transient( self::CHECK_STATUS );
        if ( ! is_array( $status ) || empty( $status['checked'] ) ) return;
        $version = $status['version'] ?? '';
        $disk = get_file_data( WC_INFINITEPAY_FILE, array( 'Version' => 'Version' ) );
        $installed = $disk['Version'] ?: WC_INFINITEPAY_VERSION;
        $message = $version
            ? sprintf( 'SATDZ InfinitePay — instalada: %s | GitHub: %s | %s', $installed, $version, version_compare( $version, $installed, '>' ) ? 'Nova versão disponível.' : 'Nenhuma versão mais recente.' )
            : 'SATDZ InfinitePay — não foi possível localizar uma release estável válida no GitHub. Confira a conexão e tente novamente.';
        $message .= ' Última consulta: ' . wp_date( 'd/m/Y H:i:s', (int) $status['checked'] );
        echo '<div class="notice ' . ( $version ? 'notice-info' : 'notice-warning' ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    }

    // Aceita somente uma release estável, com ZIP instalável e digest publicado pelo GitHub.
    public static function parse( $release ) {
        if ( ! is_array( $release ) || ! isset( $release['draft'], $release['prerelease'], $release['tag_name'], $release['assets'] ) || false !== $release['draft'] || false !== $release['prerelease'] || ! is_string( $release['tag_name'] ) || ! preg_match( '/\Av([0-9]+\.[0-9]+\.[0-9]+)\z/', $release['tag_name'], $m ) || ! is_array( $release['assets'] ) ) return false;
        $version = $m[1];
        $name = 'SATDZ-InfinitePay-' . $version . '.zip';
        $url = self::REPO . '/releases/download/v' . $version . '/' . $name;
        foreach ( $release['assets'] as $asset ) {
            if ( ! is_array( $asset ) || ( $asset['name'] ?? '' ) !== $name || ( $asset['browser_download_url'] ?? '' ) !== $url || ( $asset['state'] ?? '' ) !== 'uploaded' || ! is_string( $asset['digest'] ?? null ) || ! preg_match( '/\Asha256:([a-f0-9]{64})\z/', $asset['digest'], $digest ) ) continue;
            return array( 'version' => $version, 'package' => $url, 'sha256' => $digest[1] );
        }
        return false;
    }

    public static function release() {
        $cached = get_site_transient( self::CACHE );
        if ( is_array( $cached ) ) return $cached ?: false;
        $response = wp_safe_remote_get( self::API, array( 'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 1048576, 'headers' => array( 'Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'SATDZ-InfinitePay-Updater' ) ) );
        $release = false;
        if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
            $release = self::parse( json_decode( wp_remote_retrieve_body( $response ), true ) );
        }
        set_site_transient( self::CACHE, $release ?: array(), $release ? 15 * MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
        set_site_transient( self::CHECK_STATUS, array( 'checked' => time(), 'version' => $release ? $release['version'] : '' ), DAY_IN_SECONDS );
        return $release;
    }

    public static function update( $update, $plugin_data, $plugin_file, $locales ) {
        if ( plugin_basename( WC_INFINITEPAY_FILE ) !== $plugin_file ) return $update;
        $release = self::release();
        if ( ! $release ) return false;
        // The running PHP code may be from the previous version after replacement.
        // Read the actual installed header rather than the loaded constant.
        $disk = get_file_data( WC_INFINITEPAY_FILE, array( 'Version' => 'Version' ) );
        $installed = $disk['Version'] ?: ( $plugin_data['Version'] ?? WC_INFINITEPAY_VERSION );
        if ( version_compare( $release['version'], $installed, '<=' ) ) {
            return array( 'id' => self::REPO, 'slug' => 'wc-infinitepay', 'version' => $installed, 'url' => self::REPO . '/releases' );
        }
        return array( 'id' => self::REPO, 'slug' => 'wc-infinitepay', 'version' => $release['version'], 'url' => self::REPO . '/releases', 'package' => $release['package'], 'requires' => '6.0', 'requires_php' => '7.4', 'satdz_sha256' => $release['sha256'] );
    }

    // O WordPress baixa/instala pelo mecanismo nativo; conferimos o ZIP antes da extração.
    public static function verify_download( $reply, $package, $upgrader, $hook_extra = array() ) {
        $plugin = plugin_basename( WC_INFINITEPAY_FILE );
        $is_ours = ( $hook_extra['plugin'] ?? '' ) === $plugin;
        $prefix = self::REPO . '/releases/download/';
        if ( ! $is_ours && ( ! is_string( $package ) || 0 !== strpos( $package, $prefix ) ) ) return $reply;
        if ( is_wp_error( $reply ) ) return $reply;
        $updates = get_site_transient( 'update_plugins' );
        $entry = $updates->response[ $plugin ] ?? null;
        $digest = is_object( $entry ) && ( $entry->package ?? '' ) === $package ? ( $entry->satdz_sha256 ?? '' ) : '';
        if ( ! is_string( $package ) || ! preg_match( '~\A' . preg_quote( $prefix, '~' ) . 'v([0-9]+\.[0-9]+\.[0-9]+)/SATDZ-InfinitePay-\1\.zip\z~', $package ) || ! is_string( $digest ) || ! preg_match( '/\A[a-f0-9]{64}\z/', $digest ) ) return new WP_Error( 'satdz_update_unverified', 'Atualização SATDZ sem metadados de integridade válidos. Verifique novamente as atualizações.' );
        if ( false !== $reply && ! is_string( $reply ) ) return new WP_Error( 'satdz_update_download', 'Não foi possível validar o download SATDZ.' );
        if ( false === $reply ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            $reply = download_url( $package, 120 );
        }
        if ( is_wp_error( $reply ) ) return $reply;
        if ( ! is_file( $reply ) || ! hash_equals( $digest, (string) hash_file( 'sha256', $reply ) ) ) {
            if ( is_file( $reply ) ) wp_delete_file( $reply );
            return new WP_Error( 'satdz_update_integrity', 'O arquivo SATDZ não corresponde ao SHA-256 publicado no GitHub.' );
        }
        return $reply;
    }
}
WC_InfinitePay_Updater::init();
