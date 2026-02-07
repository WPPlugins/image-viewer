<?php
if (! defined('ABSPATH')) {
    exit;
}
if (! class_exists('bpivbBlock')) {
    class bpivbBlock
    {
        public function __construct()
        {
            add_action('enqueue_block_assets', [$this, 'enqueueBlockAssets']);
            add_action('init', [$this, 'onInit']);
            add_action('enqueue_block_editor_assets', [$this, 'bpivbEnqueueBlockEditorAssets']);
            add_action('enqueue_block_assets', [$this, "bpivbFrontendScript"]);
            add_action('rest_api_init', function () {
                register_rest_route('bpivb/v1', '/image-proxy', [
                    'methods'  => 'GET',

                    //Permission check (prevents public abuse)
                    'permission_callback' => function () {
                        return current_user_can('upload_files');
                    },

                    //Strict URL validation before callback runs
                    'args' => [
                        'url' => [
                            'required' => true,
                            'sanitize_callback' => 'esc_url_raw',
                            'validate_callback' => function ($param) {

                                // Must be a valid URL
                                if (!wp_http_validate_url($param)) {
                                    return false;
                                }

                                // Allow only http / https
                                $scheme = wp_parse_url($param, PHP_URL_SCHEME);
                                if (!in_array($scheme, ['http', 'https'], true)) {
                                    return false;
                                }

                                return true;
                            },
                        ],
                    ],

                    'callback' => function ($data) {
                        $url = $data->get_param('url');

                        if (!$url) {
                            return new WP_Error('no_url', 'No URL provided', ['status' => 400]);
                        }

                        $response = wp_remote_get($url);

                        if (is_wp_error($response)) {
                            return new WP_Error('fetch_failed', 'Failed to fetch image', ['status' => 500]);
                        }

                        $body = wp_remote_retrieve_body($response);
                        $type = wp_remote_retrieve_header($response, 'content-type');

                        header('Content-Type: ' . $type);
                        echo $body;
                        exit;
                    },
                ]);
            });

        }

        public function enqueueBlockAssets()
        {
            wp_register_style('magnify', BPIVB_ASSETS_DIR . 'css/magnify.css', [], BPIVB_PLUGIN_VERSION);
            wp_register_script('panzoom', BPIVB_ASSETS_DIR . 'js/panzoom.min.js', ['jquery'], BPIVB_PLUGIN_VERSION);
            wp_register_script('magnify', BPIVB_ASSETS_DIR . 'js/magnify.js', ['jquery'], BPIVB_PLUGIN_VERSION);
            wp_register_script('three', BPIVB_ASSETS_DIR . 'js/three.min.js', [], BPIVB_PLUGIN_VERSION);
            wp_register_script('panoramajs', BPIVB_ASSETS_DIR . 'js/panorama.min.js',
            ["three", "jquery"], BPIVB_PLUGIN_VERSION);
        }

        public function onInit()
        {
            register_block_type(__DIR__ . '/build');
        }

        //edit.js aer moddhe bpivbIsPremium  ta niye jasci
        // / bpivb-image-viewer-directory  ta block.json aer name ta akne Frontend Script a bcbIsPremium  jabe

        public function bpivbEnqueueBlockEditorAssets()
        {
            wp_add_inline_script('bpivb-image-viewer-directory-editor-script',
            'const bpivbPipecheck =  ' . wp_json_encode(bpivbIsPremium()) . ';', 'before');

            wp_localize_script(
                'bpivb-image-viewer-directory-editor-script',
                'BPIVB_REST',
                [
                    'root'  => esc_url_raw(rest_url()),
                    'nonce' => wp_create_nonce('wp_rest'),
                ]
            );

        }

        public function bpivbFrontendScript()
        {
            $data = [
                'isPremium' => function_exists('ctrbIsPremium') ? ctrbIsPremium() : false,
                'hasPro' => defined('CTRB_HAS_PRO') ? CTRB_HAS_PRO : false,
                'version' => defined('CTRB_VERSION') ? CTRB_VERSION : '',
            ];
            wp_add_inline_script('bpivb-image-viewer-directory-view-script',
            'const bpivbPipecheck =  ' . wp_json_encode(bpivbIsPremium()) . ';', 'before');
             wp_localize_script('bpivb-image-viewer-directory-view-script', 'BPIVB_REST',
                [
                    'root'  => esc_url_raw(rest_url()),
                    'nonce' => wp_create_nonce('wp_rest'),
                ]
            );
        }
    }

    new bpivbBlock();
}
