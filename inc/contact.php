<?php
defined( 'ABSPATH' ) || exit;

function hpr_native_contact_form() {
    $status = isset( $_GET['hpr_contact'] ) && is_string( $_GET['hpr_contact'] )
        ? sanitize_key( wp_unslash( $_GET['hpr_contact'] ) ) : '';
    $messages = array(
        'sent' => 'Your message has been sent.',
        'invalid' => 'Please check your name, email and message and try again.',
        'error' => 'Your message could not be sent. Please email CS@HotPeppers.us.',
        'limited' => 'Please wait before sending another message.',
    );
    ob_start();
    if ( isset( $messages[$status] ) ) {
        echo '<p role="status" class="hpr-contact-status">' . esc_html( $messages[$status] ) . '</p>';
    }
    ?>
    <form class="hpr-native-contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="hpr_send_contact">
        <?php wp_nonce_field( 'hpr_send_contact', 'hpr_contact_nonce' ); ?>
        <div class="hpr-contact-row">
            <label>Name <span aria-hidden="true">*</span><input name="contact_name" autocomplete="name" maxlength="120" required></label>
            <label>Email <span aria-hidden="true">*</span><input name="contact_email" type="email" autocomplete="email" maxlength="254" required></label>
        </div>
        <label>Phone<input name="contact_phone" type="tel" autocomplete="tel" maxlength="40"></label>
        <label>Message <span aria-hidden="true">*</span><textarea name="contact_message" rows="7" maxlength="5000" required></textarea></label>
        <div class="hpr-contact-trap" aria-hidden="true"><label>Website<input name="contact_website" tabindex="-1" autocomplete="off"></label></div>
        <button type="submit" class="hpr-button">Send message →</button>
    </form>
    <?php
    return ob_get_clean();
}

function hpr_handle_contact() {
    $redirect = function ( $status ) {
        wp_safe_redirect( add_query_arg( 'hpr_contact', $status, hpr_url( '@contact' ) ) );
        exit;
    };
    $read = function ( $key ) {
        return isset( $_POST[$key] ) && is_string( $_POST[$key] ) ? wp_unslash( $_POST[$key] ) : '';
    };
    if ( ! wp_verify_nonce( sanitize_text_field( $read( 'hpr_contact_nonce' ) ), 'hpr_send_contact' ) ) $redirect( 'invalid' );
    if ( $read( 'contact_website' ) ) $redirect( 'invalid' );
    $name = sanitize_text_field( $read( 'contact_name' ) );
    $email = sanitize_email( $read( 'contact_email' ) );
    $phone = sanitize_text_field( $read( 'contact_phone' ) );
    $message = sanitize_textarea_field( $read( 'contact_message' ) );
    if ( ! $name || ! is_email( $email ) || ! $message || strlen( $name ) > 120 ||
        strlen( $email ) > 254 || strlen( $phone ) > 40 || strlen( $message ) > 5000 ) $redirect( 'invalid' );
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
    $key = 'hpr_contact_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 32 );
    $count = (int) get_transient( $key );
    if ( $count >= 5 ) $redirect( 'limited' );
    set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );
    $body = "Name: $name\nEmail: $email\nPhone: $phone\n\n$message";
    $sent = wp_mail( 'CS@HotPeppers.us', 'HPR website contact message', $body, array( 'Reply-To: ' . $email ) );
    $redirect( $sent ? 'sent' : 'error' );
}
add_action( 'admin_post_hpr_send_contact', 'hpr_handle_contact' );
add_action( 'admin_post_nopriv_hpr_send_contact', 'hpr_handle_contact' );
