# Auditoría UX/DX/OX — SCI Design Blocks 1.8.3

- **Fecha:** 2026-11-28
- **Commit auditado:** `8ddb2f7c5e44ee993b18999b95d4c71f2a13664a` (`main`)
- **Repositorio:** `/home/mgarcia/projects/php/SCI Design Blocks` en `dev04`
- **Estado inicial:** `main...origin/main`, árbol limpio
- **Alcance:** auditoría de solo lectura del plugin y sus herramientas. Este informe es el único artefacto nuevo; no se modificó código ni configuración.

## Propósito e interfaces

SCI Design Blocks ofrece patrones Gutenberg hechos principalmente con bloques Core, estilos opcionales y el bloque dinámico SCI Market Pricing. Sus usuarios son editores de WordPress que componen páginas y visitantes que las consultan; los mantenedores usan scripts de pruebas y empaquetado.

| Interfaz | Perfil aplicado | Puntuación orientativa | Confianza |
| --- | --- | ---: | --- |
| Frontend de patrones y selector de precios | Nielsen, WCAG 2.2 AA, integración WordPress, responsive y carga de recursos | 74/100 | Baja: revisión estática, sin navegador ni tecnología asistiva |
| Editor Gutenberg / Inspector de SCI Market Pricing | Heurísticas de Nielsen, carga cognitiva, consistencia con WordPress, flujos de edición | 76/100 | Baja: no se pudo abrir una instalación compatible |
| Mantenedor: pruebas y empaquetado | clig.dev y patrones operativos aplicables a scripts | 66/100 | Media para comprobaciones estáticas; baja para flujos completos |
| API/SDK/TUI | No aplicable | — | No se encontró API REST, SDK ni TUI propia en el código revisado. |

Las puntuaciones son una orientación de auditoría estática, no una certificación ni una declaración de conformidad WCAG. Para cada GUI se ponderaron por igual: claridad de tareas, accesibilidad y semántica, adaptación/responsive, feedback y manejo de errores, e integración/mantenibilidad. Se descontó confianza por no observar la interfaz ejecutándose. La puntuación de mantenedor considera descubribilidad de comprobaciones, resultados repetibles, mensajes de error y seguridad operativa.

## Hallazgos priorizados

### GUI-01 — Los cambios de moneda no anuncian el cambio de precios a lectores de pantalla

- **Interfaz:** frontend del bloque SCI Market Pricing.
- **Evidencia reproducible:** inserte el patrón `SCI Pricing — Market Selector`, configure importes, navegue con teclado a otra moneda y observe los precios. `includes/market-pricing.php:214-231` crea el selector accesible como `<select>` con nombre o como grupo de radios con `fieldset`/`legend`. `assets/js-market-pricing.js:63-87` reemplaza nombres y textos de precio y puede ocultar la facturación anual; en el contenedor no se declara una región de estado `aria-live` ni `role="status"`.
- **Problema:** el control comunica qué moneda se eligió, pero el foco permanece en él mientras cambian importes fuera del control. El visitante que usa lector de pantalla puede no enterarse de los precios actualizados sin recorrer nuevamente las tarjetas.
- **Principio/estándar:** WCAG 2.2, criterio 4.1.3 (mensajes de estado), sujeto a confirmación con tecnología asistiva; consistencia y feedback de Nielsen.
- **Impacto:** riesgo de que un cambio comercial importante no se perciba para quienes navegan con lector de pantalla.
- **Severidad:** Moderada.
- **Esfuerzo estimado:** Bajo.
- **Solución propuesta:** evaluar un único mensaje de estado breve y `aria-live="polite"` que anuncie el mercado y moneda elegidos, sin leer en secuencia cada tarjeta. Mantener el selector y su teclado nativo.
- **Criterio de aceptación:** al cambiar una moneda por radio o `<select>`, lector de pantalla anuncia una vez el mercado/moneda; los valores siguen disponibles al recorrer cada tarjeta; no se repiten anuncios al inicializar ni se altera el diseño visual.
- **Prueba recomendada para Harness:** frontend staging con Playwright para cambios por teclado y DOM; axe-core para reglas automatizables; validar manualmente con VoiceOver/Safari y NVDA/Firefox o NVDA/Chrome. axe por sí solo no comprueba que el anuncio sea útil.

### GUI-02 — Product Story añade una hoja de estilo en todas las páginas

- **Interfaz:** frontend / rendimiento percibido.
- **Evidencia reproducible:** `sci-design-blocks.php:423-425` registra `sci-product-story` en `wp_enqueue_scripts` sin comprobar si la página contiene ese patrón. El CSS se limita a `.sci-product-story` y descendientes (`assets/css/product-story.css`, 489 bytes sin comprimir). El patrón está definido en `patterns/sci-product-story.html`.
- **Problema:** una página que no usa Product Story recibe una solicitud CSS adicional en la ruta de renderizado. El archivo es muy pequeño; no se midió un cambio de LCP ni de transferencia y esta evidencia no permite atribuirle una demora concreta.
- **Principio/estándar:** Reuse First, YAGNI y rendimiento perceptible; consistencia con el objetivo del plugin de cargar solo lo necesario.
- **Impacto:** solicitud de estilo potencialmente innecesaria en cada página; magnitud esperada baja por el tamaño actual.
- **Severidad:** Baja.
- **Esfuerzo estimado:** Bajo a moderado, porque el patrón está compuesto por bloques Core y puede estar guardado en contenido, patrones sincronizados o plantillas.
- **Solución propuesta:** antes de cambiar la carga, verificar dónde se usa Product Story en staging y medir waterfall/PageSpeed. Si no es global, explorar una detección compatible con contenido y plantillas; preservar el estilo al insertar el patrón y considerar caché de página completa.
- **Criterio de aceptación:** páginas sin el patrón no solicitan `product-story.css`; páginas con el patrón —incluidas las que lo renderizan desde plantilla o patrón sincronizado— conservan el diseño; comparar mediciones móviles repetidas y verificar LCP/CLS.
- **Prueba recomendada para Harness:** prueba de integración con una página que incluye Product Story y otra que no; revisar HTML/solicitudes de ambos casos. Después, PageSpeed Insights móvil en staging, registrando antes/después y sin atribuir variaciones de LCP a una sola causa.

### DX-01 — Un chequeo estático falla con el botón dinámico del patrón de precios

- **Interfaz:** mantenedor / harness de validación.
- **Evidencia reproducible:** en dev04, desde el commit auditado, `php tests/check-icon-library.php` termina con código 255: `Unlinked Core Button must be clearly marked as an editor placeholder in sci-design-blocks/pricing-market-selector.` La regla está en `tests/check-icon-library.php:306-313`. El botón correspondiente es un enlace Core intencionalmente sin `href`, con `sciMarketPlanId` y texto “Elegir plan” en `patterns/sci-pricing-market-selector.html:33-37`; el bloque dinámico agrega la ruta configurada al renderizar (`assets/js-market-pricing.js:13-35`). La guía pide configurar precios y URL antes de publicar (`docs/blocks/market-pricing.md`).
- **Problema:** el control no distingue un CTA administrado por Market Pricing de un botón placeholder genérico, por lo que una validación útil de enlaces muestra un fallo para el patrón de precios integrado. Esto reduce la confianza en el resultado y dificulta notar fallos nuevos.
- **Principio/estándar:** confiabilidad del Harness, mensajes accionables y no duplicar validación; el test debe modelar el contrato real de WordPress y SCI.
- **Impacto:** el chequeo global queda rojo aun con el uso previsto del botón; puede ocultar otros defectos o alentar a cambiar el patrón solo para satisfacer el test.
- **Severidad:** Moderada para mantenedores; no se observó un fallo de runtime causado por este chequeo.
- **Esfuerzo estimado:** Bajo.
- **Solución propuesta:** ajustar la regla o su fixture para reconocer el botón enlazado dinámicamente por `sciMarketPlanId`; mantener la exigencia de marcador en botones estáticos sin destino. Aclarar el caso dinámico en la guía de contribución.
- **Criterio de aceptación:** la prueba pasa para un CTA dinámico Market Pricing sin URL almacenada en el markup y sigue fallando para un botón Core genérico sin enlace ni texto de configuración.
- **Prueba recomendada para Harness:** añadir ambos casos como fixtures estáticos; ejecutar `php tests/check-icon-library.php` y verificar que su código de salida sea 0 solo cuando se satisfagan las dos reglas.

## Fortalezas observadas

- Market Pricing usa controles nativos de WordPress en el Inspector y conserva tarjetas, títulos, listas y botones como bloques Core. La guía documenta la relación entre selector, IDs de plan, importes y URLs.
- El frontend ofrece un `<select>` nativo o radios con `fieldset`/`legend`; radios y selectores tienen foco visible en `assets/css/market-pricing.css:25-27,96-99`.
- Se normalizan y escapan identificadores, nombres, URLs, colores y datos renderizados en `includes/market-pricing.php`; las URL de pago reciben solo ID de plan y mercado, no el importe, según `assets/js-market-pricing.js:24-35`.
- El conjunto incluye pruebas estáticas por función y no declara dependencias frontend externas. `tests/check-safari-grid-workaround.py` confirma la regla acotada para 10 grids Core auto-fit.

## Comprobaciones ejecutadas

Todas se ejecutaron en `dev04` (hostname `dev04`, usuario `mgarcia`) desde `/home/mgarcia/projects/php/SCI Design Blocks`.

| Comprobación | Resultado |
| --- | --- |
| `python3 tests/check-accordion-css.py` | Pasa |
| `python3 tests/check-editorial-image-css.py` | Pasa |
| `python3 tests/check-icon-svg.py` | Pasa; 83 iconos coinciden con el manifiesto |
| `python3 tests/check-safari-grid-workaround.py` | Pasa; 10 grids cubiertos |
| `python3 tests/check-tabs-css.py` | Pasa |
| `php tests/check-icon-library.php` | Falla por DX-01; código 255 |
| `php tests/check-editorial-query-patterns.php` | No ejecuta: requiere la ruta de una instalación WordPress |
| `php tests/check-pricing-comparison-patterns.php` | No ejecuta: requiere la ruta de una instalación WordPress |
| `php tests/check-tabs-roundtrip.php` | No ejecuta: requiere la ruta de una instalación WordPress |
| `find . -name '*.php' ... php -l` | Pasa; sin errores de sintaxis en archivos PHP del repositorio |
| WordPress CLI / navegador | No disponible en el entorno del plugin; no se instaló nada |
| Git | `main` sincronizada con `origin/main`; árbol limpio al inicio; HEAD `8ddb2f7c5e44ee993b18999b95d4c71f2a13664a` |

## Límites y verificaciones pendientes

- No se abrió el editor ni una página renderizada: en dev04 no hay WP-CLI y no se identificó una instalación aislada de WordPress que corresponda a SCI. No se accedió a producción ni se modificó WordPress.
- No se probaron Safari/iPad, otros tamaños, VoiceOver, NVDA, axe-core ni Playwright. Las reglas responsivas se revisaron estáticamente; no se puede afirmar que el patrón se vea bien en iPad/desktop ni que cumpla WCAG.
- No se confirmó si el sitio consumidor usa Product Story ni se tomó una medición PageSpeed. La carga global de su hoja se confirmó en código, pero su impacto real requiere medición en staging.
- No se revisaron colores efectivos del sitio, contenido real, gateway de pago ni configuración instalada de Fluent Forms.
- No se halló interfaz API/SDK propia. El manejo del query string para Fluent Forms no constituye un API/SDK de SCI.

## Prioridades identificadas en la línea base 1.8.3

Estas prioridades corresponden al estado inicial auditado y anteceden las correcciones registradas en la reauditoría 1.8.4:

1. Resolver DX-01 para recuperar un resultado confiable de la validación estática.
2. Probar GUI-01 en VoiceOver/NVDA y confirmar el anuncio de cambios de precios.
3. Eliminar la solicitud CSS independiente de GUI-02 sin romper patrones o plantillas; medir luego su efecto en staging.

Durante esa primera auditoría no se modificó código. El estado posterior se documenta en la sección de reauditoría.

## Reauditoría después de las correcciones — fuente 1.8.4

Los hallazgos originales documentan la línea base 1.8.3. El código auditado ahora tiene estos cambios:

| Hallazgo | Estado en 1.8.4 | Evidencia y límite |
| --- | --- | --- |
| GUI-01 | Corregido en código; pendiente validación con lector de pantalla | includes/market-pricing.php agrega una región role=status y el frontend solo la actualiza cuando la persona cambia el control. El mensaje se localiza en PHP y anuncia una vez el mercado y la moneda, sin anunciar individualmente cada tarjeta. El chequeo estático ampliado pasa. La interacción real con VoiceOver/NVDA no se pudo ejecutar aquí. |
| GUI-02 | Solicitud CSS independiente eliminada; carga bajo demanda pendiente de validar en staging | includes/commercial-patterns.php registra el estilo para core/group mediante wp_enqueue_block_style() y aporta la ruta local del CSS para que WordPress pueda incluirlo en línea. Esto elimina la solicitud externa de product-story.css y conserva sus reglas. Que solo se emita cuando se renderice un grupo depende de la configuración on-demand del tema; sin ella, el pequeño CSS puede quedar inline globalmente. No se afirma una mejora medida de LCP. |
| DX-01 | Corregido y verificado | tests/check-icon-library.php solo reconoce botones dinámicos en el patrón SCI Pricing — Market Selector cuando el bloque SCI Market Pricing existe y el ID del botón coincide con uno de sus planes. Los botones Core genéricos siguen sujetos al requisito de marcador. php tests/check-icon-library.php ahora pasa. |

Se actualizó el plugin a la versión de prueba 1.8.4, junto con README.md y CHANGELOG.md. La puntuación de la línea base no se presenta como una medición posterior: sin editor/frontend ejecutable no se puede recalificar responsive, interacción ni accesibilidad real.

### Revalidación en dev04

- Pasan tests/check-accordion-css.py, tests/check-editorial-image-css.py, tests/check-icon-svg.py, tests/check-safari-grid-workaround.py, tests/check-tabs-css.py y php tests/check-icon-library.php.
- Pasa php -l en todos los archivos PHP, node --check assets/js-market-pricing.js y git diff --check.
- Las tres comprobaciones que piden una ruta de WordPress continúan sin ejecutarse porque este entorno no ofrece una instalación aislada compatible con SCI.
- Falta comprobar en staging la salida real del CSS de WordPress/Twenty Twenty-Five y probar el anuncio con lector de pantalla. No se accedió a producción ni se modificó WordPress.

Referencias oficiales consultadas: [WordPress wp_enqueue_block_style()](https://developer.wordpress.org/reference/functions/wp_enqueue_block_style/), [guía WordPress de hojas de estilo por bloque](https://developer.wordpress.org/themes/features/block-styles/), y [WCAG 2.2 — Status Messages (4.1.3)](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html).
