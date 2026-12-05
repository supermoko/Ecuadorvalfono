# Teléfono Ecuador para WooCommerce

Plugin de WordPress que obliga a que el teléfono del cliente sea un número de **Ecuador**: celulares (`09XXXXXXXX`) y, si lo activas, también fijos (`0[2-7]XXXXXXX`). Si el cliente escribe un número de otro país o con un formato que no es válido, WooCommerce no le deja terminar la compra y le muestra un mensaje de error.

**Versión:** 1.1.0 · **Requiere:** WordPress 6.0+, WooCommerce 7.0+, PHP 7.4+

![Error en el checkout con un número extranjero](capturas/checkout-error.png)

## Qué hace

- **Valida el teléfono en los tres sitios donde el cliente lo escribe:**
  - el checkout clásico (shortcode `[woocommerce_checkout]`),
  - el checkout de bloques (Store API),
  - **Mi cuenta → Direcciones**, al guardar la dirección de facturación o de envío.
- **Acepta distintas formas de escribir el número.** Quita espacios, guiones, puntos y paréntesis, y convierte `+593`, `00593` o `593` en el `0` inicial. Por ejemplo, `+593 99 123 4567` se acepta igual que `0991234567`.
- **Guarda el número limpio** en el pedido, en el formato que elijas:
  - Local: `0991234567`
  - Internacional: `+593991234567`
- **Fijos opcionales:** puedes aceptar solo celulares o también teléfonos fijos.
- **Teléfono de envío:** si tu tienda pide teléfono en la dirección de envío, también se puede validar.
- **Mensaje de error personalizable** desde los ajustes.
- **Validación en vivo** en el navegador: avisa del error mientras el cliente escribe, antes de enviar el pedido.
- **Placeholder de ayuda** (`0991234567`) en el campo de teléfono del checkout clásico.
- **Probador de números** en la página de ajustes, para comprobar si un número sería aceptado.
- Compatible con **HPOS** (el almacenamiento de pedidos de alto rendimiento de WooCommerce).

## Descargas
- **Teléfono Ecuador para WooCommerce 1.1.0:** [descargar zip](https://github.com/supermoko/Ecuadorvalfono/archive/refs/heads/main.zip) · [cómo instalarlo](#instalación)

## Instalación

### Opción 1: desde el panel de WordPress (recomendada)

1. Descarga el plugin: **[Ecuadorvalfono (zip)](https://github.com/supermoko/Ecuadorvalfono/archive/refs/heads/main.zip)**. No hace falta descomprimirlo.
2. En WordPress ve a **Plugins → Añadir nuevo → Subir plugin**.
3. Elige el ZIP descargado y pulsa **Instalar ahora**.
4. Pulsa **Activar**.

> El ZIP que genera GitHub contiene una carpeta llamada `Ecuadorvalfono-main`. WordPress lo instala igual, pero si prefieres que la carpeta se llame `telefono-ecuador`, descomprime el ZIP, cambia el nombre de la carpeta y vuelve a comprimirla antes de subirla.

### Opción 2: por FTP o con el administrador de archivos

1. Copia `telefono-ecuador.php` y la carpeta `assets/` dentro de una carpeta nueva llamada `telefono-ecuador`.
2. Sube esa carpeta a `wp-content/plugins/`.
3. En WordPress ve a **Plugins** y activa **Teléfono Ecuador para WooCommerce**.

## Configuración

Ve a **WooCommerce → Teléfono Ecuador** (también puedes entrar desde el enlace **Ajustes** del plugin en la lista de plugins).

![Página de ajustes del plugin](capturas/ajustes.png)

| Opción | Qué hace |
|---|---|
| **Limitar a números de Ecuador** | Activa o desactiva la validación. Si la desactivas, WooCommerce acepta cualquier teléfono, como de costumbre. |
| **Teléfonos fijos** | Si está marcada, también acepta fijos (ej. `022345678`). Desmárcala para aceptar solo celulares. |
| **Teléfono de envío** | Valida también el teléfono de la dirección de envío, si tu tienda lo pide. |
| **Formato al guardar** | Elige si el número se guarda como `0991234567` (local) o `+593991234567` (internacional). |
| **Mensaje de error** | El texto que ve el cliente cuando el número no es válido. |
| **Probar un número** | Escribe un número para ver al momento si sería aceptado y cómo quedaría guardado. |

## Números aceptados

| Escrito por el cliente | Resultado |
|---|---|
| `0991234567` | ✅ Celular |
| `+593 99 123 4567` | ✅ Celular (se guarda limpio) |
| `099-123-4567` | ✅ Celular |
| `022345678` | ✅ Fijo, solo si están permitidos |
| `+59158585544` | ❌ No es de Ecuador |
| `12345` | ❌ Formato no válido |

## Archivos

```
telefono-ecuador.php   Plugin principal: ajustes, validación y guardado
assets/tel-ec.js       Validación en vivo en el checkout
capturas/              Capturas de pantalla del README
```
