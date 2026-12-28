# Gulo Link-in-Bio: guía del usuario

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Gulo Link-in-Bio convierte una página de WordPress en una página «link in bio»: tu foto, un texto breve, una lista de botones y una fila de iconos de redes sociales. El plugin es gratuito, no usa rastreo y no carga nada de servidores externos.

## Contenido

- [Primeros pasos](#primeros-pasos)
- [Quién puede cambiar qué](#quién-puede-cambiar-qué)
- [Perfil](#perfil)
- [Apariencia](#apariencia)
- [Enlaces y encabezados](#enlaces-y-encabezados)
- [Entradas del blog](#entradas-del-blog)
- [Enlaces a redes sociales](#enlaces-a-redes-sociales)
- [Aviso legal](#aviso-legal)
- [SEO](#seo)
- [Caché, plugins SEO y traducciones](#caché-plugins-seo-y-traducciones)
- [Para administradores](#para-administradores)
- [Preguntas frecuentes y ayuda](#preguntas-frecuentes-y-ayuda)

## Primeros pasos

1. Instala el plugin: en WordPress ve a **Plugins → Añadir nuevo**, busca «Gulo Link-in-Bio» y pulsa **Instalar ahora** y **Activar**. Para una instalación manual, sube el ZIP en **Plugins → Añadir nuevo → Subir plugin**.
2. Crea una página: **Páginas → Añadir nueva**, ponle un título (por ejemplo «Enlaces») y publícala. El contenido de la página se ignora; el plugin muestra su propio diseño.
3. Abre **Gulo Link-in-Bio** en el menú de administración. Pueden abrirlo administradores y editores; lo que puede cambiar cada rol se describe en [Quién puede cambiar qué](#quién-puede-cambiar-qué). El enlace **Documentación** de la parte superior de la página abre esta guía.
4. En la sección **Página de Gulo Link-in-Bio**, elige tu página en **Página**. Solo los administradores pueden cambiar este campo; los editores ven la página elegida en un resumen de solo lectura.
5. Rellena las demás secciones (ver abajo) y pulsa **Guardar ajustes**.
6. Pulsa **Ver página** para ver el resultado. La página debe estar publicada.

La página elegida sustituye el diseño del tema. Solo una página a la vez puede ser una página link in bio.

## Quién puede cambiar qué

La página de ajustes tiene dos niveles de acceso:

| Rol | Qué puede hacer el rol |
|-----|------------------------|
| Administrador | Todo: todas las secciones de esta guía. |
| Editor | Editar el contenido: **Nombre**, **Bio / Descripción corta**, **URL de la imagen de perfil**, la lista de **Enlaces** y los iconos de redes sociales (activar o desactivar la fila y gestionar la lista de tus enlaces sociales). Debajo del contenido, los editores ven una sección cerrada «Design & technical settings (managed by administrators)» («Ajustes de diseño y técnicos (gestionados por los administradores)»). Al abrirla se muestra una pequeña vista previa de la página y los valores actuales como texto, agrupados como las secciones del administrador. Solo aparecen los valores que se aplican: con un fondo de imagen, por ejemplo, la imagen, su capa y el color de reserva en lugar de los colores del degradado. No hay nada que editar. Los editores pueden guardar y usar **Ver página** como siempre. |

Solo los administradores pueden cambiar los ajustes de diseño y técnicos: la selección de la **Página**, el **Tipo de perfil**, todo lo de **Apariencia**, **Abrir enlaces en una pestaña nueva**, la posición, el tamaño, el estilo, el color y la opción de pestaña nueva de los iconos sociales, las URL de **Aviso legal**, **noindex** y el **Modo limpio**. Las secciones solo para administradores están marcadas más abajo. Cuando un editor guarda, estos valores se quedan exactamente como los definió un administrador.

Si un editor necesita cambiar un ajuste de diseño, pídeselo a un administrador o consulta la [guía del administrador](../../admin/es/README.md#quién-puede-cambiar-los-ajustes) para dar al rol acceso al diseño.

Así ve la página un editor: los campos de contenido y, al final, la sección cerrada **Ajustes de diseño y técnicos (gestionados por los administradores)** (en la interfaz en inglés: «Design & technical settings»).

![Captura de pantalla: vista del editor en la página de ajustes, con las secciones de contenido, la lista de enlaces sociales y la sección cerrada «Design & technical settings» sobre los botones «Save Settings» y «View page» (interfaz en inglés)](../images/settings-editor.png)

## Perfil

*Los editores pueden cambiar el nombre, la bio y la imagen. El **Tipo de perfil** es solo para administradores.*

| Ajuste | Qué hace |
|--------|----------|
| Tipo de perfil | **Persona** u **Organización** (club, iglesia, empresa, banda …). Los buscadores y las redes sociales lo usan para describir la página. |
| Nombre | Se muestra como encabezado principal. |
| Bio / Descripción corta | Un texto breve bajo el nombre. |
| URL de la imagen de perfil | **Seleccionar imagen** elige una imagen de la biblioteca de medios; **Quitar** la borra. Define el texto alternativo en la biblioteca de medios; la página lo usa como descripción de la imagen. |

![Captura de pantalla: ajustes del perfil, con la selección de página y los campos de nombre, bio e imagen (interfaz en inglés)](../images/settings-profile.png)

## Apariencia

*Solo para administradores.*

| Ajuste | Qué hace |
|--------|----------|
| Fondo | **Degradado** (dos colores: inicio y fin del degradado), **Color sólido** (color de fondo) o **Imagen** (una imagen de la biblioteca de medios, ver abajo). |
| Color del texto del perfil | Color del nombre y de la bio. Elige uno con suficiente contraste con el fondo. |
| Estilo de botón | **Sólido** o **Vidrio (esmerilado)**. |
| Colores de botón | Fondo y texto del botón. |

![Captura de pantalla: ajustes de apariencia con el fondo Imagen seleccionado (Select Background Image, vista previa y nota sobre la capa), seguido del color del texto, el estilo y los colores de los botones (interfaz en inglés)](../images/settings-appearance.png)

**Estilos predefinidos:** al principio de Apariencia, haz clic en **Oscuro**, **Claro**, **Minimalista**, **Colorido** o **Vidrio** para rellenar de una vez los ajustes de fondo, texto y botones. Un estilo solo rellena los campos de debajo; no guarda nada. Revisa el resultado, cambia los valores que quieras y haz clic en **Guardar ajustes** para conservarlo. Un estilo establece un fondo de degradado o de color sólido, por lo que sustituye en el formulario la selección de fondo de imagen; la imagen elegida se conserva y vuelve cuando seleccionas **Imagen** otra vez. Todos los estilos mantienen un contraste de texto de al menos 4,5:1.

![Captura: ajustes de Apariencia con los estilos predefinidos Dark, Light, Minimal, Colorful y Glass, el estilo Colorful aplicado con su mensaje de confirmación y debajo los campos de fondo, color de texto, estilo y colores de botón ya rellenados (interfaz en inglés)](../images/settings-presets.png)

Fondo de **Imagen**: haz clic en **Seleccionar imagen de fondo** para elegir una imagen de la biblioteca de medios, o en **Quitar** para quitarla. El plugin añade una capa oscura o clara sobre la imagen para que el texto del perfil siga siendo legible; la capa no se configura a mano. El campo **Color de fondo** sigue visible debajo de la imagen: ese color se ve mientras carga la imagen y la sustituye si falta o ya no es válida. Si el color del texto del perfil es un tono medio, ninguna capa puede mantenerlo legible en todas las imágenes y la página de ajustes muestra una advertencia; elige entonces un color de texto más claro o más oscuro.

Consejo: mantén un contraste de texto de al menos 4,5:1 para que todos puedan leer la página. Para más cambios de diseño, consulta la [API de estilos](../../dev/styling.md) (en inglés).

## Enlaces y encabezados

*Para editores y administradores. **Abrir enlaces en una pestaña nueva** es solo para administradores.*

La sección **Enlaces** contiene los botones de tu página.

- **Añadir enlace** añade una fila con título y URL.
- **Añadir encabezado** añade un título que agrupa enlaces. Un encabezado solo se muestra si le sigue un enlace visible.
- Arrastra una fila (por el asa) para cambiar el orden.
- Usa los botones de flecha arriba y abajo de una fila como alternativa a arrastrar, accesible con teclado y lector de pantalla.
- Desmarca **Activo** para ocultar un enlace o encabezado sin borrarlo.
- **Quitar** elimina una fila tras una confirmación.
- **Abrir enlaces en una pestaña nueva** define cómo se abren los botones. Los lectores de pantalla lo anuncian para esos enlaces.

![Captura de pantalla: ajustes de enlaces, con la lista de botones y «Add Link» y «Add Heading» (interfaz en inglés)](../images/settings-links.png)

## Entradas del blog

*Los editores pueden activar o desactivar la sección y definir el número de entradas y el encabezado. **Abrir los enlaces de las entradas del blog en una pestaña nueva** es solo para administradores.*

La sección **Entradas del blog** muestra tus últimas entradas del blog como botones de enlace debajo de tus enlaces. Las entradas nuevas aparecen automáticamente.

| Ajuste | Qué hace |
|--------|----------|
| Sección del blog | Mostrar u ocultar las últimas entradas del blog. |
| Número de entradas | De 1 a 20. Las entradas más recientes van primero. |
| Encabezado de la sección | El encabezado sobre las entradas. Déjalo vacío para usar «Blog». |
| Enlaces de las entradas | Abrir los enlaces de las entradas del blog en una pestaña nueva (solo administradores). |

![Captura de pantalla: ajustes de las entradas del blog, con el interruptor, el número de entradas, el encabezado de la sección y la opción de pestaña nueva (interfaz en inglés)](../images/settings-blog.png)

## Enlaces a redes sociales

*Los editores pueden activar o desactivar la fila de iconos y gestionar la lista de enlaces. La posición, el tamaño, el estilo y el color de los iconos y la opción de pestaña nueva son solo para administradores.*

La sección de redes sociales muestra tus perfiles como una fila compacta de iconos. Solo aparecen las plataformas con URL.

| Ajuste | Qué hace |
|--------|----------|
| Iconos sociales | Activa o desactiva la fila de iconos. |
| Posición | **Debajo de la foto de perfil** o **Debajo de los enlaces principales**. |
| Tamaño de los iconos | Pequeño, mediano o grande. |
| Color de los iconos | **Monocromo (coincide con el color del texto)**, **Colores de marca** o **Color personalizado**. |
| Enlaces | Abrir los iconos en una pestaña nueva o en la misma. |

![Captura de pantalla: ajustes de enlaces sociales con las opciones de la fila de iconos y la lista (interfaz en inglés)](../images/settings-social.png)

En **Añadir una plataforma** elige una plataforma e introduce la URL de su perfil en la lista de tus enlaces sociales. Arrastra las filas o usa los botones de mover para el orden. Desmarca **Mostrar** para ocultar un icono sin borrarlo. Las filas sin URL no se guardan. Todos los iconos vienen incluidos en el plugin; las fuentes están en [Social icons](../../dev/social-icons.md) (en inglés).

## Aviso legal

*Solo para administradores.*

En **Legal** introduce la URL de tu aviso legal (Impressum) y de tu política de privacidad. Aparecen en el pie de página, encima de «Funciona con». Deja un campo vacío para ocultar el enlace. En algunos países, como Alemania, el aviso legal es obligatorio; consulta a un profesional del derecho.

## SEO

*Solo para administradores.*

![Captura de pantalla: aviso legal, SEO y los botones «Save Settings» y «View page» (interfaz en inglés)](../images/settings-legal-seo.png)

Por defecto la página puede aparecer en los resultados de búsqueda y el plugin añade título, descripción y etiquetas de vista previa social (Open Graph y Twitter Card). Para excluir la página de Google y Bing, marca **Excluir esta página de los motores de búsqueda (noindex)** en **SEO**.

En **Rendimiento**, **Modo limpio** evita que se carguen los estilos y scripts de otros plugins y del tema en esta página; solo quedan los archivos de este plugin y la barra de administración. Desactívalo si una herramienta de analítica o de consentimiento deja de funcionar. Está desactivado por defecto.

## Caché, plugins SEO y traducciones

- **Plugins de caché:** al guardar, el plugin vacía la página en WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache y Cache Enabler. Con otro plugin de caché, vacía tú mismo la caché de la página tras guardar.
- **Yoast SEO:** el plugin usa los filtros de Yoast, así que no hay etiquetas duplicadas. Un título, descripción o imagen social definidos en Yoast para la página tienen prioridad.
- **Otros plugins SEO** (Rank Math, AIOSEO, SEOPress, The SEO Framework): el plugin no imprime entonces sus propias etiquetas robots, descripción ni datos estructurados. Define «noindex» en ese plugin.
- **Traducciones:** el plugin está disponible en inglés, alemán (informal y formal), francés, español, ucraniano y chino (simplificado y tradicional). Sigue el idioma del sitio en **Ajustes → Generales**. Ayuda a traducir en [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/).

## Para administradores

Roles y capacidad, datos guardados, copia de seguridad, caché, gestión de plugins SEO y filtros como `guloli_social_platforms`, `guloli_social_meta_seo_plugin` y `guloli_design_roles` están en la [guía del administrador](../../admin/es/README.md).

## Preguntas frecuentes y ayuda

**¿Sustituye mi tema?** Solo en la página elegida. Las demás páginas conservan tu tema.

**¿Usa cookies?** No. No establece cookies y no carga fuentes, scripts ni imágenes de otros servidores.

**¿Es gratuito?** Sí, no hay versión de pago. Puedes apoyar el desarrollo con el enlace de donación de los ajustes.

**¿Qué pasa al desinstalarlo?** Al desactivarlo se conservan tus ajustes. Al eliminar el plugin se borran los ajustes guardados y los permisos que el plugin concedió a administradores y editores. Tus páginas e imágenes subidas se conservan.

**¿Dónde obtengo ayuda?** Pregunta en el [foro de soporte](https://wordpress.org/support/plugin/gulo-link-in-bio/). Informa de errores y deseos como [incidencias en GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues). Los problemas de seguridad se comunican en privado, como se describe en [SECURITY.md](../../../SECURITY.md).
