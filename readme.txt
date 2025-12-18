=== RJ Variation Additional Info ===
Contributors: rajuplastics
Tags: woocommerce, variations, custom fields, product variations
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce Product Variation mein Additional Information field add karta hai.

== Description ==

Yeh plugin WooCommerce ke har product variation mein ek "Additional Information" text box add karti hai. 
Aap isme kuch bhi store kar sakte ho aur variation ID se fetch kar sakte ho.

**Features:**

* Har variation mein Additional Information field
* Admin se easily edit karo
* Variation ID se data fetch karo
* REST API support
* Shortcode support
* HPOS Compatible

== Installation ==

1. Plugin folder ko `/wp-content/plugins/` mein upload karo
2. WordPress admin se plugin activate karo
3. Bas ho gaya! Ab Products > Edit Product > Variations mein jaake dekho

== Usage ==

**PHP mein data fetch karna:**

```php
// Single variation ki info
$info = rj_vai_get_additional_info($variation_id);

// Product ke sabhi variations ki info
$all_info = rj_vai_get_all_variations_info($product_id);
```

**REST API:**

```
GET /wp-json/rj-vai/v1/variation/{variation_id}
GET /wp-json/rj-vai/v1/product/{product_id}/variations
```

**Shortcode:**

```
[rj_variation_info id="123"]
```

== Changelog ==

= 1.0.0 =
* Initial release
