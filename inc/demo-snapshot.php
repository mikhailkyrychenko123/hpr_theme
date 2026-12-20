<?php
/** Portable snapshot importer. Restore a portable snapshot on a fresh or explicitly selected demo site. */
defined('ABSPATH') || exit;

function hpr_snapshot_data() {
    $data = json_decode(file_get_contents(get_theme_file_path('demo/snapshot/snapshot.json')), true);
    if (!is_array($data) || ($data['version'] ?? 0) !== 1) throw new RuntimeException('Invalid demo snapshot.');
    return $data;
}

function hpr_snapshot_urls($value, $data) {
    if (is_array($value)) return array_map(function($item) use ($data) { return hpr_snapshot_urls($item, $data); }, $value);
    if (!is_string($value)) return $value;
    $uploads = wp_get_upload_dir();
    return str_replace(array($data['uploads'], $data['source']), array($uploads['baseurl'].'/hpr-demo/'.hpr_recovery_journal()['id'], home_url()), $value);
}

function hpr_snapshot_reference($id, $map) {
    return $map[(int)$id] ?? 0;
}

function hpr_snapshot_block_ids($value, $map, $key = '') {
    // HPR Featured Compounds stores product IDs as a comma-separated string.
    if ($key === 'productIds' && is_string($value)) {
        $ids = array_map('trim', explode(',', $value));
        $mapped = array_filter(array_map(function($id) use ($map) {
            return hpr_snapshot_reference($id, $map);
        }, $ids));
        return implode(',', $mapped);
    }
    if (is_array($value)) {
        foreach ($value as $name=>$item) $value[$name] = hpr_snapshot_block_ids($item, $map, is_string($name) ? $name : $key);
        return $value;
    }
    if (is_numeric($value) && in_array($key,array('id','ref','mediaId','imageId','logoId','attachmentId','productId','productIds','ids','selectedProducts'),true)) return hpr_snapshot_reference($value,$map) ?: $value;
    return $value;
}

function hpr_snapshot_content($content,$data,$map) {
    $content = hpr_snapshot_urls($content,$data);
    $content = preg_replace_callback('/\b(wp-image-|attachment_|data-id="|\[ultimatemember\s+form_id=["\']?)(\d+)/i',function($match) use ($map) {return $match[1].(hpr_snapshot_reference($match[2],$map) ?: $match[2]);},$content);
    // Preserve the block's original HTML and only rewrite its JSON attributes.
    return preg_replace_callback('/<!--\s+wp:([\w\/-]+)\s+(\{.*?\})(\s*\/?-->)/s',function($match) use ($map) {
        $attrs=json_decode($match[2],true);
        if (!is_array($attrs)) return $match[0];
        return '<!-- wp:'.$match[1].' '.serialize_block_attributes(hpr_snapshot_block_ids($attrs,$map)).$match[3];
    },$content);
}

function hpr_snapshot_find_created($row,$type) {
    $ids=get_posts(array('post_type'=>$type,'post_status'=>array('draft','publish','inherit','private','pending','future'),'numberposts'=>1,'fields'=>'ids','suppress_filters'=>true,'meta_query'=>array(array('key'=>'_hpr_import_run','value'=>hpr_recovery_journal()['id']),array('key'=>'_hpr_import_source_id','value'=>$row['ID']))));
    return $ids?(int)$ids[0]:0;
}
function hpr_snapshot_media($row, $archive) {
    $uploads=wp_get_upload_dir();
    $prefix='hpr-demo/'.hpr_recovery_journal()['id'].'/';
    $root=$uploads['basedir'].'/'.$prefix;
    $path=$row['file'];
    $files=array($path);
    foreach ($row['metadata']['sizes']??array() as $size) $files[]=dirname($path).'/'.$size['file'];
    foreach (array_unique($files) as $file) {
        if (strpos($file,'..')!==false || $archive->locateName($file) === false) throw new RuntimeException('Missing demo media: '.$file);
        $target=$root.$file;
        hpr_recovery_journal_entry('file:'.$prefix.$file,array('type'=>'created_file','file'=>$prefix.$file));
        if (!wp_mkdir_p(dirname($target)) || !copy('zip://'.get_theme_file_path('demo/snapshot/media.zip').'#'.$file,$target)) throw new RuntimeException('Cannot copy demo media: '.$file);
    }
    $id=hpr_snapshot_find_created($row,'attachment');
    if (!$id) $id=wp_insert_attachment(wp_slash(array('post_title'=>$row['post_title'],'post_name'=>$row['post_name'],'post_mime_type'=>$row['post_mime_type'],'post_excerpt'=>$row['post_excerpt'],'post_content'=>$row['post_content'],'post_status'=>'inherit','meta_input'=>array('_hpr_import_run'=>hpr_recovery_journal()['id'],'_hpr_import_source_id'=>$row['ID']))),$root.$path,0,true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    hpr_recovery_record_created('media',$id);
    update_attached_file($id,$root.$path);
    if (is_array($row['metadata'])) {
        $metadata=$row['metadata']; $metadata['file']=$prefix.$path;
        wp_update_attachment_metadata($id,$metadata);
    }
    update_post_meta($id,'_wp_attachment_image_alt',$row['alt']);
    update_post_meta($id,'_hpr_demo_owner',hpr_demo_token());
    return $id;
}

function hpr_snapshot_terms($data) {
    foreach ($data['attributes'] as $attribute) {
        $slug=$attribute['attribute_name'];
        if (!wc_attribute_taxonomy_id_by_name($slug)) {
            $id=wc_create_attribute(array('name'=>$attribute['attribute_label'],'slug'=>$slug,'type'=>$attribute['attribute_type'],'order_by'=>$attribute['attribute_orderby'],'has_archives'=>(bool)$attribute['attribute_public']));
            if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
            hpr_recovery_record_created('attribute',$id);
        }
        $tax=wc_attribute_taxonomy_name($slug);
        if (!taxonomy_exists($tax)) register_taxonomy($tax,'product',array('hierarchical'=>false,'public'=>false));
    }
    $map=array(); $pending=$data['terms'];
    while ($pending) {
        $progress=false;
        foreach ($pending as $index=>$row) {
            if ($row['parent'] && !isset($map[$row['parent']])) continue;
            if (!taxonomy_exists($row['taxonomy'])) throw new RuntimeException('Missing taxonomy: '.$row['taxonomy']);
            $term=get_term_by('slug',$row['slug'],$row['taxonomy']);
            if ($term) $id=$term->term_id;
            else {
                $result=wp_insert_term($row['name'],$row['taxonomy'],array('slug'=>$row['slug'],'description'=>$row['description'],'parent'=>$map[$row['parent']]??0));
                if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
                $id=$result['term_id'];
                hpr_recovery_record_created('term',$id,array('taxonomy'=>$row['taxonomy']));
            }
            $map[$row['term_id']]=$id; unset($pending[$index]); $progress=true;
        }
        if (!$progress) throw new RuntimeException('Unable to resolve term parents.');
    }
    return $map;
}

/** Match variations within the matched parent using all attribute values. */
function hpr_snapshot_variation_attributes($meta) {
    $attributes=array();
    foreach ($meta as $key=>$values) {
        if (strpos($key,'attribute_')!==0) continue;
        $name=substr($key,10);
        if (strpos($name,'pa_')===0) $name=substr($name,3);
        $attributes[sanitize_title($name)]=sanitize_title((string)($values[0]??''));
    }
    ksort($attributes);
    return $attributes;
}
function hpr_snapshot_variation_match($row,$rows) {
    $parent=$rows[$row['post_parent']]??null;
    $parent_id=$parent?hpr_snapshot_match($parent,$rows):0;
    if (!$parent_id) return 0;
    $attributes=hpr_snapshot_variation_attributes($row['meta']);
    $matches=array();
    foreach (get_posts(array('post_parent'=>$parent_id,'post_type'=>'product_variation','post_status'=>array('publish','private','draft','pending','future'),'numberposts'=>-1,'fields'=>'ids','suppress_filters'=>true)) as $id) {
        $candidate=hpr_snapshot_variation_attributes(get_post_meta($id));
        // RT3 previously used a local 20mg attribute instead of Vial Weight.
        if ($parent['post_name']==='rt3' && $candidate===array('20mg'=>'20mg')) $candidate=array('vial-weight'=>'20mg');
        if ($attributes && $attributes===$candidate) $matches[]=(int)$id;
    }
    if (count($matches)>1) throw new RuntimeException('Ambiguous variation attributes: '.$row['post_title']);
    $id=$matches[0]??0;
    if (!empty($row['meta']['_sku'][0])) {
        $sku_id=(int)wc_get_product_id_by_sku($row['meta']['_sku'][0]);
        if ($sku_id && (get_post_type($sku_id)!=='product_variation' || (int)get_post_field('post_parent',$sku_id)!==$parent_id || ($id && $id!==$sku_id))) throw new RuntimeException('Variation SKU conflict: '.$row['post_title']);
        if ($sku_id) return $sku_id;
    }
    return $id;
}

/** Identify conflicts before writing anything to the destination. */
function hpr_snapshot_match($row,$rows) {
    if ($row['post_type']==='product_variation') return hpr_snapshot_variation_match($row,$rows);
    if (empty($row['post_name'])) {
        if ($row['post_type']!=='wp_navigation' || empty($row['post_title'])) return 0;
        $matches=get_posts(array('title'=>$row['post_title'],'post_type'=>'wp_navigation','post_status'=>'any','numberposts'=>1,'fields'=>'ids','suppress_filters'=>true));
        return $matches?(int)$matches[0]:0;
    }
    if ($row['post_type']==='page') {
        $path=$row['post_name']; $parent=$row['post_parent'];
        while ($parent && isset($rows[$parent])) { $path=$rows[$parent]['post_name'].'/'.$path; $parent=$rows[$parent]['post_parent']; }
        $post=get_page_by_path($path,OBJECT,'page');
        return $post && $post->post_status!=='trash' ? (int)$post->ID : 0;
    }
    $matches=get_posts(array('name'=>$row['post_name'],'post_type'=>$row['post_type'],'post_status'=>'any','numberposts'=>1,'fields'=>'ids','suppress_filters'=>true));
    $id=$matches?(int)$matches[0]:0;
    if (in_array($row['post_type'],array('product','product_variation'),true) && !empty($row['meta']['_sku'][0])) {
        $sku_id=(int)wc_get_product_id_by_sku($row['meta']['_sku'][0]);
        if ($sku_id && $id && $sku_id!==$id) throw new RuntimeException('Ambiguous slug and SKU conflict: '.$row['post_title']);
        if ($sku_id) {
            if (get_post_type($sku_id)!==$row['post_type']) throw new RuntimeException('SKU exists on a different product type: '.$row['post_title']);
            $id=$sku_id;
        }
    }
    return $id;
}
/** Only editorial pages explicitly selected by the operator may be updated in store mode. */
function hpr_snapshot_store_page($row) {
    return $row['post_type']==='page' && in_array($row['post_name'],array('coa','fda-disclaimer','faq','contact-us','scientific-educational-knowledge-base','peptide-science-fundamentals','research-compounds','analytical-testing-quality','laboratory-methods','research-integrity','scientific-terminology'),true);
}

function hpr_snapshot_store_media($data,$state) {
    $selected=array(); $documents=array();
    foreach ($data['posts'] as $row) {
        $action=$state['plan'][$row['ID']]['action']??'keep';
        if ($action==='keep') continue;
        if (in_array($action,array('images','images_coa'),true)) {
            foreach (array('_thumbnail_id','_product_image_gallery') as $key) foreach (explode(',',(string)($row['meta'][$key][0]??'')) as $id) if ($id) $selected[(int)$id]=true;
        }
        if (in_array($action,array('coa','images_coa'),true)) $documents[]=wp_json_encode($row['meta']['_hpr_coa_records']??array(),JSON_UNESCAPED_SLASHES);
        elseif ($action!=='images') $documents[]=wp_json_encode(array($row['post_content'],$row['meta']),JSON_UNESCAPED_SLASHES);
    }
    if (in_array('theme',$state['settings'],true)) $documents[]=wp_json_encode($data['mods'],JSON_UNESCAPED_SLASHES);
    $document=implode("\n",$documents);
    foreach ($data['media'] as $media) {
        $id=(int)$media['ID'];
        if (preg_match('/(?<![0-9])'.$id.'(?![0-9])/',$document) || strpos($document,$media['file'])!==false) $selected[$id]=true;
        foreach ($media['metadata']['sizes']??array() as $size) if (strpos($document,$size['file'])!==false) $selected[$id]=true;
    }
    return array_values(array_filter($data['media'],function($row) use($selected){return isset($selected[(int)$row['ID']]);}));
}
function hpr_snapshot_analysis($mode='full') {
    $data=hpr_snapshot_data(); $errors=array(); $warnings=array(); $plan=array(); $conflicts=array();
    if (is_multisite()) $errors[]='Multisite import is not supported.';
    if (!class_exists('WooCommerce') || !post_type_exists('um_form')) $errors[]='Activate WooCommerce and Ultimate Member.';
    if (!function_exists('hpr_recovery_journal') || !hpr_recovery_fallback() || !get_option('hpr_recovery_code_hash')) $errors[]='Install HPR Recovery, select a working backup theme and generate a recovery code in Tools в†’ HPR Recovery.';
    if ($mode==='store' && !function_exists('hpr_recovery_backup_post_meta')) $errors[]='Update HPR Recovery to version 1.2 or later for safe product-image rollback.';
    if (!class_exists('ZipArchive')) $errors[]='PHP ZIP extension is required.';
    elseif (!is_readable(get_theme_file_path('demo/snapshot/media.zip'))) $errors[]='Demo media archive is missing.';
    else {
        $zip=new ZipArchive();
        if ($zip->open(get_theme_file_path('demo/snapshot/media.zip'))!==true) $errors[]='Cannot open demo media archive.';
        else {
            $bytes=0; for($i=0;$i<$zip->numFiles;$i++) $bytes+=(int)$zip->statIndex($i)['size']; $zip->close();
            $uploads=wp_get_upload_dir(); $free=@disk_free_space($uploads['basedir']);
            if ($free!==false && $free<$bytes+64*1024*1024) $errors[]='Insufficient disk space for media and rollback records.';
            if (!is_writable($uploads['basedir'])) $errors[]='WordPress uploads directory is not writable.';
        }
    }
    if (version_compare(PHP_VERSION,'7.4','<') || version_compare(get_bloginfo('version'),'6.6','<')) $errors[]='WordPress 6.6 and PHP 7.4 or newer are required.';
    $memory=wp_convert_hr_to_bytes(ini_get('memory_limit')); if ($memory>0 && $memory<128*1024*1024) $warnings[]='PHP memory limit is below 128 MB.';
    $index=array_column($data['posts'],null,'ID'); $catalog_ids=array();
    if (!$errors) foreach ($data['posts'] as $row) {
        $source=(int)$row['ID'];
        $store=$mode==='store';
        $product_row=$row['post_type']==='product_variation'?($index[$row['post_parent']]??$row):$row;
        $excluded=$store && in_array($product_row['post_type'],array('product','product_variation'),true) && substr($product_row['post_name'],-13)==='-landing-demo';
        $id=$excluded?0:hpr_snapshot_match($row,$index);
        if ($id && in_array($row['post_type'],array('product','product_variation'),true)) {
            if (isset($catalog_ids[$id])) throw new RuntimeException('Multiple demo entries match the same catalog ID: '.$row['post_title']);
            $catalog_ids[$id]=true;
        }
        if ($store && !$excluded && !$id && in_array($row['post_type'],array('product','product_variation'),true)) $warnings[]='Unmatched catalog entry preserved/skipped: '.$row['post_title'];
        $eligible=hpr_snapshot_store_page($row);
        if ($store && $row['post_type']==='page' && $row['post_name']==='hpr-demo-home') {
            $id=get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0;
            $actions=$id?array('keep','update'):array('keep','create');
        } else $actions=$store ? ($eligible ? ($id?array('keep','update'):array('keep','create')) : ($id && in_array($row['post_type'],array('product','product_variation'),true) ? array('keep','images') : array('keep'))) : ($row['post_type']==='page' ? array('keep','update','copy') : array('keep','update'));
        if ($store && $id && $row['post_type']==='product' && !empty($row['meta']['_hpr_coa_records'][0]) && ($row['meta']['_hpr_coa_enabled'][0]??'')==='yes') $actions=array_merge($actions,array('coa','images_coa'));
        $plan[$source]=array('id'=>$id,'action'=>$store?'keep':($id?'keep':'create'));
        if ($id || ($store && in_array('create',$actions,true))) $conflicts[]=array('source'=>$source,'id'=>$id,'type'=>$row['post_type'],'title'=>$row['post_title'],'slug'=>$row['post_name'],'url'=>$id?get_permalink($id):home_url('/'),'copy'=>in_array('copy',$actions,true),'actions'=>$actions);
    }
    return array('errors'=>$errors,'warnings'=>$warnings,'conflicts'=>$conflicts,'plan'=>$plan,'fingerprint'=>hash('sha256',wp_json_encode(array($mode,$plan))),'total'=>count($data['posts']),'media'=>count($data['media']));
}
function hpr_snapshot_start($fingerprint,$choices,$settings,$mode='full') {
    $analysis=hpr_snapshot_analysis($mode);
    if ($analysis['errors']) throw new RuntimeException(implode(' ',$analysis['errors']));
    if (!hash_equals($analysis['fingerprint'],$fingerprint)) throw new RuntimeException('Site content changed since analysis. Analyze again.');
    $plan=$analysis['plan'];
    foreach ($analysis['conflicts'] as $conflict) {
        $id=$conflict['source']; $action=$choices[$id]??'keep';
        $allowed=$conflict['actions'];
        if (!in_array($action,$allowed,true)) throw new RuntimeException('Invalid conflict action.');
        $plan[$id]['action']=$action;
    }
    if ($mode==='store') foreach (hpr_snapshot_data()['posts'] as $row) {
        if ($plan[$row['ID']]['action']==='create' && !empty($row['post_parent']) && empty($plan[$row['post_parent']]['id']) && ($plan[$row['post_parent']]['action']??'')!=='create') throw new RuntimeException('Select the parent page before creating '.$row['post_title']);
    }
    // Never add or overwrite variations beneath a product the user elected to keep.
    if ($mode!=='store') foreach (hpr_snapshot_data()['posts'] as $row) if ($row['post_type']==='product_variation' && ($plan[$row['post_parent']]['action']??'')==='keep') $plan[$row['ID']]['action']='keep';
    $journal_id=hpr_recovery_journal_start();
    $journal=hpr_recovery_journal(); $journal['mode']=$mode; hpr_recovery_journal_save($journal);
    hpr_recovery_page_archive_start($journal_id);
    foreach (array('hpr_demo_token','hpr_demo_pages','hpr_demo_products','hpr_demo_media','hpr_demo_previous_front') as $option) hpr_recovery_backup_option($option);
    $state=array('run'=>$journal_id,'phase'=>'page_archive','index'=>0,'map'=>array(),'owned'=>array(),'terms'=>array(),'plan'=>$plan,'mode'=>$mode,'settings'=>array_values(array_intersect($mode==='store'?array('theme'):array('site','woocommerce','member','theme'),$settings)));
    update_option('hpr_snapshot_state',$state,false);
    return array('done'=>false,'message'=>'Recovery journal created. Backing up every existing page before import.');
}
function hpr_snapshot_apply_settings($data,$state) {
    $selected=$state['settings']; $map=$state['map'];
    foreach ($data['options'] as $key=>$value) {
        $group=strpos($key,'woocommerce_')===0?'woocommerce':'site';
        if (!in_array($group,$selected,true)) continue;
        if (preg_match('/(?:_page_id|^um_.*_id|^page_on_front|^page_for_posts|^wp_page_for_privacy_policy)$/',$key)) {
            if (($state['plan'][(int)$value]['action']??'')==='copy') continue;
            $value=hpr_snapshot_reference($value,$map);
        }
        hpr_recovery_backup_option($key); update_option($key,hpr_snapshot_urls($value,$data));
    }
    if (in_array('member',$selected,true)) {
        $um=json_decode(file_get_contents(get_theme_file_path('demo/snapshot/um.json')),true);
        if (is_array($um)) {
            hpr_recovery_backup_option('um_options'); $settings=get_option('um_options',array());
            foreach ($um['options'] as $key=>$value) {
                if (strpos($key,'core_')===0) { if (($state['plan'][(int)$value]['action']??'')==='copy') continue; $value=hpr_snapshot_reference($value,$map); }
                $settings[$key]=hpr_snapshot_urls($value,$data);
            }
            update_option('um_options',$settings);
            foreach (array('core_forms','core_directories') as $key) { hpr_recovery_backup_option('um_'.$key); update_option('um_'.$key,array_map(function($id) use($map){return hpr_snapshot_reference($id,$map);},$um[$key])); }
        }
    }
    if (in_array('theme',$selected,true)) {
        hpr_recovery_backup_option('theme_mods_'.get_stylesheet());
        foreach ($data['mods'] as $key=>$value) {
            if (($state['mode']??'full')==='store' && strpos($key,'hpr_')!==0) continue;
            if ($key==='custom_logo') $value=hpr_snapshot_reference($value,$map);
            elseif ($key==='nav_menu_locations') $value=array_map(function($id) use($state){return $state['terms'][$id]??0;},$value);
            set_theme_mod($key,hpr_snapshot_urls($value,$data));
        }
    }
    if (($state['mode']??'full')==='store') {
        foreach ($data['posts'] as $row) if ($row['post_name']==='hpr-demo-home' && ($state['plan'][$row['ID']]['action']??'keep')==='create') {
            hpr_recovery_backup_option('show_on_front'); hpr_recovery_backup_option('page_on_front');
            update_option('page_on_front',$map[$row['ID']]); update_option('show_on_front','page');
        }
        return;
    }
    foreach ($data['terms'] as $row) foreach ($row['meta'] as $key=>$value) {
        $id=$state['terms'][$row['term_id']];
        if (!isset(hpr_recovery_journal()['entries']['created:term:'.$id]) && !in_array('woocommerce',$selected,true)) continue;
        hpr_recovery_backup_term($id,$key);
        update_term_meta($id,$key,$key==='thumbnail_id'?hpr_snapshot_reference($value,$map):$value);
    }
}
function hpr_snapshot_run_batch() {
    $data=hpr_snapshot_data(); $state=get_option('hpr_snapshot_state',array()); $journal=hpr_recovery_journal();
    if (empty($state['run']) || ($journal['id']??'')!==$state['run']) throw new RuntimeException('Analyze and start a protected import first.');
    if ($state['phase']==='done') { if ($journal['status']==='importing') hpr_recovery_complete(); return array('done'=>true,'message'=>'Full demo already imported.'); }
    if ($journal['status']!=='importing') throw new RuntimeException('Import is no longer active.');
    if (!class_exists('WooCommerce') || !post_type_exists('um_form')) throw new RuntimeException('Activate WooCommerce and Ultimate Member.');
    $phase=$state['phase'];
    if ($phase!=='page_archive' && empty(get_option('hpr_recovery_pages_'.$state['run'],array())['complete'])) throw new RuntimeException('Mandatory page backup is incomplete. No content changes are permitted.');
    if ($phase==='page_archive') {
        $archive=hpr_recovery_page_archive_batch($state['run']);
        if ($archive['complete']) { $state['phase']='backup'; update_option('hpr_snapshot_state',$state,false); }
        return array('done'=>false,'message'=>'Mandatory original-page backup: '.$archive['index'].' / '.count($archive['ids']).'.');
    }
    if ($phase==='backup') {
        for ($n=0;$n<15 && $state['index']<count($data['posts']);$n++) {
            $row=$data['posts'][$state['index']]; $choice=$state['plan'][$row['ID']];
            if ($choice['action']==='update') hpr_recovery_backup_post($choice['id']);
            if (in_array($choice['action'],array('images','images_coa'),true)) foreach (array('_thumbnail_id','_product_image_gallery') as $key) hpr_recovery_backup_post_meta($choice['id'],$key);
            if (in_array($choice['action'],array('coa','images_coa'),true)) foreach (array('_hpr_coa_records','_hpr_coa_enabled') as $key) hpr_recovery_backup_post_meta($choice['id'],$key);
            $state['index']++; update_option('hpr_snapshot_state',$state,false);
        }
        if ($state['index']>=count($data['posts'])) {
            foreach ($data['options'] as $key=>$value) if (in_array(strpos($key,'woocommerce_')===0?'woocommerce':'site',$state['settings'],true)) hpr_recovery_backup_option($key);
            if (in_array('member',$state['settings'],true)) foreach(array('um_options','um_core_forms','um_core_directories') as $key) hpr_recovery_backup_option($key);
            if (in_array('theme',$state['settings'],true)) hpr_recovery_backup_option('theme_mods_'.get_stylesheet());
            $state['index']=0; $state['phase']=($state['mode']??'full')==='store'?'media':'terms'; update_option('hpr_snapshot_state',$state,false);
        }
        return array('done'=>false,'message'=>'Backing up existing records — '.$state['index'].' processed.');
    }
    if ($phase==='terms') {
        $state['terms']=hpr_snapshot_terms($data); $state['phase']='media'; update_option('hpr_snapshot_state',$state,false);
        return array('done'=>false,'message'=>'Catalog attributes and categories prepared.');
    }
    if ($phase==='settings') {
        hpr_snapshot_apply_settings($data,$state);
        if (($state['mode']??'full')!=='store') foreach ($data['posts'] as $row) if ($row['post_type']==='product' && ($state['plan'][$row['ID']]['action']??'keep')!=='keep') {
            $id=$state['map'][$row['ID']]; $product=wc_get_product($id);
            if ($product && $product->is_type('variable')) WC_Product_Variable::sync($id);
            if ($product) $product->save();
        }
        if (($state['mode']??'full')!=='store' && function_exists('wc_update_product_lookup_tables')) wc_update_product_lookup_tables();
        flush_rewrite_rules(false); wp_cache_flush();
        $state['phase']='done'; update_option('hpr_snapshot_state',$state,false); hpr_recovery_complete();
        return array('done'=>true,'message'=>'Full demo imported. Rollback is available in Tools в†’ HPR Recovery.');
    }
    $rows=$phase==='media'?(($state['mode']??'full')==='store'?hpr_snapshot_store_media($data,$state):$data['media']):$data['posts'];
    if ($phase==='media') { $archive=new ZipArchive(); if ($archive->open(get_theme_file_path('demo/snapshot/media.zip'))!==true) throw new RuntimeException('Cannot open demo media archive.'); }
    $limit=$phase==='media'?6:12;
    for ($n=0;$n<$limit && $state['index']<count($rows);$n++) {
        $row=$rows[$state['index']]; $old=$row['ID'];
        if ($phase==='media') {
            $id=hpr_snapshot_media($row,$archive); $state['map'][$old]=$id; $state['owned'][$old]=true;
            $media=get_option('hpr_demo_media',array()); $media['snapshot/'.$row['file']]=$id; update_option('hpr_demo_media',$media,false);
        } elseif ($phase==='posts') {
            $plan=$state['plan'][$old]; $action=$plan['action']; $id=$plan['id'];
            if ($id && !get_post($id)) throw new RuntimeException('A matched object was removed after analysis: '.$row['post_title']);
            if ($action==='create'||$action==='copy') {
                $parent=hpr_snapshot_reference($row['post_parent'],$state['map']);
                $slug=$action==='copy'?$row['post_name'].'-hpr-demo':$row['post_name'];
                $slug=wp_unique_post_slug($slug,0,'publish',$row['post_type'],$parent);
                $id=hpr_snapshot_find_created($row,$row['post_type']);
                if (!$id) $id=wp_insert_post(wp_slash(array('post_type'=>$row['post_type'],'post_name'=>$slug,'post_title'=>$row['post_title'],'post_parent'=>$parent,'post_status'=>'draft','meta_input'=>array('_hpr_import_run'=>$state['run'],'_hpr_import_source_id'=>$old))),true);
                if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
                hpr_recovery_record_created('post',$id); update_post_meta($id,'_hpr_demo_owner',hpr_demo_token()); $state['owned'][$old]=true;
            }
            $state['map'][$old]=$id;
        } elseif ($phase==='finish') {
            $id=$state['map'][$old]; $map=$state['map']; $action=$state['plan'][$old]['action'];
            foreach ($state['plan'] as $source=>$choice) if ($choice['action']==='copy') $map[$source]=$choice['id'];
            if ($action==='keep') { $state['index']++; update_option('hpr_snapshot_state',$state,false); continue; }
            if (in_array($action,array('images','coa','images_coa'),true)) {
                if (!$id || get_post_type($id)!==$row['post_type']) throw new RuntimeException('Product image destination changed.');
                if ($row['post_type']==='product_variation' && (int)get_post_field('post_parent',$id)!==hpr_snapshot_reference($row['post_parent'],$map)) throw new RuntimeException('Variation belongs to a different product.');
                if ($action!=='coa') foreach (array('_thumbnail_id','_product_image_gallery') as $key) {
                    if (empty($row['meta'][$key][0])) continue;
                    $value=$row['meta'][$key][0];
                    $value=$key==='_thumbnail_id'?hpr_snapshot_reference($value,$map):implode(',',array_filter(array_map(function($item) use($map){return hpr_snapshot_reference($item,$map);},explode(',',$value))));
                    if ($value) update_post_meta($id,$key,$value);
                }
                if ($action!=='images') {
                    if ($row['post_type']!=='product' || empty($row['meta']['_hpr_coa_records'][0]) || ($row['meta']['_hpr_coa_enabled'][0]??'')!=='yes') throw new RuntimeException('No verified COA data for this product.');
                    update_post_meta($id,'_hpr_coa_records',wp_slash(hpr_snapshot_urls($row['meta']['_hpr_coa_records'][0],$data)));
                    update_post_meta($id,'_hpr_coa_enabled','yes');
                }
                wc_delete_product_transients($id);
                $state['index']++; update_option('hpr_snapshot_state',$state,false); continue;
            }
            if ($action==='update') {
                if ($row['post_type']==='product_variation' && (int)get_post_field('post_parent',$id)!==hpr_snapshot_reference($row['post_parent'],$map)) throw new RuntimeException('Variation belongs to a different product: '.$row['post_title']);
                hpr_recovery_backup_post($id);
            }
            $fields=array_intersect_key($row,array_flip(array('post_title','post_status','post_content','post_excerpt','menu_order','comment_status','ping_status')));
            $fields['ID']=$id;
            // Updating a page keeps its URL, ID, parent and existing publication status.
            if ($action==='update' && $row['post_type']==='page') unset($fields['post_status']);
            if (($state['mode']??'full')==='store' && $action==='update') $fields=array_intersect_key($fields,array_flip(array('ID','post_content')));
            if ($action!=='update') $fields['post_parent']=hpr_snapshot_reference($row['post_parent'],$map);
            if ($action==='copy') $fields['post_status']='draft';
            $fields['post_content']=hpr_snapshot_content($row['post_content'],$data,$map);
            if (($state['mode']??'full')!=='store' || $action!=='update') $fields['post_excerpt']=hpr_snapshot_urls($row['post_excerpt'],$data);
            $result=wp_update_post(wp_slash($fields),true); if(is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            foreach ($row['meta'] as $key=>$values) {
                if (($state['mode']??'full')==='store' && strpos($key,'_hpr_')!==0 && $key!=='_thumbnail_id') continue;
                delete_post_meta($id,$key);
                foreach ($values as $value) {
                    $value=hpr_snapshot_urls($value,$data);
                    if (in_array($key,array('_thumbnail_id','_hpr_heading_image','_menu_item_object_id','_menu_item_menu_item_parent'),true)) $value=hpr_snapshot_reference($value,$map);
                    if ($key==='_product_image_gallery') $value=implode(',',array_filter(array_map(function($item) use($map){return hpr_snapshot_reference($item,$map);},explode(',',$value))));
                    if (in_array($key,array('_upsell_ids','_crosssell_ids'),true)) $value=array_values(array_filter(array_map(function($item) use($map){return hpr_snapshot_reference($item,$map);},(array)$value)));
                    add_post_meta($id,$key,wp_slash($value));
                }
            }
            if (($state['mode']??'full')!=='store') foreach ($row['terms'] as $tax=>$ids) {
                $result=wp_set_object_terms($id,array_values(array_filter(array_map(function($item) use($state){return $state['terms'][$item]??0;},$ids))),$tax);
                if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            }
            if ($row['post_type']==='product' && function_exists('wc_delete_product_transients')) wc_delete_product_transients($id);
            if (!empty($state['owned'][$old]) && in_array($row['post_type'],array('page','product'),true)) {
                $option=$row['post_type']==='page'?'hpr_demo_pages':'hpr_demo_products'; $items=get_option($option,array()); $items[get_post_field('post_name',$id)]=$id; update_option($option,$items,false);
            }
        }
        $state['index']++; update_option('hpr_snapshot_state',$state,false);
    }
    if ($state['index']>=count($rows)) { $state['index']=0; $state['phase']=array('media'=>'posts','posts'=>'finish','finish'=>'settings')[$phase]; update_option('hpr_snapshot_state',$state,false); }
    return array('done'=>false,'message'=>ucfirst($state['phase']).' вЂ” '.$state['index'].' records processed.');
}
add_action('wp_ajax_hpr_snapshot_analyze',function(){
    if(!current_user_can('manage_options'))wp_send_json_error('Permission denied.',403);
    check_ajax_referer('hpr_snapshot_import','nonce');
    try { $result=hpr_snapshot_analysis(($_POST['mode']??'')==='store'?'store':'full'); unset($result['plan']); wp_send_json_success($result); } catch(Throwable $e){wp_send_json_error($e->getMessage(),500);}
});
add_action('wp_ajax_hpr_snapshot_import',function(){
    if(!current_user_can('manage_options'))wp_send_json_error('Permission denied.',403);
    check_ajax_referer('hpr_snapshot_import','nonce');
    if(!function_exists('hpr_recovery_lock'))wp_send_json_error('HPR Recovery must be active.',400);
    $locked=false;
    try {
        hpr_recovery_lock(); $locked=true; $GLOBALS['hpr_snapshot_active_request']=true; update_option('hpr_recovery_import_probe',time(),false);
        if (!empty($_POST['start'])) {
            $choices=json_decode(wp_unslash($_POST['choices']??'{}'),true); $settings=json_decode(wp_unslash($_POST['settings']??'[]'),true);
            if (!is_array($choices)||!is_array($settings)) throw new RuntimeException('Invalid import plan.');
            $result=hpr_snapshot_start(sanitize_text_field(wp_unslash($_POST['fingerprint']??'')),$choices,$settings,($_POST['mode']??'')==='store'?'store':'full');
        } else $result=hpr_snapshot_run_batch();
    } catch(Throwable $e) {if($locked){delete_option('hpr_recovery_import_probe');hpr_recovery_unlock();}wp_send_json_error($e->getMessage(),500);}
    if($locked){delete_option('hpr_recovery_import_probe');hpr_recovery_unlock();}wp_send_json_success($result);
});
