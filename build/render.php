<?php
  if (! defined('ABSPATH')) {
    exit;
  }
/**
 * @var array $attributes
 */
  $id = wp_unique_id( 'bpivbImageViewer-' );

  // The panorama viewer proxies its image through /bpivb/v1/image-proxy, which
  // visitors cannot call using a capability check. Sign the URL this block already
  // stores so the front end can fetch that one image and nothing else.
  if ( ! empty( $attributes['img']['url'] ) ) {
    $attributes['panoSig'] = bpivb_proxy_signature( $attributes['img']['url'] );
  }

?>
  <div 
  <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() is properly escaped ?>
  <?php echo get_block_wrapper_attributes(); ?> 
  id='<?php echo esc_attr( $id ); ?>' 
  data-attributes='<?php echo esc_attr( wp_json_encode( $attributes ) ); ?>'>
</div>
