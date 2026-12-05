# Auditoría visual, UX y flujo — SCI Design Blocks 1.8.5

Fecha: 2026-12-04 · Código base: 8e1e38c con cambios locales no confirmados · Auditoría visual ejecutada en DEV05.

## Alcance y método

Se revisó el proyecto SCI Design Blocks, no el sitio de producción. WordPress 7.1.5 y Twenty Twenty-Five procesaron cuatro patrones del repositorio: Service Cards, Pricing — Market Selector, Product Story y Comparison — Feature Table. DEV05 renderizó el resultado con CSS real de Core/TT5 y estilos frontend SCI. El flujo de precios usó valores sintéticos y un destino .invalid; no se contactó una pasarela ni se usaron datos reales.

Viewports: Chromium 1440×1000, 834×1194 y 390×844; WebKit 834×1194, 1024×768 y 390×844. axe-core se ejecutó en los cuatro patrones en Chromium a 834 y 390 px. También se probaron navegación por teclado y cambio de mercado/precio. Código y pruebas PHP se ejecutaron en DEV04. No se modificó WordPress de producción.

## Resultado y puntuaciones orientativas

**Visual: 91/100.** Escala 0–4 por categoría, ponderada y normalizada a 100. Jerarquía obtiene 3/4 porque el contenido aún es de demostración. No es certificación de accesibilidad ni puntuación del sitio Altira.

| Categoría | Peso | Nota | Evidencia |
|---|---:|---:|---|
| Jerarquía y lectura | 20 | 3/4 | Títulos y acciones se distinguen; permanecen textos de muestra. |
| Cuadrícula y alineación | 15 | 4/4 | Tarjeta final centrada a 834 px; tres columnas a 1024 y una a 390. |
| Densidad y espaciado | 15 | 3/4 | Agrupación clara; tabla usa desplazamiento local en pantallas estrechas. |
| Tipografía | 15 | 4/4 | Conserva estilos tipográficos de Core/TT5. |
| Color y contraste | 15 | 4/4 | Product Story toma presets del tema; axe no reporta infracciones en las vistas probadas. |
| Consistencia con tokens/componentes | 10 | 4/4 | Product Story ya no fija colores púrpura/ámbar. |
| Responsive | 10 | 4/4 | Sin overflow de página; la tabla se desplaza dentro de su región. |

**UX y flujo frontend: 90/100, provisional.** Criterios en ese orden: 4/4, 3/4, 4/4, 4/4 y 3/4, ponderados 25%, 20%, 20%, 15% y 20% (resultado 90). Está limitado a los patrones renderizados; no representa el inspector de Gutenberg, que no se ejecutó.

## Hallazgos corregidos y aceptación verificada

### VIS-001 — Región desplazable de tabla inaccesible por teclado — Resuelto

- **Interfaz/evidencia:** Comparison Feature Table. En móvil tiene 330 px visibles y más contenido horizontal. DEV05 confirmó que Tab enfoca la región y ArrowRight avanza scrollLeft a 80 px.
- **Principio e impacto:** acceso por teclado y nombre accesible; antes las columnas fuera de vista podían ser inaccesibles (**severidad original alta; esfuerzo S**).
- **Cambio:** se conserva la tabla Core; la tabla marcada recibe role=region, tabindex=0, etiqueta española y un pequeño manejador de flechas cargado solo al renderizarla.
- **Aceptación:** Tab enfoca, las flechas recorren la tabla y axe no encuentra infracciones a 390/834 px. Aprobado en Chromium; inspeccionado también en WebKit. Sin solicitud de JS adicional.

### VIS-002 — Última tarjeta desalineada en tablet — Resuelto

- **Interfaz/evidencia:** Service Cards y Pricing — Market Selector. A 834×1194 la tarjeta final queda centrada (desfase: 0 px); se mantienen 3 columnas a 1024 y 1 a 390 px.
- **Principio e impacto:** alineación responsive; antes la fila final quedaba a la izquierda (**severidad original media; esfuerzo S**).
- **Cambio:** clase de alcance en esos dos patrones y regla CSS limitada al rango tablet de dos columnas.
- **Aceptación:** verificado en Chromium/WebKit a 834×1194; 1024×768 y 390×844 verificados en WebKit. Sin overflow global.

### VIS-003 — Product Story no heredaba la paleta del tema — Resuelto

- **Interfaz/evidencia:** Product Story usaba colores y gradientes fijos. Ahora toma presets del tema; en TT5 el CTA usa texto oscuro sobre el amarillo accent-1. axe no reportó problemas de contraste en las vistas 834/390 px.
- **Principio e impacto:** coherencia con Gutenberg y personalización mediante paleta (**severidad original media; esfuerzo M**).
- **Cambio:** presets Core editables y eliminación de product-story.css, que duplicaba fondos.
- **Aceptación:** sin hex ni nombres de color de marca fijos en el patrón; axe sin infracciones a 834/390. Aprobado con TT5; no se probó una segunda paleta/tema.

### RUNTIME-001 — Precios vacíos producían avisos PHP — Resuelto

- **Interfaz/evidencia:** prices vacío podía disparar lecturas de índices inexistentes al renderizar.
- **Impacto/principio:** fiabilidad con datos incompletos (**severidad original media; esfuerzo S**).
- **Cambio:** normalización segura de valores faltantes.
- **Aceptación:** prueba convierte warnings en excepciones; pasó sin avisos y conserva placeholder de precio.

## Flujo probado

1. Perú muestra S/ 49.00 / mes, anual S/ 588.00 + IGV y añade plan=starter&market=pe_pen a la URL.
2. Al elegir México cambia a $99.00 / mes, anual $1,188.00 + IVA y market=mx_mxn; una región de estado anuncia el cambio.
3. Con precio vacío muestra Consultar, oculta facturación anual y deshabilita el botón cuando no hay URL de formulario.
4. Los enlaces conservan un parámetro de referencia previo. El dominio de formulario era .invalid y no se solicitó.

## Comprobaciones ejecutadas

DEV04: sintaxis PHP de plugin/helpers/tests; pruebas de tabla accesible y precios vacíos; verificaciones de cuadrícula Safari, CSS de acordeón, hover zoom y tabs, SVG/inventario de assets. Todas pasaron. DEV05: 24 combinaciones patrón/navegador/viewport sin overflow de página ni errores de consola; axe-core reportó cero infracciones en las ocho vistas revisadas.

La prueba preexistente tests/check-pricing-comparison-patterns.php sigue desactualizada: espera 29 patrones frente a los 31 registrados, rechaza el bloque opcional SCI Market Pricing como si el proyecto fuera exclusivamente Core y asume que el Grid de Pricing es el bloque raíz. No se alteró esta prueba como parte de la corrección visual. Requiere una actualización del harness con sus propios criterios de aceptación.

## No verificado y límites

- Inspector y guardado/recuperación dentro del editor Gutenberg; no se inició sesión administrativa en ese editor.
- Safari en un iPad físico: Playwright WebKit es una aproximación, no certificación de iPadOS.
- Otra paleta/tema, lectores de pantalla físicos, preferencia real de alto contraste y todos los 31 patrones en navegador. Se revisaron cuatro patrones representativos y se inspeccionó estáticamente el repositorio.
- Integración real de Fluent Forms/pasarela: solo se verificó URL y estado con datos sintéticos.
- Contenido, CSS y configuración del sitio Altira.

Los cambios a archivos de patrones no reescriben páginas guardadas. Para aplicar las correcciones al contenido existente, actualiza o vuelve a insertar los patrones afectados desde el editor. Este informe describe la rama local 1.8.5; no indica que esté instalada en producción.
