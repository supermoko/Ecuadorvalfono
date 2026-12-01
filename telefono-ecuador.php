<?php
/**
 * Plugin Name:       Teléfono Ecuador para WooCommerce
 * Description:       Limita el teléfono del cliente a números de Ecuador (celulares y, opcionalmente, fijos) en el checkout clásico, el checkout de bloques y Mi cuenta.
 * Version:           1.1.0
 * Author:            Tu tienda
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * Text Domain:       telefono-ecuador
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TEL_EC_VERSION', '1.1.0' );
define( 'TEL_EC_OPTION', 'tel_ec_ajustes' );

/* -------------------------------------------------------------------------
 * Compatibilidad con HPOS (tablas de pedidos de alto rendimiento)
 * ---------------------------------------------------------------------- */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

/* -------------------------------------------------------------------------
 * Ajustes
 * ---------------------------------------------------------------------- */
function tel_ec_defaults() {
	return array(
		'activo'          => 1,
		'permitir_fijos'  => 1,
		'validar_envio'   => 1,
		'formato'         => 'local', // local = 0991234567 | internacional = +593991234567
		'mensaje'         => 'Necesitas ingresar un número de teléfono de Ecuador (ej. 0991234567).',
	);
}

function tel_ec_opt( $clave ) {
	$opts = wp_parse_args( get_option( TEL_EC_OPTION, array() ), tel_ec_defaults() );
	return isset( $opts[ $clave ] ) ? $opts[ $clave ] : null;
}

register_activation_hook( __FILE__, function () {
	if ( false === get_option( TEL_EC_OPTION ) ) {
		add_option( TEL_EC_OPTION, tel_ec_defaults() );
	}
} );

add_action( 'admin_menu', function () {
	add_submenu_page(
		'woocommerce',
		'Teléfono Ecuador',
		'Teléfono Ecuador',
		'manage_woocommerce',
		'telefono-ecuador',
		'tel_ec_pagina_ajustes'
	);
}, 99 );

add_action( 'admin_init', function () {
	register_setting( 'tel_ec_grupo', TEL_EC_OPTION, array(
		'type'              => 'array',
		'sanitize_callback' => 'tel_ec_sanitizar',
		'default'           => tel_ec_defaults(),
	) );
} );

function tel_ec_sanitizar( $entrada ) {
	$entrada = is_array( $entrada ) ? $entrada : array();
	$mensaje = isset( $entrada['mensaje'] ) ? sanitize_text_field( $entrada['mensaje'] ) : '';
	return array(
		'activo'         => empty( $entrada['activo'] ) ? 0 : 1,
		'permitir_fijos' => empty( $entrada['permitir_fijos'] ) ? 0 : 1,
		'validar_envio'  => empty( $entrada['validar_envio'] ) ? 0 : 1,
		'formato'        => ( isset( $entrada['formato'] ) && 'internacional' === $entrada['formato'] ) ? 'internacional' : 'local',
		'mensaje'        => '' !== $mensaje ? $mensaje : tel_ec_defaults()['mensaje'],
	);
}

function tel_ec_pagina_ajustes() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$o = wp_parse_args( get_option( TEL_EC_OPTION, array() ), tel_ec_defaults() );
	$n = TEL_EC_OPTION;
	?>
	<div class="wrap">
		<h1>Teléfono Ecuador <small style="font-size:12px;color:#777;">v<?php echo esc_html( TEL_EC_VERSION ); ?></small></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'tel_ec_grupo' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Limitar a números de Ecuador</th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[activo]" value="1" <?php checked( $o['activo'], 1 ); ?>>
							Activar la validación
						</label>
						<p class="description">Si lo desactivas, WooCommerce acepta cualquier teléfono como de costumbre.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Teléfonos fijos</th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[permitir_fijos]" value="1" <?php checked( $o['permitir_fijos'], 1 ); ?>>
							Aceptar también fijos (ej. 022345678)
						</label>
						<p class="description">Desmárcalo para aceptar solo celulares (09XXXXXXXX).</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Teléfono de envío</th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[validar_envio]" value="1" <?php checked( $o['validar_envio'], 1 ); ?>>
							Validar también el teléfono de la dirección de envío (si tu tienda lo pide)
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row">Formato al guardar</th>
					<td>
						<select name="<?php echo esc_attr( $n ); ?>[formato]">
							<option value="local" <?php selected( $o['formato'], 'local' ); ?>>Local — 0991234567</option>
							<option value="internacional" <?php selected( $o['formato'], 'internacional' ); ?>>Internacional — +593991234567</option>
						</select>
						<p class="description">El cliente puede escribirlo con espacios, guiones o +593; se guarda limpio en este formato.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="tel_ec_mensaje">Mensaje de error</label></th>
					<td>
						<input type="text" id="tel_ec_mensaje" class="large-text" name="<?php echo esc_attr( $n ); ?>[mensaje]" value="<?php echo esc_attr( $o['mensaje'] ); ?>">
					</td>
				</tr>
			</table>
			<?php submit_button( 'Guardar cambios' ); ?>
		</form>

		<h2>Probar un número</h2>
		<p>
			<input type="text" id="tel_ec_prueba" placeholder="Escribe un teléfono" style="width:240px;">
			<span id="tel_ec_resultado" style="margin-left:8px;font-weight:600;"></span>
		</p>
		<script>
		( function () {
			var permitirFijos = <?php echo $o['permitir_fijos'] ? 'true' : 'false'; ?>;
			var input = document.getElementById( 'tel_ec_prueba' );
			var out = document.getElementById( 'tel_ec_resultado' );
			input.addEventListener( 'input', function () {
				var t = input.value.replace( /[\s\-().]/g, '' ).replace( /^(\+|00)?593/, '0' );
				if ( ! input.value ) { out.textContent = ''; return; }
				var ok = /^09\d{8}$/.test( t ) || ( permitirFijos && /^0[2-7]\d{7}$/.test( t ) );
				out.textContent = ok ? '✔ Válido (' + t + ')' : '✘ No es un número de Ecuador válido';
				out.style.color = ok ? '#1a7f37' : '#b32d2e';
			} );
		} )();
		</script>
	</div>
	<?php
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=telefono-ecuador' ) ) . '">Ajustes</a>' );
	return $links;
} );

/* -------------------------------------------------------------------------
 * Lógica de validación
 * ---------------------------------------------------------------------- */

/**
 * Devuelve el teléfono normalizado según el formato elegido, o false si no es ecuatoriano.
 */
function tel_ec_normalizar( $telefono ) {
	$tel = preg_replace( '/[\s\-\(\)\.]/', '', (string) $telefono );
	$tel = preg_replace( '/^(\+|00)?593/', '0', $tel );

	$es_celular = (bool) preg_match( '/^09\d{8}$/', $tel );
	$es_fijo    = (bool) preg_match( '/^0[2-7]\d{7}$/', $tel );

	if ( ! $es_celular && ! ( $es_fijo && tel_ec_opt( 'permitir_fijos' ) ) ) {
		return false;
	}

	if ( 'internacional' === tel_ec_opt( 'formato' ) ) {
		return '+593' . substr( $tel, 1 );
	}
	return $tel;
}

function tel_ec_activo() {
	return (bool) tel_ec_opt( 'activo' );
}

function tel_ec_mensaje() {
	return tel_ec_opt( 'mensaje' );
}

/* ---------- Checkout clásico (servidor) ---------- */
// Se usa woocommerce_checkout_process porque lo ejecutan también los checkouts de temas y plugins de terceros.
add_action( 'woocommerce_checkout_process', function () {
	if ( ! tel_ec_activo() ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce ya verificó el nonce.
	$fact = isset( $_POST['billing_phone'] ) ? wc_clean( wp_unslash( $_POST['billing_phone'] ) ) : '';
	if ( '' !== $fact && ! tel_ec_normalizar( $fact ) ) {
		wc_add_notice( tel_ec_mensaje(), 'error', array( 'id' => 'billing_phone' ) );
	}
	if ( tel_ec_opt( 'validar_envio' ) && ! empty( $_POST['ship_to_different_address'] ) ) {
		$env = isset( $_POST['shipping_phone'] ) ? wc_clean( wp_unslash( $_POST['shipping_phone'] ) ) : '';
		if ( '' !== $env && ! tel_ec_normalizar( $env ) ) {
			wc_add_notice( tel_ec_mensaje() . ' (envío)', 'error', array( 'id' => 'shipping_phone' ) );
		}
	}
	// phpcs:enable
} );

/* ---------- Validación en vivo (navegador) ---------- */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! tel_ec_activo() || ! function_exists( 'is_checkout' ) ) {
		return;
	}
	if ( ! is_checkout() && ! is_account_page() ) {
		return;
	}
	wp_enqueue_script(
		'tel-ec',
		plugins_url( 'assets/tel-ec.js', __FILE__ ),
		array( 'jquery' ),
		TEL_EC_VERSION,
		true
	);
	wp_localize_script( 'tel-ec', 'telEcCfg', array(
		'mensaje'       => tel_ec_mensaje(),
		'permitirFijos' => (bool) tel_ec_opt( 'permitir_fijos' ),
		'validarEnvio'  => (bool) tel_ec_opt( 'validar_envio' ),
	) );

	wp_register_style( 'tel-ec', false, array(), TEL_EC_VERSION );
	wp_enqueue_style( 'tel-ec' );
	wp_add_inline_style( 'tel-ec', '
		.tel-ec-aviso { color: #b32d2e; font-size: 0.85em; margin-top: 4px; line-height: 1.4; }
		input.tel-ec-invalido { border-color: #b32d2e !important; box-shadow: 0 0 0 1px #b32d2e !important; }
	' );
} );

/* ---------- Guardar el número limpio en el pedido (clásico y bloques) ---------- */
function tel_ec_limpiar_pedido( $order ) {
	if ( ! tel_ec_activo() ) {
		return;
	}
	$fact = tel_ec_normalizar( $order->get_billing_phone() );
	if ( $fact ) {
		$order->set_billing_phone( $fact );
	}
	if ( method_exists( $order, 'get_shipping_phone' ) ) {
		$env = tel_ec_normalizar( $order->get_shipping_phone() );
		if ( $env ) {
			$order->set_shipping_phone( $env );
		}
	}
}
add_action( 'woocommerce_checkout_create_order', 'tel_ec_limpiar_pedido' );

/* ---------- Checkout de bloques ---------- */
add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( $order, $request ) {
	if ( ! tel_ec_activo() ) {
		return;
	}
	$fact = $order->get_billing_phone();
	if ( '' !== $fact && ! tel_ec_normalizar( $fact ) ) {
		tel_ec_error_bloques( tel_ec_mensaje() );
	}
	if ( tel_ec_opt( 'validar_envio' ) && method_exists( $order, 'get_shipping_phone' ) ) {
		$env = $order->get_shipping_phone();
		if ( '' !== $env && ! tel_ec_normalizar( $env ) ) {
			tel_ec_error_bloques( tel_ec_mensaje() . ' (envío)' );
		}
	}
	tel_ec_limpiar_pedido( $order );
}, 10, 2 );

function tel_ec_error_bloques( $mensaje ) {
	if ( class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'tel_ec_invalido', $mensaje, 400 );
	}
	throw new \Exception( $mensaje );
}

/* ---------- Mi cuenta → Direcciones ---------- */
add_action( 'woocommerce_after_save_address_validation', function ( $user_id, $tipo ) {
	if ( ! tel_ec_activo() ) {
		return;
	}
	$campo = 'billing' === $tipo ? 'billing_phone' : 'shipping_phone';
	if ( 'shipping' === $tipo && ! tel_ec_opt( 'validar_envio' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce ya verificó el nonce.
	$valor = isset( $_POST[ $campo ] ) ? wc_clean( wp_unslash( $_POST[ $campo ] ) ) : '';
	if ( '' === $valor ) {
		return;
	}
	$limpio = tel_ec_normalizar( $valor );
	if ( ! $limpio ) {
		wc_add_notice( tel_ec_mensaje(), 'error' );
	} else {
		$_POST[ $campo ] = $limpio;
	}
}, 10, 2 );

/* ---------- Placeholder de ayuda en los formularios clásicos ---------- */
add_filter( 'woocommerce_billing_fields', function ( $fields ) {
	if ( tel_ec_activo() && isset( $fields['billing_phone'] ) ) {
		$fields['billing_phone']['placeholder'] = '0991234567';
	}
	return $fields;
} );
