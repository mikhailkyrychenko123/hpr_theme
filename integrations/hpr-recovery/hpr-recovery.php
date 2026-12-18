<?php
/**
 * Plugin Name: HPR Recovery
 * Description: Independent theme recovery and reversible HPR demo imports.
 * Version: 1.1.0
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: HPR
 */
defined('ABSPATH') || exit;
require_once __DIR__ . '/journal.php';

function hpr_recovery_is_hpr($theme) {
    return $theme instanceof WP_Theme && ($theme->get('TextDomain') === 'hpr-theme' || $theme->get_template() === 'hpr-theme');
}
function hpr_recovery_fallback() {
    $slug = get_option('hpr_recovery_fallback', '');
    $theme = $slug ? wp_get_theme($slug) : null;
    if ($theme && $theme->exists() && !$theme->errors() && !hpr_recovery_is_hpr($theme)) return $theme;
    return null;
}
function hpr_recovery_switch($reason) {
    $theme = hpr_recovery_fallback();
    if (!$theme) return false;
    // Use core options directly: broken theme callbacks may still be registered on a fatal request.
    update_option('template', $theme->get_template());
    update_option('stylesheet', $theme->get_stylesheet());
    update_option('current_theme', $theme->get('Name'));
    update_option('theme_switched', false);
    update_option('hpr_recovery_last_event', array('time'=>time(), 'reason'=>$reason, 'fallback'=>$theme->get_stylesheet()), false);
    delete_option('hpr_recovery_probe');
    delete_option('hpr_recovery_armed');
    delete_option('hpr_recovery_import_probe');
    delete_option('hpr_recovery_operation_lock');
    return true;
}
register_activation_hook(__FILE__, function() {
    $theme=wp_get_theme();
    if (!hpr_recovery_is_hpr($theme)) update_option('hpr_recovery_fallback',$theme->get_stylesheet(),false);
});
add_action('switch_theme',function($name,$new,$old) {
    if (hpr_recovery_is_hpr($new) && !hpr_recovery_is_hpr($old)) {
        update_option('hpr_recovery_fallback',$old->get_stylesheet(),false);
        update_option('hpr_recovery_armed',time(),false);
        delete_option('hpr_recovery_probe');
    }
},10,3);

// This action runs before functions.php of the active theme is included.
add_action('setup_theme',function() {
    if (isset($_GET['hpr_recovery'])) {
        if (is_multisite()) wp_die('HPR Recovery supports single-site WordPress only.');
        nocache_headers();
        $message='';
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $code=isset($_POST['recovery_code']) && is_string($_POST['recovery_code']) ? trim(wp_unslash($_POST['recovery_code'])) : '';
            $hash=get_option('hpr_recovery_code_hash','');
            if ($hash && strlen($code)===64 && hash_equals($hash,hash('sha256',$code))) {
                if (hpr_recovery_switch('Manual recovery code used')) {
                    // A successful emergency credential is single-use.
                    delete_option('hpr_recovery_code_hash');
                    wp_safe_redirect(admin_url()); exit;
                }
                $message='No valid fallback theme is configured.';
            } else { $message='Invalid recovery code.'; }
        }
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HPR Recovery</title><style>body{font:16px system-ui;background:#f5f5f5;margin:0;padding:24px;color:#181818}main{max-width:460px;margin:12vh auto;background:#fff;border:1px solid #ddd;border-radius:14px;padding:28px}input{box-sizing:border-box;width:100%;padding:12px;margin:8px 0 16px;border:1px solid #aaa;border-radius:6px}button{background:#c90020;color:white;border:0;border-radius:6px;padding:12px 18px;font-weight:700}</style></head><body><main><h1>HPR Recovery</h1><p>Enter your emergency recovery code to restore the configured backup theme.</p><p>'.esc_html($message).'</p><form method="post"><label for="recovery_code">Recovery code</label><input id="recovery_code" type="password" name="recovery_code" required autocomplete="off" maxlength="64"><button>Restore backup theme</button></form></main></body></html>';
        exit;
    }
    if (is_multisite() || !hpr_recovery_is_hpr(wp_get_theme())) return;
    $import_probe=get_option('hpr_recovery_import_probe',0);
    if ($import_probe && time()-(int)$import_probe>300 && hpr_recovery_switch('Import request did not complete')) { wp_safe_redirect(admin_url()); exit; }
    $probe=get_option('hpr_recovery_probe',array());
    $armed=get_option('hpr_recovery_armed',0);
    // A failed activation request that never reached shutdown can be recovered on the next request.
    if ($armed && !empty($probe['time']) && time()-(int)$probe['time']>90 && hpr_recovery_switch('Activation did not complete')) {
        wp_safe_redirect(admin_url()); exit;
    }
    if ($armed && empty($probe)) {
        $GLOBALS['hpr_recovery_probe_id']=wp_generate_uuid4();
        update_option('hpr_recovery_probe',array('time'=>time(),'id'=>$GLOBALS['hpr_recovery_probe_id']),false);
    }
    $GLOBALS['hpr_recovery_watched_theme']=wp_get_theme()->get_stylesheet_directory();
},-1000);

function hpr_recovery_shutdown($error=null) {
    if (!empty($GLOBALS['hpr_recovery_switched'])) return true;
    if (empty($GLOBALS['hpr_recovery_watched_theme'])) return;
    $error=is_array($error)?$error:error_get_last();
    $fatal=$error && in_array($error['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR,E_RECOVERABLE_ERROR),true);
    $path=$fatal ? wp_normalize_path($error['file']) : '';
    $theme=trailingslashit(wp_normalize_path($GLOBALS['hpr_recovery_watched_theme']));
    $import=isset($_REQUEST['action']) && $_REQUEST['action']==='hpr_snapshot_import';
    if ($fatal && (strpos($path,$theme)===0 || ($import && !empty($GLOBALS['hpr_snapshot_active_request'])))) {
        $GLOBALS['hpr_recovery_switched']=hpr_recovery_switch('Fatal PHP error in '.basename($path).' on line '.(int)$error['line']);
        return $GLOBALS['hpr_recovery_switched'];
    }
    if (!$fatal && !empty($GLOBALS['hpr_recovery_probe_id'])) {
        $probe=get_option('hpr_recovery_probe',array());
        if (($probe['id']??'')===$GLOBALS['hpr_recovery_probe_id']) {
            delete_option('hpr_recovery_probe'); delete_option('hpr_recovery_armed');
        }
    }
}
add_action('shutdown','hpr_recovery_shutdown',-1000);
register_shutdown_function('hpr_recovery_shutdown');
add_filter('wp_php_error_message',function($message,$error){
    if (hpr_recovery_shutdown($error)) return '<p>HPR Recovery restored the backup theme.</p><p><a href="'.esc_url(admin_url()).'">Return to WordPress admin</a></p>';
    return $message;
},10,2);

add_action('admin_menu',function(){add_management_page('HPR Recovery','HPR Recovery','manage_options','hpr-recovery','hpr_recovery_screen');});
function hpr_recovery_screen() {
    if (!current_user_can('manage_options')) return;
    $new_code='';
    if (isset($_POST['hpr_recovery_save'])) {
        check_admin_referer('hpr_recovery_settings');
        $slug=sanitize_text_field(wp_unslash($_POST['fallback']??''));
        $theme=wp_get_theme($slug);
        if ($slug && $theme->exists() && !$theme->errors() && !hpr_recovery_is_hpr($theme)) update_option('hpr_recovery_fallback',$slug,false);
        if (!empty($_POST['new_code'])) { $new_code=bin2hex(random_bytes(32)); update_option('hpr_recovery_code_hash',hash('sha256',$new_code),false); }
    }
    if (isset($_POST['hpr_recovery_close'])) {
        check_admin_referer('hpr_recovery_close');
        $journal=hpr_recovery_journal();
        if (($journal['status']??'')==='imported') { $journal['status']='closed'; $journal['entries']=array(); hpr_recovery_journal_save($journal); delete_option('hpr_snapshot_state'); }
    }
    $fallback=hpr_recovery_fallback(); $event=get_option('hpr_recovery_last_event',array()); $journal=hpr_recovery_journal();
    ?>
    <div class="wrap"><h1>HPR Recovery</h1>
    <p>Configure a known working fallback theme before activating HPR or importing its demo.</p>
    <?php if (is_multisite()): ?><div class="notice notice-error"><p>Single-site WordPress is required.</p></div><?php endif; ?>
    <p><strong>Status:</strong> <?php echo $fallback && get_option('hpr_recovery_code_hash') ? 'Ready' : 'Setup required'; ?></p>
    <form method="post"><?php wp_nonce_field('hpr_recovery_settings'); ?>
    <label for="fallback">Backup theme</label> <select id="fallback" name="fallback"><option value="">Choose theme</option>
    <?php foreach (wp_get_themes() as $slug=>$theme): if(hpr_recovery_is_hpr($theme)||$theme->errors())continue; ?><option value="<?php echo esc_attr($slug); ?>" <?php selected($fallback?$fallback->get_stylesheet():'',$slug); ?>><?php echo esc_html($theme->get('Name')); ?></option><?php endforeach; ?></select>
    <p><label><input type="checkbox" name="new_code" value="1"> Generate a new single-use emergency code</label></p>
    <?php submit_button('Save recovery settings','primary','hpr_recovery_save'); ?></form>
    <?php if ($new_code): ?><div class="notice notice-warning"><p>Save this code in your password manager. It is shown only once:</p><p><code style="user-select:all"><?php echo esc_html($new_code); ?></code></p></div><?php endif; ?>
    <p>Emergency address: <a target="_blank" rel="noopener" href="<?php echo esc_url(add_query_arg('hpr_recovery','1',home_url('/'))); ?>"><?php echo esc_html(add_query_arg('hpr_recovery','1',home_url('/'))); ?></a></p>
    <?php if ($event): ?><div class="notice notice-warning"><p><?php echo esc_html(wp_date('Y-m-d H:i:s',$event['time']).' вЂ” '.$event['reason'].' вЂ” '.$event['fallback']); ?></p></div><?php endif; ?>
    <hr><h2>Original page backups</h2>
    <?php $archives=get_option('hpr_recovery_page_archives',array()); if($archives): ?><ul><?php foreach(array_reverse($archives,true) as $run=>$info): $archive=get_option('hpr_recovery_pages_'.$run,array()); ?><li><?php echo esc_html(wp_date('Y-m-d H:i:s',$info['created']).' — '.$info['count'].' original pages'); ?> — <?php if(!empty($archive['complete'])): ?><a href="<?php echo esc_url(hpr_recovery_page_archive_link($run)); ?>">Download JSON backup</a><?php else: ?>Backup incomplete<?php endif; ?></li><?php endforeach; ?></ul><?php else: ?><p>Every existing page is backed up before a protected import can change the site.</p><?php endif; ?>
    <hr><h2>Demo import rollback</h2>
    <?php if ($journal): ?><p>Import: <?php echo esc_html($journal['id'].' вЂ” '.$journal['status']); ?>. Saved changes: <?php echo esc_html(count($journal['entries'])); ?>.</p>
    <?php if ($journal['status']==='imported'): ?><form method="post" onsubmit="return confirm('Discard the saved rollback point?')"><?php wp_nonce_field('hpr_recovery_close'); ?><button name="hpr_recovery_close" value="1" class="button">Accept import and discard rollback point</button></form><?php endif; ?>
    <?php if (in_array($journal['status'],array('importing','imported','rolling_back'),true)): ?><p><button id="hpr-recovery-rollback" class="button" type="button">Rollback full import</button></p><p id="hpr-recovery-progress" role="status"></p>
    <script>(()=>{const b=document.getElementById('hpr-recovery-rollback'),p=document.getElementById('hpr-recovery-progress');b.addEventListener('click',async()=>{if(!confirm('Restore the saved state from before this import?'))return;b.disabled=true;try{let done=false;while(!done){const r=await fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'hpr_recovery_rollback',nonce:<?php echo wp_json_encode(wp_create_nonce('hpr_recovery_rollback')); ?>})});const j=await r.json();if(!j.success)throw Error(j.data||'Rollback failed');p.textContent=j.data.message;done=j.data.done;}}catch(e){p.textContent=e.message;}finally{b.disabled=false;}});})();</script><?php endif; ?>
    <?php else: ?><p>No protected demo import has been started.</p><?php endif; ?></div>
    <?php
}
