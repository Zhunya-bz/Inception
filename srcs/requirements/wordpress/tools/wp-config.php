<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', '${MYSQL_DATABASE}' );

/** Database username */
define( 'DB_USER', '${MYSQL_USER}' );

/** Database password */
define( 'DB_PASSWORD', '${MYSQL_PASSWORD}' );

/** Database hostname */
define( 'DB_HOST', '${MYSQL_HOST}' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY',         ')+L`Cn~-0-{6Muj}*@Gm{).)$2a/&?IeZjf_>.:[tSWe>pUJ#V+4TNM<p4S!|?-Z');
define('SECURE_AUTH_KEY',  '4&Xh=rlYIMOifA>:IDTG]>)ttF[JTTck:?Syq0-:-vgJD*A`3m^:Dm9_k-OioX+>');
define('LOGGED_IN_KEY',    '>H3LG)@LcLf}S}SA/-5HCOx;X,]a 8,X|Wh:pL]/xD<=pL7z`lUrm7z*MPzm#pNz');
define('NONCE_KEY',        'xU~1(v7?bMfb}Y/qt})Xk#iIb_9}A+0_x3#5C|:h(]AUl_#`EOd 3fW-GL.0/QSZ');
define('AUTH_SALT',        '|Fd$9K.NWM:vNyggD:2D3$f#L-+G4,3LD8]Bx$B&-TS0>{k^kR<$[mGF/9?|+vxb');
define('SECURE_AUTH_SALT', '}d>Wbg%{dvOk)uG{qmh*op^QD^,pA:e;0rR}$Z>q:u~B9g5U8xUr.gjN+AS80:?%');
define('LOGGED_IN_SALT',   'bUb9[*W+:e/0s2X)0KCbr{kP%jp)K)GfW)0T&Muo1TQp#wz7WI_f$ogE3{-K;NHQ');
define('NONCE_SALT',       'h]?{yj>IH&_ 6{15K-urO5u$OimqE]lg5o+XW<dnEnGRJgW#FxbT^MMQ6OJXbBHd');


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
        define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
