<?php
/** Atualizações de versões estáveis publicadas no GitHub. */
defined( 'ABSPATH' ) || exit;

final class WC_InfinitePay_Updater {
    const REPO = 'https://github.com/diegozanquin86/satdz-infinitepay';
    const API = 'https://api.github.com/repos/diegozanquin86/satdz-infinitepay/releases/latest';
    const CACHE = 'satdz_infinitepay_release_v1';

    public static function init() {
        add_filter( 'update_plugins_github.com', array( __CLASS__, 'update' ), 10, 4 );
        add_filter( 'upgrader_pre_download', array( __CLASS__, 'verify_download' ), 10, 4 );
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
        set_site_transient( self::CACHE, $release ?: array(), $release ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
        return $release;
    }

    public static function update( $update, $plugin_data, $plugin_file, $locales ) {
        if ( plugin_basename( WC_INFINITEPAY_FILE ) !== $plugin_file ) return $update;
        $release = self::release();
        if ( ! $release ) return false;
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
