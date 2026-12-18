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
    return str_replace(array($data['uploads'], $data['source']), array($uploads['baseurl'].'/hpr-demo', home_url()), $value);
}

function hpr_snapshot_reference($id, $map) {
    return $map[(int)$id] ?? 0;
}

function hpr_snapshot_block_ids($value, $map, $key = '') {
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

function hpr_snapshot_media($row, $archive) {
    $uploads=wp_get_upload_dir();
    $root=$uploads['basedir'].'/hpr-demo/';
    $path=$row['file'];
    $files=array($path);
    foreach ($row['metadata']['sizes']??array() as $size) $files[]=dirname($path).'/'.$size['file'];
    foreach (array_unique($files) as $file) {
        if (strpos($file,'..')!==false || $archive->locateName($file) === false) throw new RuntimeException('Missing demo media: '.$file);
        $target=$root.$file;
        if (!wp_mkdir_p(dirname($target)) || !copy('zip://'.get_theme_file_path('demo/snapshot/media.zip').'#'.$file,$target)) throw new RuntimeException('Cannot copy demo media: '.$file);
    }
    $id=wp_insert_attachment(wp_slash(array('post_title'=>$row['post_title'],'post_name'=>$row['post_name'],'post_mime_type'=>$row['post_mime_type'],'post_excerpt'=>$row['post_excerpt'],'post_content'=>$row['post_content'],'post_status'=>'inherit')),$root.$path,0,true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    update_attached_file($id,$root.$path);
    if (is_array($row['metadata'])) {
        $metadata=$row['metadata']; $metadata['file']='hpr-demo/'.$path;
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
            }
            $map[$row['term_id']]=$id; unset($pending[$index]); $progress=true;
        }
        if (!$progress) throw new RuntimeException('Unable to resolve term parents.');
    }
    return $map;
}

function hpr_snapshot_run_batch() {
    $data=hpr_snapshot_data();
    if (!class_exists('WooCommerce') || !post_type_exists('um_form')) throw new RuntimeException('Activate WooCommerce and Ultimate Member before importing the full demo.');
    $state=get_option('hpr_snapshot_state',array());
    if (empty($state)) $state=array('phase'=>'media','index'=>0,'map'=>array(),'owned'=>array(),'terms'=>hpr_snapshot_terms($data));
    if ($state['phase']==='done') return array('done'=>true,'message'=>'Full demo already imported.');
    $phase=$state['phase']; $rows=$phase==='media'?$data['media']:$data['posts'];
    if ($phase==='media') { $archive=new ZipArchive(); if ($archive->open(get_theme_file_path('demo/snapshot/media.zip')) !== true) throw new RuntimeException('Cannot open demo media archive.'); }
    $limit=$phase==='media'?6:15;
    for ($n=0;$n<$limit && $state['index']<count($rows);$n++) {
        $row=$rows[$state['index']]; $old=$row['ID'];
        if ($phase==='media') {
            $id=hpr_snapshot_media($row,$archive); $state['map'][$old]=$id; $state['owned'][$old]=true;
            $media=get_option('hpr_demo_media',array()); $media['snapshot/'.$row['file']]=$id; update_option('hpr_demo_media',$media,false);
        } elseif ($phase==='posts') {
            // Existing objects are intentionally reused only on a fresh/default site.
            $existing=empty($row['post_name']) ? array() : get_posts(array('name'=>$row['post_name'],'post_type'=>$row['post_type'],'post_status'=>'any','numberposts'=>1,'fields'=>'ids','suppress_filters'=>true));
            $id=$existing ? (int)$existing[0] : 0;
            if (!$id) {
                $id=wp_insert_post(wp_slash(array('post_type'=>$row['post_type'],'post_name'=>$row['post_name'],'post_title'=>$row['post_title'],'post_status'=>'draft')),true);
                if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
                update_post_meta($id,'_hpr_demo_owner',hpr_demo_token()); $state['owned'][$old]=true;
            } else {
                // Full snapshot is explicitly intended for clean installations; replace default objects with matching slugs.
                $state['owned'][$old]=true;
            }
            $state['map'][$old]=$id;
        } elseif ($phase==='finish') {
            $id=$state['map'][$old]; $map=$state['map'];
            $fields=array_intersect_key($row,array_flip(array('post_title','post_name','post_status','post_content','post_excerpt','menu_order','comment_status','ping_status')));
            $fields['ID']=$id; $fields['post_parent']=hpr_snapshot_reference($row['post_parent'],$map);
            $fields['post_content']=hpr_snapshot_content($row['post_content'],$data,$map);
            $fields['post_excerpt']=hpr_snapshot_urls($row['post_excerpt'],$data);
            $result=wp_update_post(wp_slash($fields),true); if(is_wp_error($result)) throw new RuntimeException($result->get_error_message());
            foreach ($row['meta'] as $key=>$values) {
                delete_post_meta($id,$key);
                foreach ($values as $value) {
                    $value=hpr_snapshot_urls($value,$data);
                    if (in_array($key,array('_thumbnail_id','_hpr_heading_image','_menu_item_object_id','_menu_item_menu_item_parent'),true)) $value=hpr_snapshot_reference($value,$map);
                    if ($key==='_product_image_gallery') $value=implode(',',array_filter(array_map(function($item) use ($map){return hpr_snapshot_reference($item,$map);},explode(',',$value))));
                    if (in_array($key,array('_upsell_ids','_crosssell_ids'),true)) $value=array_values(array_filter(array_map(function($item) use ($map){return hpr_snapshot_reference($item,$map);},(array)$value)));
                    add_post_meta($id,$key,wp_slash($value));
                }
            }
            foreach ($row['terms'] as $tax=>$ids) wp_set_object_terms($id,array_values(array_filter(array_map(function($item) use ($state){return $state['terms'][$item]??0;},$ids))),$tax);
            if ($row['post_type']==='product' && function_exists('wc_delete_product_transients')) wc_delete_product_transients($id);
            if (get_post_meta($id,'_hpr_demo_owner',true)===hpr_demo_token() && in_array($row['post_type'],array('page','product'),true)) {
                $option=$row['post_type']==='page'?'hpr_demo_pages':'hpr_demo_products'; $items=get_option($option,array()); $items[$row['post_name']]=$id; update_option($option,$items,false);
            }
        }
        $state['index']++; update_option('hpr_snapshot_state',$state,false);
    }
    if ($state['index']>=count($rows)) {
        $state['index']=0;
        $state['phase']=array('media'=>'posts','posts'=>'finish','finish'=>'done')[$phase];
        if ($state['phase']==='done') {
            foreach ($data['options'] as $key=>$value) {
                if (preg_match('/(?:_page_id|^um_.*_id|^page_on_front|^page_for_posts|^wp_page_for_privacy_policy)$/',$key)) $value=hpr_snapshot_reference($value,$state['map']);
                update_option($key,hpr_snapshot_urls($value,$data));
            }
            $um=json_decode(file_get_contents(get_theme_file_path('demo/snapshot/um.json')),true);
            if (is_array($um)) {
                $settings=get_option('um_options',array());
                foreach ($um['options'] as $key=>$value) {
                    if (strpos($key,'core_')===0) $value=hpr_snapshot_reference($value,$state['map']);
                    $settings[$key]=hpr_snapshot_urls($value,$data);
                }
                update_option('um_options',$settings);
                foreach (array('core_forms','core_directories') as $key) update_option('um_'.$key,array_map(function($id) use ($state){return hpr_snapshot_reference($id,$state['map']);},$um[$key]));
            }
            foreach ($data['mods'] as $key=>$value) {
                if ($key==='custom_logo') $value=hpr_snapshot_reference($value,$state['map']);
                elseif ($key==='nav_menu_locations') $value=array_map(function($id) use ($state){return $state['terms'][$id]??0;},$value);
                set_theme_mod($key,hpr_snapshot_urls($value,$data));
            }
            foreach ($data['terms'] as $row) foreach ($row['meta'] as $key=>$value) update_term_meta($state['terms'][$row['term_id']],$key,$key==='thumbnail_id'?hpr_snapshot_reference($value,$state['map']):$value);
            foreach ($data['posts'] as $row) if ($row['post_type']==='product') { $id=$state['map'][$row['ID']]; $product=wc_get_product($id); if($product && $product->is_type('variable')) WC_Product_Variable::sync($id); if($product) $product->save(); }
            if (function_exists('wc_update_product_lookup_tables')) wc_update_product_lookup_tables();
            flush_rewrite_rules(false); wp_cache_flush();
        }
        update_option('hpr_snapshot_state',$state,false);
    }
    return array('done'=>$state['phase']==='done','message'=>$state['phase']==='done'?'Full demo imported successfully.':ucfirst($state['phase']).' — '.$state['index'].' records processed.');
}

add_action('wp_ajax_hpr_snapshot_import',function(){
    if (!current_user_can('manage_options')) wp_send_json_error('Permission denied.',403);
    check_ajax_referer('hpr_snapshot_import','nonce');
    try { wp_send_json_success(hpr_snapshot_run_batch()); } catch(Throwable $e) { wp_send_json_error($e->getMessage(),500); }
});
