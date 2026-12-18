<?php
defined( 'ABSPATH' ) || exit;

function hpr_auth_page_kind() {
    if ( is_page( 'login' ) ) return 'login';
    if ( is_page( 'register' ) ) return 'register';
    return '';
}

/** Preserve existing Ultimate Member forms and access rules when configured. */
function hpr_auth_uses_member() {
    if (!function_exists('um_get_core_page')) return false;
    $options=get_option('um_options',array());
    $provider=get_theme_mod('hpr_auth_provider','auto');
    return $provider==='member' || ($provider==='auto' && !empty($options['accessible']));
}

/** Imported pages may retain an obsolete shortcode ID. Prefer the configured UM form. */
function hpr_auth_member_content($content,$kind) {
    $valid=function($id) use($kind) {
        return get_post_type($id)==='um_form' && get_post_status($id)==='publish' && get_post_meta($id,'_um_mode',true)===$kind;
    };
    $forms=(array)get_option('um_core_forms',array());
    $form_id=(int)($forms[$kind]??0);
    if (!$valid($form_id)) {
        $matches=get_posts(array('post_type'=>'um_form','post_status'=>'publish','fields'=>'ids','numberposts'=>2,'meta_key'=>'_um_mode','meta_value'=>$kind));
        $form_id=count($matches)===1?(int)$matches[0]:0;
    }
    if (!$valid($form_id)) return $content;
    return preg_replace_callback('/(\[ultimatemember\s+form_id=["\']?)(\d+)/i',function($match) use($valid,$form_id){
        return $valid((int)$match[2])?$match[0]:$match[1].$form_id;
    },$content);
}

// Add public legal URLs to Ultimate Member's effective access list without saving its options.
add_filter('option_um_options',function($options){
    if (is_admin() || !is_array($options) || get_theme_mod('hpr_auth_provider','auto')==='hpr') return $options;
    $urls=(array)($options['access_exclude_uris']??array());
    foreach (array('privacy','privacy-policy','terms-and-conditions','terms-and-conditions-2','password-reset','contact-us') as $slug) {
        $page=get_page_by_path($slug,OBJECT,'page');
        if ($page && $page->post_status==='publish') $urls[]=get_permalink($page);
    }
    $options['access_exclude_uris']=array_values(array_unique(array_filter($urls)));
    return $options;
});

add_filter( 'body_class', function ( $classes ) {
    if ( is_page( 'password-reset' ) ) $classes[] = 'hpr-password-reset-page';
    if ( function_exists( 'um_is_core_page' ) && um_is_core_page( 'user' ) ) $classes[] = 'hpr-um-profile-page';
    if ( ! is_user_logged_in() && is_page( array( 'password-reset', 'terms-and-conditions-2', 'privacy' ) ) ) $classes[] = 'hpr-guest-restricted-page';
    return $classes;
} );

add_action( 'wp_enqueue_scripts', function () {
    if ( is_page( array( 'password-reset', 'terms-and-conditions-2', 'privacy' ) ) ) {
        $style_path = get_theme_file_path( 'assets/css/password-reset.css' );
        wp_enqueue_style( 'hpr-password-reset', get_theme_file_uri( 'assets/css/password-reset.css' ), array( 'hpr-theme' ), (string) filemtime( $style_path ) );
    }
    if ( function_exists( 'um_is_core_page' ) ) {
        $style_path = get_theme_file_path( 'assets/css/ultimate-member.css' );
        wp_enqueue_style( 'hpr-ultimate-member', get_theme_file_uri( 'assets/css/ultimate-member.css' ), array( 'hpr-theme' ), (string) filemtime( $style_path ) );
        if ( um_is_core_page( 'user' ) ) {
            $style_path = get_theme_file_path( 'assets/css/member-profile.css' );
            wp_enqueue_style( 'hpr-member-profile', get_theme_file_uri( 'assets/css/member-profile.css' ), array( 'hpr-theme', 'hpr-ultimate-member' ), (string) filemtime( $style_path ) );
        }
    }
}, 20 );

function hpr_auth_safe_redirect_target( $target = '' ) {
    $target = is_string( $target ) ? wp_unslash( $target ) : '';
    $target = wp_validate_redirect( $target, home_url( '/' ) );
    $base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
    $path = (string) wp_parse_url( $target, PHP_URL_PATH );
    if ( $base && $path !== $base && strpos( $path, $base . '/' ) !== 0 ) return home_url( '/' );
    return $target;
}

function hpr_auth_post_text( $key ) {
    if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) return '';
    return sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) );
}

function hpr_auth_redirect_with_error( $kind, $code, $target = '' ) {
    $url = home_url( '/' . ( 'register' === $kind ? 'register' : 'login' ) . '/' );
    $args = array( 'hpr_auth_error' => sanitize_key( $code ) );
    if ( $target ) $args['redirect_to'] = hpr_auth_safe_redirect_target( $target );
    wp_safe_redirect( add_query_arg( $args, $url ) );
    exit;
}

add_action( 'template_redirect', function () {
    if ( hpr_auth_uses_member() ) return;
    if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_customize_preview() || is_feed() || is_robots() ) return;

    $kind = hpr_auth_page_kind();
    if ( $kind && is_user_logged_in() ) {
        $target = isset( $_GET['redirect_to'] ) ? hpr_auth_safe_redirect_target( $_GET['redirect_to'] ) : home_url( '/my-account/' );
        wp_safe_redirect( $target );
        exit;
    }

    if ( ! is_user_logged_in() ) {
        if ( isset( $_POST['hpr_auth_action'] ) && is_string( $_POST['hpr_auth_action'] ) ) {
            $action = sanitize_key( wp_unslash( $_POST['hpr_auth_action'] ) );
            if ( 'login' === $action ) {
                $target = isset( $_POST['redirect_to'] ) ? hpr_auth_safe_redirect_target( $_POST['redirect_to'] ) : home_url( '/' );
                if ( empty( $_POST['hpr_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hpr_auth_nonce'] ) ), 'hpr_login' ) ) {
                    hpr_auth_redirect_with_error( 'login', 'security', $target );
                }
                $identity = hpr_auth_post_text( 'identity' );
                $password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
                $user = wp_signon( array( 'user_login' => $identity, 'user_password' => $password, 'remember' => ! empty( $_POST['remember'] ) ), is_ssl() );
                if ( is_wp_error( $user ) ) hpr_auth_redirect_with_error( 'login', 'credentials', $target );
                wp_safe_redirect( $target );
                exit;
            }

            if ( 'register' === $action ) {
                $target = isset( $_POST['redirect_to'] ) ? hpr_auth_safe_redirect_target( $_POST['redirect_to'] ) : home_url( '/' );
                if ( empty( $_POST['hpr_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hpr_auth_nonce'] ) ), 'hpr_register' ) ) {
                    hpr_auth_redirect_with_error( 'register', 'security', $target );
                }
                if ( ! empty( $_POST['website'] ) ) hpr_auth_redirect_with_error( 'register', 'invalid', $target );

                $username = sanitize_user( hpr_auth_post_text( 'username' ), true );
                $first_name = hpr_auth_post_text( 'first_name' );
                $last_name = hpr_auth_post_text( 'last_name' );
                $email = sanitize_email( hpr_auth_post_text( 'email' ) );
                $password = isset( $_POST['password'] ) && is_string( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '';
                $confirm = isset( $_POST['confirm_password'] ) && is_string( $_POST['confirm_password'] ) ? wp_unslash( $_POST['confirm_password'] ) : '';
                $researcher_type = hpr_auth_post_text( 'researcher_type' );
                $hear_about = hpr_auth_post_text( 'hear_about' );

                if ( '' === $username || '' === $first_name || '' === $last_name || ! is_email( $email ) || '' === $researcher_type || empty( $_POST['age_confirmation'] ) || empty( $_POST['researcher_attestation'] ) || empty( $_POST['ruo_acknowledgment'] ) || empty( $_POST['terms_agreement'] ) ) {
                    hpr_auth_redirect_with_error( 'register', 'required', $target );
                }
                if ( username_exists( $username ) || email_exists( $email ) ) hpr_auth_redirect_with_error( 'register', 'exists', $target );
                if ( strlen( $password ) < 12 || $password !== $confirm ) hpr_auth_redirect_with_error( 'register', 'password', $target );

                $role = get_role( 'customer' ) ? 'customer' : get_option( 'default_role', 'subscriber' );
                $user_id = wp_insert_user( array(
                    'user_login' => $username,
                    'user_pass' => $password,
                    'user_email' => $email,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'display_name' => trim( $first_name . ' ' . $last_name ),
                    'role' => $role,
                ) );
                if ( is_wp_error( $user_id ) ) hpr_auth_redirect_with_error( 'register', 'invalid', $target );

                update_user_meta( $user_id, 'hpr_researcher_type', $researcher_type );
                update_user_meta( $user_id, 'hpr_hear_about', $hear_about );
                update_user_meta( $user_id, 'hpr_age_confirmation', '1' );
                update_user_meta( $user_id, 'hpr_researcher_attestation', '1' );
                update_user_meta( $user_id, 'hpr_ruo_acknowledgment', '1' );
                update_user_meta( $user_id, 'hpr_terms_agreement', '1' );

                $user = get_user_by( 'id', $user_id );
                wp_set_current_user( $user_id );
                wp_set_auth_cookie( $user_id, true, is_ssl() );
                if ( $user ) do_action( 'wp_login', $user->user_login, $user );
                if ( function_exists( 'hpr_send_branded_email' ) ) {
                    $body = '<p>Your HPR research account is ready. You can now sign in and continue to the store.</p>';
                    hpr_send_branded_email( $email, 'Welcome to Hot Peppers Research', 'Welcome to Hot Peppers Research', $body, 'Sign in', home_url( '/my-account/' ) );
                }
                wp_safe_redirect( $target );
                exit;
            }
        }
    }

    if ( is_user_logged_in() ) return;
    if ( $kind ) return;

    $legal_slugs = array( 'terms', 'terms-and-conditions', 'terms-and-conditions-2', 'privacy', 'privacy-policy', 'password-reset' );
    $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy' );
    if ( is_page( $legal_slugs ) || ( $privacy_page_id && is_page( $privacy_page_id ) ) ) return;

    $request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
    $base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
    if ( $base && ( $request === $base || strpos( $request, $base . '/' ) === 0 ) ) $request = substr( $request, strlen( $base ) );
    $requested = home_url( '/' . ltrim( $request, '/' ) );
    $login_url = add_query_arg( 'redirect_to', $requested, home_url( '/login/' ) );
    wp_safe_redirect( $login_url );
    exit;
}, 1 );

add_filter( 'the_content', function ( $content ) {
    $kind = hpr_auth_page_kind();
    if ( ! $kind || is_admin() || ! in_the_loop() || ! is_main_query() ) return $content;
    if ( hpr_auth_uses_member() ) {
        return '<section class="hpr-auth-page"><div class="hpr-auth-shell"><h1>' . esc_html('login'===$kind?'Login':'Register') . '</h1><div class="hpr-auth-card">' . hpr_auth_member_content($content,$kind) . '</div></div></section>';
    }

    $target = isset( $_GET['redirect_to'] ) ? hpr_auth_safe_redirect_target( $_GET['redirect_to'] ) : home_url( '/' );
    $error = isset( $_GET['hpr_auth_error'] ) ? sanitize_key( wp_unslash( $_GET['hpr_auth_error'] ) ) : '';
    $messages = array(
        'security' => 'That form expired. Please try again.',
        'credentials' => 'The username or password was not recognized.',
        'required' => 'Please complete all required fields and confirmations.',
        'exists' => 'That username or email already has an account.',
        'password' => 'Use a password with at least 12 characters and make sure both entries match.',
        'invalid' => 'We could not create the account. Check your details and try again.',
    );
    $html = '<section class="hpr-auth-page"><div class="hpr-divider hpr-auth-divider" aria-hidden="true"><svg viewBox="0 0 1200 56" preserveAspectRatio="none"><path d="M-5 43 C290 -36 710 110 1205 9" stroke="#c90020" fill="none" stroke-width="2" vector-effect="non-scaling-stroke"/></svg></div><div class="hpr-auth-shell"><h1>' . ( 'login' === $kind ? 'Login' : 'Register' ) . '</h1><div class="hpr-auth-card"><p class="hpr-auth-intro">Access to our research materials is limited to registered researchers. Account <a href="' . esc_url( home_url( '/register/' ) ) . '"><strong>Registration</strong></a> or <a href="' . esc_url( home_url( '/login/' ) ) . '"><strong>Sign-in</strong></a> is required before viewing our Research Use Only (RUO) products. All products are offered exclusively for laboratory and analytical research only and are not for human or animal use.</p>';
    if ( isset( $messages[ $error ] ) ) $html .= '<div class="hpr-auth-message hpr-auth-message--error" role="alert">' . esc_html( $messages[ $error ] ) . '</div>';

    if ( 'login' === $kind ) {
        $html .= '<form class="hpr-auth-form" method="post" action="' . esc_url( home_url( '/login/' ) ) . '"><input type="hidden" name="hpr_auth_action" value="login"><input type="hidden" name="redirect_to" value="' . esc_attr( $target ) . '"><input type="hidden" name="hpr_auth_nonce" value="' . esc_attr( wp_create_nonce( 'hpr_login' ) ) . '">';
        $html .= '<label><span class="hpr-auth-label-caption">Username or E-mail <span aria-hidden="true">*</span></span><input type="text" name="identity" autocomplete="username" required></label><label><span class="hpr-auth-label-caption">Password <span aria-hidden="true">*</span></span><input type="password" name="password" autocomplete="current-password" required></label><label class="hpr-auth-checkbox"><input type="checkbox" name="remember" value="1"> <span>Keep me signed in</span></label><div class="hpr-auth-actions"><button type="submit" class="hpr-auth-primary">Login</button><a class="hpr-auth-secondary" href="' . esc_url( add_query_arg( 'redirect_to', $target, home_url( '/register/' ) ) ) . '">Register</a></div><a class="hpr-auth-lost" href="' . esc_url( wp_lostpassword_url() ) . '">Forgot your password?</a></form>';
    } else {
        $terms_page = get_page_by_path( 'terms-and-conditions-2', OBJECT, 'page' );
        if ( ! $terms_page ) $terms_page = get_page_by_path( 'terms-and-conditions', OBJECT, 'page' );
        $terms_url = $terms_page ? get_permalink( $terms_page ) : home_url( '/terms-and-conditions-2/' );
        $privacy_page = get_page_by_path( 'privacy', OBJECT, 'page' );
        $privacy_url = $privacy_page ? get_permalink( $privacy_page ) : home_url( '/privacy/' );
        $html .= '<form class="hpr-auth-form hpr-auth-form--register" method="post" action="' . esc_url( home_url( '/register/' ) ) . '"><input type="hidden" name="hpr_auth_action" value="register"><input type="hidden" name="redirect_to" value="' . esc_attr( $target ) . '"><input type="hidden" name="hpr_auth_nonce" value="' . esc_attr( wp_create_nonce( 'hpr_register' ) ) . '"><label class="hpr-auth-honeypot" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>';
        $html .= '<div class="hpr-auth-grid"><label><span class="hpr-auth-label-caption">Username <span aria-hidden="true">*</span></span><input type="text" name="username" autocomplete="username" required></label><label><span class="hpr-auth-label-caption">First name <span aria-hidden="true">*</span></span><input type="text" name="first_name" autocomplete="given-name" required></label><label><span class="hpr-auth-label-caption">Last name <span aria-hidden="true">*</span></span><input type="text" name="last_name" autocomplete="family-name" required></label><label><span class="hpr-auth-label-caption">Email address <span aria-hidden="true">*</span></span><input type="email" name="email" autocomplete="email" required></label><label><span class="hpr-auth-label-caption">Password <span aria-hidden="true">*</span></span><input type="password" name="password" autocomplete="new-password" minlength="12" required></label><label><span class="hpr-auth-label-caption">Confirm password <span aria-hidden="true">*</span></span><input type="password" name="confirm_password" autocomplete="new-password" minlength="12" required></label></div>';
        $html .= '<label><span class="hpr-auth-label-caption">Researcher type <span aria-hidden="true">*</span></span><select name="researcher_type" required><option value="">Select your researcher type</option><option>Academic / University</option><option>Biotechnology / Pharmaceutical</option><option>Contract Research Organization</option><option>Independent Researcher</option><option>Other</option></select></label><label>How did you hear about us?<select name="hear_about"><option value="">Select your choice</option><option>Search engine</option><option>Colleague or referral</option><option>Research publication</option><option>Other</option></select></label>';
        $html .= '<label class="hpr-auth-checkbox"><input type="checkbox" name="age_confirmation" value="1" required><span>I confirm that I am at least 21 years old.</span></label><label class="hpr-auth-checkbox"><input type="checkbox" name="researcher_attestation" value="1" required><span>I am a qualified researcher purchasing for legitimate laboratory or analytical research only.</span></label><label class="hpr-auth-checkbox"><input type="checkbox" name="ruo_acknowledgment" value="1" required><span>I understand that these products are not for human or veterinary use.</span></label><label class="hpr-auth-checkbox"><input type="checkbox" name="terms_agreement" value="1" required><span>I agree to the <a href="' . esc_url( $terms_url ) . '" target="_blank" rel="noopener">Terms and Conditions</a> and <a href="' . esc_url( $privacy_url ) . '" target="_blank" rel="noopener">Privacy Policy</a>.</span></label><div class="hpr-auth-actions"><button type="submit" class="hpr-auth-primary">Create account</button><a class="hpr-auth-secondary" href="' . esc_url( add_query_arg( 'redirect_to', $target, home_url( '/login/' ) ) ) . '">Sign in</a></div></form>';
    }
    $html .= '</div></div></section>';
    return $html;
}, 1 );

add_filter( 'body_class', function ( $classes ) {
    $kind = hpr_auth_page_kind();
    if ( $kind ) $classes[] = 'hpr-auth-page-view hpr-auth-' . $kind;
    return $classes;
} );

add_filter( 'render_block_core/post-title', function ( $content ) {
    return hpr_auth_page_kind() && ! is_admin() ? '' : $content;
}, 10, 1 );

add_filter( 'render_block_hpr/page-heading', function ( $content ) {
    return hpr_auth_page_kind() && ! is_admin() ? '' : $content;
}, 10, 1 );

add_action('customize_register',function($customize){
    $customize->add_section('hpr_store_integration',array('title'=>'Store integration','priority'=>39));
    foreach (array('hpr_checkout_age_field'=>'HPR research confirmation field','hpr_brand_emails'=>'HPR branded email templates','hpr_checkout_expectations_enabled'=>'Checkout payment information') as $key=>$label) {
        $customize->add_setting($key,array('default'=>$key!=='hpr_brand_emails','sanitize_callback'=>'rest_sanitize_boolean'));
        $customize->add_control($key,array('section'=>'hpr_store_integration','label'=>$label,'type'=>'checkbox'));
    }
    $customize->add_setting('hpr_auth_provider',array('default'=>'auto','sanitize_callback'=>function($value){return in_array($value,array('auto','member','hpr'),true)?$value:'auto';}));
    $customize->add_control('hpr_auth_provider',array('section'=>'hpr_store_integration','label'=>'Account forms and access','type'=>'select','choices'=>array('auto'=>'Automatic','member'=>'Ultimate Member (when configured)','hpr'=>'HPR standalone forms')));
});
