<?php
if (! defined('ABSPATH')) {
  exit;
}
function bpivbIsPremium() {
    return BPIVB_HAS_PRO ? iv_fs()->can_use_premium_code() : false;
}
