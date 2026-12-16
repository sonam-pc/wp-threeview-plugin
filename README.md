# WP 3D Product Viewer

A WooCommerce plugin that adds a service-specific button to product pages and opens the selected renderer on a dedicated experience page.

## Setup

1. In **3D Viewer → Settings → General**, select or create a published experience page containing `[wp3d_experience]`.
2. In **3D Viewer → Settings → 3D viewer**, set the public product configuration URL. The plugin adds the WooCommerce product ID and store URL; existing query parameters are preserved.
3. Link the WooCommerce product in Threeview and select its service. In **Product data → 3D Experience**, WordPress displays that service automatically.
4. The product button uses the service's label and links to the experience page. The page selects the matching local build from `assets/renderers/` using Threeview's current `serviceKey`.

The five supported services are 3D Customizer, 3D Visualizer, Virtual Try-On, Product Designer, and 3D Configurator. Their build paths and browser globals are defined in `wp3d_services()` in `includes/helpers.php`. Virtual Try-On, Product Designer, and 3D Configurator use the single local `assets/renderers/shared/` directory for the HDR environment and loading animation assets. MediaPipe WASM loads from the pinned `@mediapipe/tasks-vision@1.0.1` jsDelivr package, face and hand models load from Google's MediaPipe model storage, and Draco decoders load from Google's versioned 1.5.6 CDN.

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

When refreshing the renderer builds from `three-view-product-configurator`, copy each renderer's JavaScript bundle into its matching directory under `assets/renderers/`. Keep the pinned CDN URLs in the renderer bundles when regenerating them. Keep the HDR environment and dotLottie WASM as runtime URLs under `assets/renderers/shared/` instead of embedding their base64 data in the bundles. Copy only `env/`, `3d-loader.lottie`, and `dotlottie-player.wasm` from `renderer-configurator/dist/` into `assets/renderers/shared/`; do not copy `draco/` or `mediapipe/`.

For 3D Customizer, 3D Configurator, and Product Designer, **Add to cart** saves the selected configuration and preview to Threeview, then adds the WooCommerce product (and selected variation, if applicable) through the native cart. The cart and order show the preview and customization summary; verified orders are synchronized to Threeview's shared orders table. WooCommerce remains authoritative for price, stock, tax, and purchasability. Variable products require selecting their options on the product page before opening the experience. The connected WooCommerce integration needs read access to orders for synchronization; checkout itself continues if synchronization is temporarily unavailable.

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
