/* Teléfono Ecuador - validación en vivo (checkout clásico, bloques y Mi cuenta) */
( function () {
	'use strict';

	var cfg = window.telEcCfg || {};
	var SELECTOR = [
		'#billing_phone',
		'#shipping_phone',
		'#billing-phone',
		'#shipping-phone',
		'#phone',
		'input[name="billing_phone"]',
		'input[name="shipping_phone"]'
	].join( ',' );

	function normalizar( valor ) {
		return String( valor || '' ).replace( /[\s\-().]/g, '' ).replace( /^(\+|00)?593/, '0' );
	}

	function esValido( valor ) {
		var t = normalizar( valor );
		if ( /^09\d{8}$/.test( t ) ) {
			return true;
		}
		return !! cfg.permitirFijos && /^0[2-7]\d{7}$/.test( t );
	}

	function debeValidar( input ) {
		var id = ( input.id || input.name || '' ).toLowerCase();
		if ( id.indexOf( 'shipping' ) !== -1 && ! cfg.validarEnvio ) {
			return false;
		}
		// En el checkout clásico, ignorar el teléfono de envío si "enviar a otra dirección" está desmarcado
		if ( id.indexOf( 'shipping' ) !== -1 ) {
			var casilla = document.getElementById( 'ship-to-different-address-checkbox' );
			if ( casilla && ! casilla.checked ) {
				return false;
			}
		}
		return true;
	}

	function contenedor( input ) {
		return input.closest( '.form-row' ) ||
			input.closest( '.wc-block-components-text-input' ) ||
			input.parentNode;
	}

	function mostrar( input, error ) {
		var cont = contenedor( input );
		var aviso = cont.querySelector( '.tel-ec-aviso' );

		if ( error ) {
			if ( ! aviso ) {
				aviso = document.createElement( 'div' );
				aviso.className = 'tel-ec-aviso';
				aviso.setAttribute( 'role', 'alert' );
				cont.appendChild( aviso );
			}
			aviso.textContent = cfg.mensaje;
			input.classList.add( 'tel-ec-invalido' );
			input.setAttribute( 'aria-invalid', 'true' );
			cont.classList.add( 'woocommerce-invalid' );
			cont.classList.remove( 'woocommerce-validated' );
		} else {
			if ( aviso ) {
				aviso.parentNode.removeChild( aviso );
			}
			input.classList.remove( 'tel-ec-invalido' );
			input.removeAttribute( 'aria-invalid' );
			cont.classList.remove( 'woocommerce-invalid' );
		}
	}

	function revisar( input, estricto ) {
		if ( ! debeValidar( input ) ) {
			mostrar( input, false );
			return true;
		}
		var valor = input.value.trim();
		if ( valor === '' ) {
			mostrar( input, false ); // El campo vacío lo maneja WooCommerce (obligatorio)
			return true;
		}
		var ok = esValido( valor );
		// Mientras escribe solo quitamos el error; al salir del campo o enviar, lo mostramos
		if ( ok || estricto ) {
			mostrar( input, ! ok );
		}
		return ok;
	}

	// Eventos delegados: funcionan aunque el formulario se recargue por AJAX o sea de bloques
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.matches && e.target.matches( SELECTOR ) ) {
			revisar( e.target, e.target.classList.contains( 'tel-ec-invalido' ) );
		}
	}, true );

	[ 'focusout', 'change' ].forEach( function ( evento ) {
		document.addEventListener( evento, function ( e ) {
			if ( e.target.matches && e.target.matches( SELECTOR ) ) {
				revisar( e.target, true );
			}
		}, true );
	} );

	function revisarTodos() {
		var ok = true;
		var primero = null;
		document.querySelectorAll( SELECTOR ).forEach( function ( input ) {
			if ( ! revisar( input, true ) ) {
				ok = false;
				primero = primero || input;
			}
		} );
		if ( primero ) {
			primero.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			primero.focus();
		}
		return ok;
	}

	// Checkout clásico: bloquear "Realizar pedido" si el número no es válido
	if ( window.jQuery ) {
		window.jQuery( function ( $ ) {
			$( 'form.checkout' ).on( 'checkout_place_order', function () {
				return revisarTodos();
			} );
			// Mi cuenta → Direcciones
			$( document ).on( 'submit', 'form.edit-address, .woocommerce-address-fields form, form[name="edit_address"]', function ( e ) {
				if ( ! revisarTodos() ) {
					e.preventDefault();
				}
			} );
		} );
	}

	// Checkout de bloques: revisar al pulsar el botón de pedido (el servidor también valida)
	document.addEventListener( 'click', function ( e ) {
		var boton = e.target.closest && e.target.closest( '.wc-block-components-checkout-place-order-button' );
		if ( boton && ! revisarTodos() ) {
			e.preventDefault();
			e.stopPropagation();
		}
	}, true );
} )();
