<?php
/** Persistent, scoped undo journal, independent of the active theme. */
defined('ABSPATH') || exit;
function hpr_recovery_journal() { return get_option('hpr_recovery_journal',array()); }
function hpr_recovery_journal_save($journal) {
    if (!update_option('hpr_recovery_journal',$journal,false) && get_option('hpr_recovery_journal',array())!==$journal) throw new RuntimeException('Cannot save recovery journal. Import stopped.');
}
function hpr_recovery_journal_start() {
    $old=hpr_recovery_journal();
    if ($old && !in_array($old['status'],array('rolled_back','closed'),true)) throw new RuntimeException('A protected import already exists. Roll it back before starting another.');
    $journal=array('id'=>wp_generate_uuid4(),'status'=>'importing','entries'=>array(),'started'=>time());
    hpr_recovery_journal_save($journal);
    return $journal['id'];
}
function hpr_recovery_journal_entry($key,$entry) {
    $journal=hpr_recovery_journal();
    if (!$journal || $journal['status']!=='importing') throw new RuntimeException('Recovery journal is unavailable.');
    if (!isset($journal['entries'][$key])) {
        $journal['entries'][$key]=$entry;
        hpr_recovery_journal_save($journal);
    }
}
function hpr_recovery_backup_option($name) {
    $missing=new stdClass(); $value=get_option($name,$missing);
    hpr_recovery_journal_entry('option:'.$name,array('type'=>'option','name'=>$name,'exists'=>$value!==$missing,'value'=>$value===$missing?null:$value));
}
/** Mandatory original-page archive, retained independently of the undo journal. */
function hpr_recovery_page_archive_start($run) {
    $ids=get_posts(array('post_type'=>'page','post_status'=>array('publish','draft','private','pending','future','trash'),'numberposts'=>-1,'fields'=>'ids','orderby'=>'ID','order'=>'ASC','suppress_filters'=>true));
    $header=array('id'=>$run,'created'=>time(),'site'=>home_url(),'ids'=>array_map('intval',$ids),'index'=>0,'complete'=>false);
    if (!add_option('hpr_recovery_pages_'.$run,$header,'','no')) throw new RuntimeException('Cannot initialize mandatory page backup.');
    $archives=get_option('hpr_recovery_page_archives',array()); $archives[$run]=array('created'=>$header['created'],'count'=>count($ids));
    update_option('hpr_recovery_page_archives',$archives,false);
}
function hpr_recovery_page_archive_batch($run) {
    $name='hpr_recovery_pages_'.$run; $header=get_option($name,array());
    if (!$header) throw new RuntimeException('Mandatory page backup was not initialized.');
    if ($header['complete']) return $header;
    for ($n=0;$n<12 && $header['index']<count($header['ids']);$n++) {
        $id=$header['ids'][$header['index']]; $post=get_post($id,ARRAY_A);
        if (!$post || $post['post_type']!=='page') throw new RuntimeException('Original page '.$id.' disappeared during backup.');
        $terms=array(); foreach(get_object_taxonomies('page') as $tax) $terms[$tax]=wp_get_object_terms($id,$tax,array('fields'=>'ids'));
        $record=array('post'=>$post,'url'=>get_permalink($id),'meta'=>get_post_meta($id),'terms'=>$terms);
        $record_key='hpr_recovery_page_'.$run.'_'.$id;
        if (!add_option($record_key,$record,'','no') && !is_array(get_option($record_key,false))) throw new RuntimeException('Cannot save original page '.$id);
        $header['index']++;
        if (!update_option($name,$header,false) && get_option($name)!==$header) throw new RuntimeException('Cannot checkpoint the page backup.');
    }
    if ($header['index']>=count($header['ids'])) {
        $header['complete']=true;
        if (!update_option($name,$header,false) && get_option($name)!==$header) throw new RuntimeException('Cannot finalize the page backup.');
    }
    return $header;
}
function hpr_recovery_page_archive_link($run) {
    return wp_nonce_url(add_query_arg(array('action'=>'hpr_recovery_download_pages','run'=>$run),admin_url('admin-post.php')),'hpr_recovery_download_pages_'.$run);
}
add_action('admin_post_hpr_recovery_download_pages',function(){
    if (!current_user_can('manage_options')) wp_die('Permission denied.',403);
    $run=sanitize_text_field(wp_unslash($_GET['run']??''));
    if (!preg_match('/^[a-f0-9-]{36}$/',$run)) wp_die('Invalid backup.');
    check_admin_referer('hpr_recovery_download_pages_'.$run);
    $header=get_option('hpr_recovery_pages_'.$run,array());
    if (empty($header['complete'])) wp_die('Backup is not complete.');
    nocache_headers(); header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="hpr-original-pages-'.$run.'.json"');
    $summary=array('site'=>$header['site'],'created'=>$header['created'],'count'=>count($header['ids']));
    echo '{"backup":'.wp_json_encode($summary).',"pages":['; $first=true;
    foreach ($header['ids'] as $id) {
        $record=get_option('hpr_recovery_page_'.$run.'_'.$id,false);
        if (!$first) echo ','; echo wp_json_encode($record); $first=false;
    }
    echo ']}'; exit;
});
function hpr_recovery_backup_post($id) {
    $post=get_post($id,ARRAY_A); if (!$post) throw new RuntimeException('Missing post '.$id);
    $terms=array();
    foreach (get_object_taxonomies($post['post_type']) as $tax) $terms[$tax]=wp_get_object_terms($id,$tax,array('fields'=>'ids'));
    hpr_recovery_journal_entry('post:'.$id,array('type'=>'post','id'=>$id,'post'=>$post,'meta'=>get_post_meta($id),'terms'=>$terms));
}
function hpr_recovery_backup_term($id,$key) {
    hpr_recovery_journal_entry('term_meta:'.$id.':'.$key,array('type'=>'term_meta','id'=>$id,'key'=>$key,'values'=>get_term_meta($id,$key,false)));
}
function hpr_recovery_backup_post_meta($id,$key) {
    hpr_recovery_journal_entry('post_meta:'.$id.':'.$key,array('type'=>'post_meta','id'=>$id,'key'=>$key,'values'=>get_post_meta($id,$key,false)));
}
function hpr_recovery_record_created($kind,$id,$extra=array()) {
    hpr_recovery_journal_entry('created:'.$kind.':'.$id,array_merge(array('type'=>'created_'.$kind,'id'=>$id),$extra));
}
function hpr_recovery_complete() {
    $journal=hpr_recovery_journal(); $journal['status']='imported'; $journal['completed']=time(); hpr_recovery_journal_save($journal);
}
function hpr_recovery_lock() {
    $key='hpr_recovery_operation_lock'; $lock=get_option($key,0);
    if ($lock && time()-(int)$lock>300) delete_option($key);
    if (!add_option($key,time(),'','no')) throw new RuntimeException('Another import or rollback request is running. Retry shortly.');
}
function hpr_recovery_unlock() { delete_option('hpr_recovery_operation_lock'); }
function hpr_recovery_restore_entry($entry) {
    $id=$entry['id']??0;
    switch ($entry['type']) {
        case 'option':
            if ($entry['exists']) update_option($entry['name'],$entry['value']); else delete_option($entry['name']);
            break;
        case 'post_meta':
            if (!get_post($id)) throw new RuntimeException('Cannot restore metadata for missing post '.$id);
            delete_post_meta($id,$entry['key']);
            foreach ($entry['values'] as $value) add_post_meta($id,$entry['key'],wp_slash($value));
            if (function_exists('wc_delete_product_transients')) wc_delete_product_transients($id);
            break;
        case 'post':
            if (!get_post($id)) throw new RuntimeException('Cannot restore missing original post '.$id);
            $post=array_intersect_key($entry['post'],array_flip(array('ID','post_author','post_date','post_date_gmt','post_content','post_title','post_excerpt','post_status','comment_status','ping_status','post_password','post_name','to_ping','pinged','post_content_filtered','post_parent','menu_order','post_type','post_mime_type')));
            // The fallback theme cannot validate HPR's page template names. Restore the exact
            // saved _wp_page_template with the remaining metadata after the post update.
            if ($post['post_type']==='page') $post['page_template']='default';
            $result=wp_update_post(wp_slash($post),true);
            if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            foreach (get_post_meta($id) as $key=>$values) delete_post_meta($id,$key);
            foreach ($entry['meta'] as $key=>$values) foreach ($values as $value) add_post_meta($id,$key,wp_slash(maybe_unserialize($value)));
            foreach ($entry['terms'] as $tax=>$ids) if (taxonomy_exists($tax) && is_array($ids)) wp_set_object_terms($id,array_map('intval',$ids),$tax);
            if (function_exists('wc_delete_product_transients')) wc_delete_product_transients($id);
            break;
        case 'term_meta':
            delete_term_meta($id,$entry['key']);
            foreach ($entry['values'] as $value) add_term_meta($id,$entry['key'],wp_slash($value));
            break;
        case 'created_post':
            if (get_post($id)) {
                // Keep product IDs recoverable for orders placed during an import.
                if (in_array(get_post_type($id),array('page','post','product','product_variation'),true) && defined('EMPTY_TRASH_DAYS') && EMPTY_TRASH_DAYS) {
                    if (get_post_status($id)!=='trash' && !wp_trash_post($id)) throw new RuntimeException('Cannot trash imported post '.$id);
                } elseif (!wp_delete_post($id,true)) throw new RuntimeException('Cannot remove imported post '.$id);
            }
            break;
        case 'created_file':
            $uploads=wp_get_upload_dir(); $relative=$entry['file'];
            if (strpos($relative,'hpr-demo/')!==0 || strpos($relative,'..')!==false) throw new RuntimeException('Unsafe demo file path.');
            $file=$uploads['basedir'].'/'.$relative;
            if (is_file($file) && !wp_delete_file($file) && is_file($file)) throw new RuntimeException('Cannot remove demo media file.');
            break;
        case 'created_media':
            if (get_post($id) && !wp_delete_attachment($id,true)) throw new RuntimeException('Cannot delete imported media '.$id);
            break;
        case 'created_term':
            if (taxonomy_exists($entry['taxonomy']) && term_exists($id,$entry['taxonomy'])) {
                $result=wp_delete_term($id,$entry['taxonomy']); if(is_wp_error($result))throw new RuntimeException($result->get_error_message());
            }
            break;
        case 'created_attribute':
            if (function_exists('wc_delete_attribute') && wc_get_attribute($id)) wc_delete_attribute($id);
            break;
    }
}
function hpr_recovery_rollback_batch() {
    $journal=hpr_recovery_journal();
    if (!$journal || $journal['status']==='rolled_back') return array('done'=>true,'message'=>'No import changes remain to restore.');
    if (!in_array($journal['status'],array('importing','imported','rolling_back'),true)) throw new RuntimeException('No rollback is available.');
    if (!class_exists('WooCommerce') || !post_type_exists('um_form')) throw new RuntimeException('WooCommerce and Ultimate Member must remain active during rollback.');
    if ($journal['status']!=='rolling_back') {
        // Recover records inserted immediately before an interrupted checkpoint.
        $orphans=get_posts(array('post_type'=>array_values(get_post_types()),'post_status'=>array('publish','draft','pending','private','future','inherit'),'numberposts'=>-1,'fields'=>'ids','meta_key'=>'_hpr_import_run','meta_value'=>$journal['id'],'suppress_filters'=>true));
        foreach ($orphans as $id) {
            $kind=get_post_type($id)==='attachment'?'media':'post'; $key='created:'.$kind.':'.$id;
            if (!isset($journal['entries'][$key])) $journal['entries'][$key]=array('type'=>'created_'.$kind,'id'=>$id);
        }
    }
    $journal['status']='rolling_back'; hpr_recovery_journal_save($journal);
    delete_option('hpr_recovery_import_probe');
    // Restore in reverse mutation order. Entries are checkpointed individually for retries.
    $keys=array_reverse(array_keys($journal['entries']));
    foreach (array_slice($keys,0,12) as $key) {
        hpr_recovery_restore_entry($journal['entries'][$key]);
        unset($journal['entries'][$key]); hpr_recovery_journal_save($journal);
    }
    if (!$journal['entries']) {
        delete_option('hpr_snapshot_state');
        $journal['status']='rolled_back'; $journal['rolled_back']=time(); hpr_recovery_journal_save($journal);
        if (($journal['mode']??'full')!=='store' && function_exists('wc_update_product_lookup_tables')) wc_update_product_lookup_tables();
        flush_rewrite_rules(false); wp_cache_flush();
        return array('done'=>true,'message'=>'Import rolled back. Original content and settings restored.');
    }
    return array('done'=>false,'message'=>count($journal['entries']).' saved changes remaining.');
}
add_action('wp_ajax_hpr_recovery_rollback',function(){
    if (!current_user_can('manage_options')) wp_send_json_error('Permission denied.',403);
    check_ajax_referer('hpr_recovery_rollback','nonce');
    $locked=false;
    try {hpr_recovery_lock();$locked=true;$result=hpr_recovery_rollback_batch();}
    catch(Throwable $error){if($locked)hpr_recovery_unlock();wp_send_json_error($error->getMessage(),500);}
    if($locked)hpr_recovery_unlock();wp_send_json_success($result);
});
