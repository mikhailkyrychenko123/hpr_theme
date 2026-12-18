<?php
// Run with wp eval-file from the source WordPress installation.
$types = array('page','post','product','product_variation','wp_block','wp_template','wp_template_part','wp_navigation','wp_global_styles','custom_css','um_form','um_directory','nav_menu_item');
$posts = get_posts(array('post_type'=>$types,'post_status'=>array('publish','draft','private'),'numberposts'=>-1,'orderby'=>'ID','order'=>'ASC','suppress_filters'=>true));
$meta_keys = array('_thumbnail_id','_wp_page_template','_regular_price','_sale_price','_price','_sku','_stock','_stock_status','_manage_stock','_backorders','_sold_individually','_virtual','_downloadable','_download_limit','_download_expiry','_tax_status','_tax_class','_product_attributes','_default_attributes','_product_image_gallery','_variation_description','_product_version','_weight','_length','_width','_height','_purchase_note','_upsell_ids','_crosssell_ids','_sale_price_dates_from','_sale_price_dates_to','_um_core','_um_custom_fields','_um_mode','_um_login_use_custom_settings','_um_profile_use_custom_settings','_um_register_use_custom_settings','um_content_restriction');
$records = array(); $terms = array(); $media_ids = array();
foreach ($posts as $p) {
    if ($p->post_type === 'private' || $p->post_status === 'private') continue;
    $row = array_intersect_key((array)$p,array_flip(array('ID','post_type','post_status','post_title','post_name','post_content','post_excerpt','post_parent','menu_order','comment_status','ping_status')));
    $row['meta'] = array(); $row['terms'] = array();
    foreach (get_post_meta($p->ID) as $key=>$values) {
        if (!in_array($key,$meta_keys,true) && !preg_match('/^(attribute_|_hpr_(heading_|coa_|fda_disclaimer_|product_custom_tabs|catalog_badge)|_menu_item_)/',$key)) continue;
        $row['meta'][$key] = array_map('maybe_unserialize',$values);
        if (in_array($key,array('_thumbnail_id','_hpr_heading_image','_product_image_gallery'),true)) foreach ($values as $value) foreach (explode(',',$value) as $id) $media_ids[(int)$id] = true;
    }
    foreach (get_object_taxonomies($p->post_type) as $tax) {
        if (!in_array($tax,array('category','post_tag','product_cat','product_tag','product_type','product_visibility','product_shipping_class','wp_theme','wp_template_part_area','nav_menu'),true) && strpos($tax,'pa_')!==0) continue;
        foreach (wp_get_object_terms($p->ID,$tax) as $term) { if (!($term instanceof WP_Term)) continue; $row['terms'][$tax][]=$term->term_id; $terms[$term->term_id]=$term; }
    }
    $records[]=$row;
}
foreach (array_values($terms) as $term) { $parent=$term->parent; while ($parent && !isset($terms[$parent])) { $t=get_term($parent,$term->taxonomy); if (!$t || is_wp_error($t)) break; $terms[$parent]=$t; $parent=$t->parent; } }
$options=array();
$names=array('blogname','blogdescription','show_on_front','page_on_front','page_for_posts','wp_page_for_privacy_policy','permalink_structure','woocommerce_shop_page_id','woocommerce_cart_page_id','woocommerce_checkout_page_id','woocommerce_myaccount_page_id','woocommerce_terms_page_id','woocommerce_refund_returns_page_id','woocommerce_currency','woocommerce_currency_pos','woocommerce_price_num_decimals','woocommerce_price_decimal_sep','woocommerce_price_thousand_sep','woocommerce_weight_unit','woocommerce_dimension_unit','woocommerce_permalinks','woocommerce_enable_guest_checkout','woocommerce_enable_myaccount_registration','woocommerce_enable_signup_and_login_from_checkout','woocommerce_enable_checkout_login_reminder','woocommerce_enable_reviews','woocommerce_enable_coupons','woocommerce_hide_out_of_stock_items','woocommerce_single_image_width','woocommerce_thumbnail_image_width','woocommerce_manage_stock','woocommerce_checkout_privacy_policy_text','woocommerce_registration_privacy_policy_text');
foreach ($names as $name) { $value=get_option($name,null); if ($value!==null) $options[$name]=$value; }
foreach (array('account','user','login','register','logout','members','password-reset') as $name) { $key='um_'.$name.'_id'; $value=get_option($key,null); if ($value!==null) $options[$key]=$value; }
$mods=array_filter(get_theme_mods() ?: array(),function($key){return strpos($key,'hpr_')===0 || in_array($key,array('custom_logo','nav_menu_locations'),true);},ARRAY_FILTER_USE_KEY);
if (!empty($mods['custom_logo'])) $media_ids[(int)$mods['custom_logo']]=true;
$haystack=wp_json_encode(array($records,$mods,$options),JSON_UNESCAPED_SLASHES);
$media=array(); $files=array(); $uploads=wp_get_upload_dir();
foreach (get_posts(array('post_type'=>'attachment','post_status'=>'inherit','numberposts'=>-1)) as $p) {
    $path=get_post_meta($p->ID,'_wp_attached_file',true);
    if (!$path || !preg_match('/\.(png|jpe?g|webp|gif|avif|pdf)$/i',$path) || strpos($path,'..')!==false) continue;
    $metadata=wp_get_attachment_metadata($p->ID);
    $linked=isset($media_ids[$p->ID]) || strpos($haystack,$path)!==false || preg_match('/(?:"(?:id|imageId|mediaId|logoId|ref)"\s*:\s*|wp-image-|attachment_software_)'.(int)$p->ID.'\b/',$haystack);
    if (!$linked && is_array($metadata)) foreach ($metadata['sizes']??array() as $size) if (!empty($size['file']) && strpos($haystack,$size['file'])!==false) {$linked=true;break;}
    if (!$linked || !is_file($uploads['basedir'].'/'.$path)) continue;
    $media[]=array('ID'=>$p->ID,'post_title'=>$p->post_title,'post_name'=>$p->post_name,'post_mime_type'=>$p->post_mime_type,'post_excerpt'=>$p->post_excerpt,'post_content'=>$p->post_content,'file'=>$path,'metadata'=>$metadata,'alt'=>get_post_meta($p->ID,'_wp_attachment_image_alt',true));
    $files[$path]=true;
    foreach (($metadata['sizes']??array()) as $size) if (!empty($size['file'])) { $file=dirname($path).'/'.$size['file']; if(is_file($uploads['basedir'].'/'.$file)) $files[$file]=true; }
}
$attributes= function_exists('wc_get_attribute_taxonomies') ? array_values(wc_get_attribute_taxonomies()) : array();
foreach ($terms as $id=>$term) { $row=(array)$term; $row['meta']=array(); foreach (array('thumbnail_id','order','display_type') as $key) { $v=get_term_meta($id,$key,true); if ($v!=='') $row['meta'][$key]=$v; } $terms[$id]=$row; }
$bundle='/tmp/hpr-demo-snapshot'; if(!is_dir($bundle)) mkdir($bundle,0700);
file_put_contents($bundle.'/snapshot.json',wp_json_encode(array('version'=>1,'source'=>home_url(),'uploads'=>$uploads['baseurl'],'theme'=>get_stylesheet(),'posts'=>$records,'media'=>$media,'terms'=>array_values($terms),'attributes'=>$attributes,'options'=>$options,'mods'=>$mods),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
file_put_contents($bundle.'/files.txt',implode("\n",array_keys($files))."\n");
echo 'Posts: '.count($records).', media: '.count($media).', files: '.count($files)."\n";
