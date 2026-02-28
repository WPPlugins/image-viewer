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

                        //jekno akta method use kore kaj kore pari
                        //?method 1 Directly send headers and output (bypassing WP_REST_Response) - not recommended but works for binary data
                        // header('Content-Type: ' . $type);
                        // echo $body;
                        // exit;

                        //?method 2 rest_pre_serve_request filter use kore response send korteci
                        add_filter('rest_pre_serve_request', function ($served, $result, $request, $server) use ($body, $type) {

                            // WordPress way to send headers (no direct header())
                            $server->send_headers([
                                'Content-Type'  => $type,
                                'Cache-Control' => 'max-age=3600',
                                'Content-Length'=> strlen($body),
                            ]);

                            echo $body;
                            return true;

                        }, 10, 4);

                        return new WP_REST_Response(null, 200);


                       //?method 3 WP_REST_Response use kore response send korteci but without JSON encoding, direct binary data output korteci
                        // $http_code = wp_remote_retrieve_response_code($response);
                        // Return raw binary response
                        // $rest_response = new WP_REST_Response(null, $http_code);
                        // $rest_response->set_headers([
                        //     'Content-Type' => $type,
                        //     'Content-Length' => strlen($body),
                        //     'Cache-Control' => 'max-age=3600',
                        // ]);

                        // // Use filter to output binary data without JSON encoding
                        // add_filter('rest_pre_serve_request', function ($served, $status, $response) use ($body) {
                        //     if (!empty($body)) {
                        //         echo $body;
                        //         return true;
                        //     }
                        //     return $served;
                        // }, 10, 3);

                        // return $rest_response;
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
        // bpivb-image-viewer-directory  ta block.json aer name ta akne Frontend Script a bcbIsPremium  jabe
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
            //!deltet hobe ata
            // $data = [
            //     'isPremium' => function_exists('ctrbIsPremium') ? ctrbIsPremium() : false,
            //     'hasPro' => defined('CTRB_HAS_PRO') ? CTRB_HAS_PRO : false,
            //     'version' => defined('CTRB_VERSION') ? CTRB_VERSION : '',
            // ];

            wp_add_inline_script('bpivb-image-viewer-directory-view-script',
            'const bpivbPipecheck =  ' . wp_json_encode(bpivbIsPremium()) . ';', 'before');

          //Pano style  aer jonno  root url and nonce sent korteci function>pano component  BPIVB_REST  ata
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
