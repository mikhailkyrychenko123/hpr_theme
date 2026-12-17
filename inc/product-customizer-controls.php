<?php
defined( 'ABSPATH' ) || exit;

class HPR_Product_Shared_Tabs_Customize_Control extends WP_Customize_Control {
    public $type = 'hpr_product_shared_tabs';

    public function render_content() {
        $tabs = $this->value();
        if ( is_string( $tabs ) ) $tabs = json_decode( $tabs, true );
        $tabs = is_array( $tabs ) ? array_values( $tabs ) : array();
        ?>
        <span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
        <?php if ( $this->description ) : ?><span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span><?php endif; ?>
        <div class="hpr-shared-tabs-control">
            <input type="hidden" class="hpr-shared-tabs-value" <?php $this->link(); ?> value="<?php echo esc_attr( wp_json_encode( $tabs ) ); ?>">
            <div class="hpr-shared-tabs-list">
                <?php foreach ( $tabs as $index => $tab ) $this->render_tab( $index, $tab ); ?>
            </div>
            <button type="button" class="button hpr-add-shared-tab">+ Add shared tab</button>
            <p class="description">Shared custom tabs appear on every product. COA has shared content above and can also be overridden per product.</p>
            <template class="hpr-shared-tab-template">
                <?php $this->render_tab( '__INDEX__', array( 'enabled' => true, 'title' => '', 'content' => '' ), true ); ?>
            </template>
        </div>
        <?php
    }

    private function render_tab( $index, $tab, $template = false ) {
        $id = 'hpr-shared-tab-content-' . ( is_numeric( $index ) ? (int) $index : '__INDEX__' );
        ?>
        <div class="hpr-shared-tab-row" style="border:1px solid #dcdcde;border-radius:8px;padding:12px;margin:12px 0;background:#fff">
            <p><label><input type="checkbox" class="hpr-shared-tab-enabled" <?php checked( ! empty( $tab['enabled'] ) ); ?>> Show this tab on product pages</label></p>
            <p><label><strong>Tab title</strong><br><input type="text" class="widefat hpr-shared-tab-title" value="<?php echo esc_attr( $tab['title'] ?? '' ); ?>"></label></p>
            <div><strong>Tab content</strong><?php wp_editor( $tab['content'] ?? '', $id, array( 'textarea_name' => $id, 'textarea_rows' => 7, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true, 'tinymce' => array( 'toolbar1' => 'formatselect,bold,italic,bullist,numlist,link,unlink,undo,redo', 'toolbar2' => 'alignleft,aligncenter,alignright,outdent,indent,forecolor,removeformat,charmap,fontsizeselect', 'browser_spellcheck' => false, 'gecko_spellcheck' => false, 'content_style' => 'html,body{background:#fff!important;color:#222!important}body{font-family:Arial,sans-serif;font-size:14px;}' ) ) ); ?></div>
            <p><button type="button" class="button-link-delete hpr-remove-shared-tab">Remove shared tab</button></p>
        </div>
        <?php
    }
}

class HPR_Product_Rich_Text_Customize_Control extends WP_Customize_Control {
    public $type = 'hpr_product_rich_text';

    public function render_content() {
        ?>
        <div class="hpr-customizer-rich-text-control">
            <span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
            <?php if ( $this->description ) : ?><span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span><?php endif; ?>
            <?php wp_editor( $this->value(), $this->id, array( 'textarea_name' => $this->id, 'textarea_rows' => 8, 'media_buttons' => true, 'teeny' => false, 'quicktags' => true, 'tinymce' => array( 'toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo', 'toolbar2' => 'alignleft,aligncenter,alignright,outdent,indent,forecolor,removeformat,charmap,fontsizeselect', 'browser_spellcheck' => false, 'gecko_spellcheck' => false, 'content_style' => 'html,body{background:#fff!important;color:#222!important}body{font-family:Arial,sans-serif;font-size:14px;}' ) ) ); ?>
        </div>
        <?php
    }
}
