<?php
/**
 * SPOR NATION WordPress configuration.
 * Local Docker stack: web -> db.
 */

define( 'DB_NAME', 'spor_nationdb' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', 'rootpass' );
define( 'DB_HOST', 'db' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY',         'MTUPAljcF22w9UgBa9TGturNniVy3jQbRMImMLzRiVGtBJk2nzHRhtHaEkm2YlgG' );
define( 'SECURE_AUTH_KEY',  'PGvRz3ICd1yxGSu5Cyo0kevehjY9h0LSXfqJx3tzONbGZu9DQm3vZNylws7c3jEQ' );
define( 'LOGGED_IN_KEY',    'efpOueJzwqK7tqZjCdWfGiWVaGA0WSGv7wO7wrm0fM5XrGz4O3LUIxPsPzVTVwRn' );
define( 'NONCE_KEY',        'zrIjzhY3WH4Q3gxL3wotM1yZ8hXEYk59gYwiGGHyZyNyDatOPRct4WjKQZ7Mfnhs' );
define( 'AUTH_SALT',        'xnLpIln2aJS0MacNzZRvGAOav5LFSKzS9vfAERtNGH8dzeKLoYDAqYizk5UDTwzM' );
define( 'SECURE_AUTH_SALT', '66cjA7tUo8IkgHBJcItlSx5gOK84jurPsEEDQW6G0pAtahzv79ePqzumqpguPrq7' );
define( 'LOGGED_IN_SALT',   'HZfrTNnklB4dKxFQ7FXE7EtciMBSPjrO1DVxdZfhS6GIBDYq9OowamfzMQOYJyPG' );
define( 'NONCE_SALT',       'NMia2OuQQxzyGHTSHwvDZknpk2LXzpksdoTWN2ItewRJu6CAZzAUpxbK528bdSSv' );

$table_prefix = 'wp_';

define( 'WP_DEBUG', false );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'DISALLOW_FILE_EDIT', true );
define( 'FS_METHOD', 'direct' );

/*
 * Local dev: no background core updates. WordPress auto-updated to 7.1.4 on its
 * own and put the site into maintenance mode (HTTP 503) for several minutes.
 * Core updates are done manually from here on.
 */
define( 'WP_AUTO_UPDATE_CORE', false );

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
