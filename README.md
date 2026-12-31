# WP 3D Product Viewer

A WooCommerce plugin that adds a service-specific button to product pages and opens the selected renderer on a dedicated experience page.

## Setup

1. In **3D Viewer → Settings → General**, select or create a published experience page containing `[wp3d_experience]`.
2. In **3D Viewer → Settings → 3D viewer**, set the public product configuration URL. The plugin adds the WooCommerce product ID and store URL; existing query parameters are preserved.
3. Link the WooCommerce product in Threeview and select its service. In **Product data → 3D Experience**, WordPress displays that service automatically.
4. The product button uses the service's label and links to the experience page. The page selects the matching local build from `assets/renderers/` using Threeview's current `serviceKey`.

The five supported services are 3D Customizer, 3D Visualizer, Virtual Try-On, Product Designer, and 3D Configurator. Their build paths and browser globals are defined in `wp3d_services()` in `includes/helpers.php`. The Customizer, Visualizer, and Configurator builds were refreshed from `three-view-product-configurator`. They use the existing HDR file in `assets/renderers/shared/env/` rather than embedding it in each bundle. Configurator also loads its dotLottie WASM from `assets/renderers/shared/`. MediaPipe WASM loads from the pinned `@mediapipe/tasks-vision@1.0.1` jsDelivr package, face and hand models load from Google's MediaPipe model storage, and Draco decoders load from Google's versioned 1.5.6 CDN.

### Public decoder and model URLs

The renderer bundles use these exact URLs. MediaPipe selects the SIMD or non-SIMD pair according to browser support.

| Asset | URL |
| --- | --- |
| MediaPipe SIMD loader | https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.0.1/wasm/vision_wasm_internal.js |
| MediaPipe SIMD binary | https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.0.1/wasm/vision_wasm_internal.wasm |
| MediaPipe non-SIMD loader | https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.0.1/wasm/vision_wasm_nosimd_internal.js |
| MediaPipe non-SIMD binary | https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.0.1/wasm/vision_wasm_nosimd_internal.wasm |
| Face Landmarker model | https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task |
| Hand Landmarker model | https://storage.googleapis.com/mediapipe-models/hand_landmarker/hand_landmarker/float16/1/hand_landmarker.task |
| Draco WASM wrapper | https://www.gstatic.com/draco/versioned/decoders/1.5.6/draco_wasm_wrapper.js |
| Draco WASM binary | https://www.gstatic.com/draco/versioned/decoders/1.5.6/draco_decoder.wasm |
| Draco JavaScript fallback | https://www.gstatic.com/draco/versioned/decoders/1.5.6/draco_decoder.js |

### Updating renderer builds

1. Copy the new Customizer, Visualizer, or Configurator JavaScript bundle into its matching path under `assets/renderers/`. Keep previous builds outside the plugin package if you need backups.
2. Check that Customizer and Visualizer resolve `../shared/env/studio_small_03_1k.hdr` at runtime. Configurator resolves `env/studio_small_03_1k.hdr` and `dotlottie-player.wasm` through the `assetsBaseUrl` supplied by the plugin. Do not embed the HDR file as a base64 string; that adds about 2.2 MB to each affected bundle.
3. Keep Draco at the public 1.5.6 URL above. Keep Configurator's MediaPipe WASM and face/hand model URLs on the public URLs above. The plugin does not ship local `draco/` or `mediapipe/` directories. Copy only `env/`, `3d-loader.lottie`, and `dotlottie-player.wasm` from `renderer-configurator/dist/` into `assets/renderers/shared/` when those shared assets change.
4. Check the renderer's browser global and `init` method against `wp3d_services()`. The plugin appends the renderer file's modification time as `?ver=` to its URL, so replacing a build changes that URL without changing the plugin version. Clear any page cache that still serves old HTML after deployment.

### Customizer build compatibility patches

The Customizer bundle has small WordPress integration fixes in addition to the renderer build. Reapply these after copying a new `product-customizer.js` bundle, or carry them into the renderer source before building:

- Keep the `Product3DCustomizer` global and the `product-customizer:add-to-cart` event. The storefront listens for that event to add the selected customization and preview to the WooCommerce cart.
- Keep numeric size inputs blank while the customer is editing them. Do not immediately run `Number(input.value)` when the value is empty, because `Number("")` becomes `0`. Commit non-empty numeric edits; restore the previous value if the customer leaves the field empty.
- The current sizes markup wraps numeric inputs in `.pc-size-field` and gives them the `.pc-size-input` class. In `frontend/css/frontend.css`, target `.pc-size-field input.pc-size-input` for the input text color, fill color, and width, and set an explicit accent focus border/outline. Do not rely only on `.pc-size-row-field`, which does not match the current markup. This prevents WordPress theme input rules from making values grey or showing the theme's unrelated focus color.
- `frontend/class-frontend.php` versions `frontend.css` from its file modification time. Preserve this cache busting when changing the input styles, so browsers receive the updated stylesheet.
- Keep the bundle's Draco decoder URL on public version 1.5.6. The renderer script itself continues to load from the plugin's existing `assets/renderers/3d_customizer/product-customizer.js` URL.

After updating the Customizer, check a numeric size field by clearing and replacing its value, leaving it empty, and blurring it. Also check the renderer's dropdown, slider, and tab size controls, focus styling, narrow-screen layout, and add-to-cart event in the browser. The CSS and input fixes above cover the current WordPress theme conflicts; the browser check confirms they still fit the new build's markup.

For 3D Customizer, 3D Configurator, and Product Designer, **Add to cart** saves the selected configuration and preview to Threeview, then adds the WooCommerce product (and selected variation, if applicable) through the native cart. The cart and order show the preview and customization summary; verified orders are synchronized to Threeview's shared orders table. WooCommerce remains authoritative for price, stock, tax, and purchasability. Variable products require selecting their options on the product page before opening the experience. The connected WooCommerce integration needs read access to orders for synchronization; checkout itself continues if synchronization is temporarily unavailable.

The refreshed Customizer still dispatches `product-customizer:add-to-cart` with its selections, computed price, order summary, and screenshot. The refreshed Configurator still accepts the plugin's `onAddToCart` callback and `captureCheckoutPreview` option. These builds do not require a change to the WordPress cart handler. After each renderer update, verify model loading, option selection, preview capture, add to cart, cart thumbnail and summary, and checkout with a mapped product in a browser.

The public configuration endpoint must return `{ "success": true, "serviceKey": "3d_visualizer", "data": { ... } }` for the mapped WooCommerce product ID. With `service_only=1`, it returns only `success` and `serviceKey` for the button and product editor. The plugin scopes both requests with `storeUrl` and caches the lightweight service lookup for one minute. If Threeview cannot resolve a service, the plugin does not guess Customizer.

Button appearance, placement, and same-tab, new-tab, or modal navigation are configured in Settings. A custom button label overrides the service label; the default label follows the selected service.

## Admin build

The React admin source is in `admin/src`, and the distributable files are in `admin/build`.

```bash
npm install
npm run build
```

## Extension points

`wp3d_product_has_3d( $product_id )` is filterable through `wp3d_product_has_3d`. `WP3D_Button_Renderer::render( $product_id )` can be called from a theme. The product settings and dashboard are also exposed through the authenticated `wp3d/v1` REST routes.
