# Beta Testing Guide

## Recommended Test Environment

Use a staging site, local site, or backup-restorable site.

## Test Cases

### Activation Safety

- Activate the plugin.
- Confirm existing product/post/page URLs are unchanged.
- Confirm auto-shortening is OFF by default.

### WooCommerce Product Test

1. Create a test product with SKU `test-001`.
2. Go to Tools → Shigezone ShortURL.
3. Run Dry Run for WooCommerce Products.
4. Confirm the target slug is `test-001`.
5. Apply the WooCommerce operation.
6. Confirm the product URL changed to the SKU-based slug.
7. Confirm the old URL redirects if built-in redirects are enabled.

### Empty SKU Test

1. Create a product with no SKU.
2. Enable empty SKU auto-fill.
3. Run Dry Run.
4. Confirm the target SKU/slug is `p<ID>`.
5. Apply and verify the result.

### WordPress Post/Page Test

1. Create a test post or page.
2. Run Dry Run for WordPress Posts/Pages.
3. Confirm the target slug is `p<ID>`.
4. Apply only after checking the preview.

## Important

Do not bulk-apply to a production site without backup and review.
