<?php
/**
 * Plugin Name:       Page Timeout 
 * Description:       Adds an expiration date/time and custom redirect URL to pages in Quick Edit and a global redirect for visitors sitewide once expired.
 * Version:           1.3.0
 * Author:            Job Diógenes Ribeiro Borges
 * License:           GPL-2.0+
 * Text Domain:       page-timeout
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 0. Load plugin textdomain for translations
add_action( 'init', function() {
    load_plugin_textdomain(
        'page-timeout',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages'
    );
} );

// 1. Add custom column to Pages list (stores date & custom redirect URL for Quick Edit)
add_filter( 'manage_page_posts_columns', function( $columns ) {
    $columns['per_expiration_date'] = __( 'Page Expiration Date', 'page-timeout' );
    return $columns;
} );

add_action( 'manage_page_posts_custom_column', function( $column, $post_id ) {
    if ( 'per_expiration_date' === $column ) {
        $val        = get_post_meta( $post_id, '_page_expiration_date', true );
        $custom_url = get_post_meta( $post_id, '_page_expiration_redirect_url', true );

        echo '<span class="per-exp-val" data-raw="' . esc_attr( $val ) . '" data-url="' . esc_attr( $custom_url ) . '">';
        echo ! empty( $val ) ? esc_html( str_replace( 'T', ' ', $val ) ) : '—';
        echo '</span>';

        if ( ! empty( $custom_url ) ) {
            echo '<br><small style="color:#646970;">&rarr; ' . esc_html( $custom_url ) . '</small>';
        }
    }
}, 10, 2 );

// 2. Add Expiration Date & Custom Redirect URL inputs to Quick Edit
add_action( 'quick_edit_custom_box', function( $column_name, $post_type ) {
    if ( 'page' !== $post_type || 'per_expiration_date' !== $column_name ) {
        return;
    }
    wp_nonce_field( 'save_page_expiration', 'page_expiration_nonce' );
    ?>
    <fieldset class="inline-edit-col-right">
        <div class="inline-edit-col">
            <label class="alignleft" style="width: 100%; margin-bottom: 6px;">
                <span class="title" style="width: auto; margin-right: 8px;">
                    <?php esc_html_e( 'Redirect after (Site Time):', 'page-timeout' ); ?>
                </span>
                <span class="input-text-wrap">
                    <input type="datetime-local" name="page_expiration_date" value="" />
                </span>
            </label>
            <p class="description" style="clear: both; margin-bottom: 8px;">
                <?php esc_html_e( 'Leave blank for no limit.', 'page-timeout' ); ?>
            </p>

            <label class="alignleft" style="width: 100%;">
                <span class="title" style="width: auto; margin-right: 8px;">
                    <?php esc_html_e( 'Custom Redirect URL:', 'page-timeout' ); ?>
                </span>
                <span class="input-text-wrap">
                    <input type="url" name="page_expiration_redirect_url" value="" placeholder="https://..." style="width: 100%; max-width: 260px;" />
                </span>
            </label>
            <p class="description" style="clear: both; margin-top: 4px;">
                <?php esc_html_e( 'Leave blank to use the global Destination URL.', 'page-timeout' ); ?>
            </p>
        </div>
    </fieldset>
    <?php
}, 10, 2 );

// 3. Populate Quick Edit inputs with the row's current values via JS
add_action( 'admin_footer-edit.php', function() {
    $screen = get_current_screen();
    if ( ! $screen || 'page' !== $screen->post_type ) {
        return;
    }
    ?>
    <script>
    jQuery(function($) {
        var wp_inline_edit = inlineEditPost.edit;
        inlineEditPost.edit = function(id) {
            wp_inline_edit.apply(this, arguments);
            var post_id = 0;
            if (typeof(id) === 'object') {
                post_id = parseInt(this.getId(id), 10);
            }
            if (post_id > 0) {
                var edit_row = $('#edit-' + post_id);
                var post_row = $('#post-' + post_id);
                var data_el  = post_row.find('.column-per_expiration_date .per-exp-val');

                edit_row.find('input[name="page_expiration_date"]').val(data_el.data('raw') || '');
                edit_row.find('input[name="page_expiration_redirect_url"]').val(data_el.data('url') || '');
            }
        };
    });
    </script>
    <?php
} );

// 4. Save the expiration date & custom redirect URL from Quick Edit
add_action( 'save_post_page', function( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! isset( $_POST['page_expiration_nonce'] ) || ! wp_verify_nonce( $_POST['page_expiration_nonce'], 'save_page_expiration' ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_page', $post_id ) ) {
        return;
    }

    if ( isset( $_POST['page_expiration_date'] ) ) {
        $date = sanitize_text_field( wp_unslash( $_POST['page_expiration_date'] ) );
        if ( empty( $date ) ) {
            delete_post_meta( $post_id, '_page_expiration_date' );
        } else {
            update_post_meta( $post_id, '_page_expiration_date', $date );
        }
    }

    if ( isset( $_POST['page_expiration_redirect_url'] ) ) {
        $custom_url = esc_url_raw( trim( wp_unslash( $_POST['page_expiration_redirect_url'] ) ) );
        if ( empty( $custom_url ) ) {
            delete_post_meta( $post_id, '_page_expiration_redirect_url' );
        } else {
            update_post_meta( $post_id, '_page_expiration_redirect_url', $custom_url );
        }
    }
} );

// 5. Add a Settings page to configure the global fallback redirect URL
add_action( 'admin_menu', function() {
    add_options_page(
        __( 'Page Expiration Settings', 'page-timeout' ),
        __( 'Page Expiration', 'page-timeout' ),
        'manage_options',
        'page-expiration-settings',
        function() {
            ?>
            <div class="wrap">
                <h1><?php esc_html_e( 'Page Expiration Redirect', 'page-timeout' ); ?></h1>
                <form method="post" action="options.php">
                    <?php
                    settings_fields( 'per_settings_group' );
                    do_settings_sections( 'page-expiration-settings' );
                    submit_button();
                    ?>
                </form>
            </div>
            <?php
        }
    );
} );

add_action( 'admin_init', function() {
    register_setting( 'per_settings_group', 'per_redirect_url', [
        'type'              => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default'           => home_url( '/expired/' ),
    ] );

    add_settings_section(
        'per_main_section',
        __( 'Global Redirect Behavior', 'page-timeout' ),
        null,
        'page-expiration-settings'
    );

    add_settings_field(
        'per_redirect_url',
        __( 'Destination URL', 'page-timeout' ),
        function() {
            $url = get_option( 'per_redirect_url', home_url( '/expired/' ) );
            ?>
            <input type="url" name="per_redirect_url" value="<?php echo esc_attr( $url ); ?>" class="regular-text" placeholder="https://example.com" />
            <p class="description">
                <?php esc_html_e( 'Visitors will be redirected here (302) when a page expires.', 'page-timeout' ); ?>
            </p>
            <?php
        },
        'page-expiration-settings',
        'per_main_section'
    );
} );

// 6. Redirect visitors if the page is expired (custom URL first, global URL fallback)
add_action( 'template_redirect', function() {
    if ( ! is_page() ) {
        return;
    }

    $page_id    = get_the_ID();
    $exp_string = get_post_meta( $page_id, '_page_expiration_date', true );
    if ( empty( $exp_string ) ) {
        return;
    }

    try {
        $tz         = wp_timezone();
        $expires_at = new DateTimeImmutable( $exp_string, $tz );
        $now        = new DateTimeImmutable( 'now', $tz );

        if ( $now >= $expires_at ) {
            $custom_url   = get_post_meta( $page_id, '_page_expiration_redirect_url', true );
            $redirect_url = ! empty( $custom_url )
                ? $custom_url
                : get_option( 'per_redirect_url', home_url( '/expired/' ) );

            if ( ! empty( $redirect_url ) ) {
                wp_redirect( esc_url_raw( $redirect_url ), 302 );
                exit;
            }
        }
    } catch ( Exception $e ) {
        // Fail silently if date format is invalid
    }
} );
