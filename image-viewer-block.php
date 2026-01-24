<?php
if (! class_exists('bpivbBlock')) {
    class bpivbBlock{
      public function __construct(){
          add_action('enqueue_block_assets', [$this, 'enqueueBlockAssets']);
          add_action('init', [$this, 'onInit']);
          add_action('enqueue_block_editor_assets', [$this, 'bpivbEnqueueBlockEditorAssets']);
          add_action('enqueue_block_assets', [$this, "bpivbFrontendScript"]);
          add_action('rest_api_init', function() {
              register_rest_route('bpivb/v1', '/image-proxy',
              [
                  'methods' => 'GET',
                  'callback' => function($data) {
                      $url = $data->get_param('url');

                      if (!$url) return new WP_Error('no_url', 'No URL provided', ['status' => 400]);

                      $response = wp_remote_get($url);
                      if (is_wp_error($response)) return new WP_Error('fetch_failed', 'Failed to fetch image', ['status' => 500]);

                      $body = wp_remote_retrieve_body($response);
                      $type = wp_remote_retrieve_header($response, 'content-type');

                      header('Content-Type: ' . $type);
                      echo $body;
                      exit;
                  }
              ]);
          });

      }

      public function enqueueBlockAssets(){
          wp_register_style('magnify', BPIVB_ASSETS_DIR . 'css/magnify.css', [], BPIVB_PLUGIN_VERSION);
          wp_register_script('panzoom', BPIVB_ASSETS_DIR . 'js/panzoom.min.js', ['jquery'], BPIVB_PLUGIN_VERSION);
          wp_register_script('magnify', BPIVB_ASSETS_DIR . 'js/magnify.js', ['jquery'], BPIVB_PLUGIN_VERSION);
          wp_register_script('three', BPIVB_ASSETS_DIR . 'js/three.min.js', [], BPIVB_PLUGIN_VERSION);
          wp_register_script('panoramajs', BPIVB_ASSETS_DIR . 'js/panorama.min.js', ["three","jquery"], BPIVB_PLUGIN_VERSION);
      }

      public function onInit(){
        register_block_type( __DIR__ . '/build' );
      }

      //edit.js aer moddhe bpivbIsPremium  ta niye jasci / bpivb-image-viewer-directory  ta block.json aer name ta akne Frontend Script a bcbIsPremium  jabe
      public function bpivbEnqueueBlockEditorAssets(){
        wp_add_inline_script('bpivb-image-viewer-directory-editor-script', 'const bpivbPipecheck =  ' . wp_json_encode(bpivbIsPremium()) . ';', 'before');
      }
      public function bpivbFrontendScript(){
         wp_add_inline_script('bpivb-image-viewer-directory-view-script', 'const bpivbPipecheck =  ' . wp_json_encode(bpivbIsPremium()) . ';', 'before');
      }
    }
    new bpivbBlock();
}