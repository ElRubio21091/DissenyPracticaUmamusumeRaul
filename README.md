# Umamusume: Pretty Derby · Pt05

**Autor:** Raul Rubio

> Versiones: la entrega de la PrjF1 (BDD `pt04_raul_rubio`) está marcada con la etiqueta de Git `pt04`. La rama `main` contiene la PrjF2 (BDD `pt05_raul_rubio`).

Web de personajes (characters) con registro, login y gestión de contenido propio.
Frontend con **Tailwind CSS (CDN)**; backend en **PHP + PDO + MySQL**.

## Puesta en marcha

1. Importar `sql/pt05_Raul_Rubio.sql` en phpMyAdmin (crea la BDD `pt05_raul_rubio` y las tablas).
2. *(Opcional)* Importar `sql/pt05_Raul_Rubio_dades_prova.sql`: crea el usuario normal `trainer` (contraseña `Trainer123`), el **administrador `admin` (contraseña `Admin1234`)** y 10 personajes de ejemplo.
3. Servir la carpeta con Apache/XAMPP en `C:\xampp\htdocs\ProjecteBackendDisseny\umamusume` (usuario `root`, sin contraseña, como pide el enunciado). Abrir `http://localhost/ProjecteBackendDisseny/umamusume/`. Esa ruta importa: las páginas de error del `.htaccess` la usan (ver [Seguridad del servidor](#seguridad-del-servidor-pt05)).
4. Las carpetas `uploads/characters/` y `uploads/avatars/` necesitan permiso de escritura (las imágenes que suben los usuarios).
5. Crear el `.env` en la raíz del proyecto con el contenido del `.txt` adjunto a la entrega (ver [Entrega de las claves](#entrega-de-las-claves)). `.env.example` es la plantilla con los mismos nombres. Lleva `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` (ver [Login con Google](#login-con-google-oauth-20)) y `RECAPTCHA_SITE_KEY` y `RECAPTCHA_SECRET_KEY` (ver [reCAPTCHA](#recaptcha-tras-3-intentos-fallidos)). Sin `.env` la web funciona igual: el botón de Google avisa de que no está configurado y, tras 3 intentos fallidos, el login se bloquea 15 minutos en vez de mostrar el captcha. Las líneas `DB_*` y `APP_DEBUG` pueden quedarse como están: si faltan, se usan `localhost` / `pt05_raul_rubio` / `root` sin contraseña y los errores no se muestran en pantalla.
6. *(Recomendado)* Activar en `C:\xampp\php\php.ini` las 3 líneas de [php.ini](#phpini-configuración-global) y reiniciar Apache.

**Requisitos:** PHP 8 con las extensiones `pdo_mysql`, `mbstring` y `fileinfo` (XAMPP las trae activadas) y MySQL/MariaDB.
**Se necesita conexión a internet**: Tailwind CSS y la tipografía (Google Fonts) se cargan por CDN.
Las imágenes de los personajes de prueba están en `assets/img/characters/` (incluidas en el repositorio). Solo se ignora el contenido de `uploads/characters/` y `uploads/avatars/`, que son las imágenes que suben los usuarios mientras usan la web.

## Qué hace

| Requisito del enunciado | Cómo está resuelto |
|---|---|
| Home pública, sin opciones de insertar/editar/borrar | `index.php` lista todos los personajes a cualquiera. Los botones *Edit/Delete* solo se pintan si `usuari_id` coincide con el usuario logueado. |
| Opción de logarse o registrarse en la Home | Botón *Login/Register* en la cabecera (cambia por *New character / usuario / Logout* al iniciar sesión). |
| Login y registro contra la BDD | `login.php`, `register.php` y `controlador/auth.php`. Se puede entrar con usuario **o** email. |
| Login con OAuth | Botón de Google en login y registro (`oauth_google.php` → Google → `oauth_callback.php`). Flujo *Authorization Code* con `state` y PKCE, hecho a mano con cURL. |
| Comprobar si el usuario ya existe | `existeUsername()` / `existeEmail()` antes de insertar, y además `UNIQUE` en la BDD por si dos registros llegan a la vez (se captura el error 23000). |
| Contraseña pedida dos veces | Campo *Repeat password* y comprobación de que coinciden. |
| Fortaleza de la contraseña | Mínimo 8 caracteres, con mayúscula, minúscula y número (`validarFortalezaPassword()`). Máximo 72 (límite de bcrypt). |
| Contraseña encriptada | `password_hash()` al registrar y `password_verify()` al entrar. Nunca se guarda en claro. |
| Mantener datos del formulario si hay error | Se devuelven usuario y email. **Las contraseñas no se devuelven al HTML a propósito**: reescribirlas en el `value` las expone en el código fuente de la página. |
| Sesión activa al menos 40 min | Sesión de **45 min de inactividad**, renovada en cada petición (`config/sesion.php`). |
| Remember me (Pt05) | Casilla *Remember me (30 days)* en el login. Ver [Remember me](#remember-me-pt05). |
| reCAPTCHA tras 3 intentos fallidos | reCAPTCHA v2 ("No soy un robot"). Los intentos se cuentan en la BDD. Ver [reCAPTCHA](#recaptcha-tras-3-intentos-fallidos). |
| Editar solo los posts propios | Doble control: la vista solo muestra los botones al autor, el controlador comprueba la autoría y las consultas `UPDATE`/`DELETE` incluyen `AND usuari_id = :u`. Aunque alguien forzara la URL, el SQL no tocaría posts ajenos. |
| Paginación (de la Pt03) | 10 por página (2 filas × 5, como el diseño), página por defecto 1, `Anterior`/`Següent` deshabilitados en los extremos, y dos `div` (`#articles` y `#paginacio`). Funciona junto con el buscador. |
| Ordenación y posts por página (Pt05) | Desplegables *Sort by* (más nuevos, más antiguos, A→Z, Z→A) y *Per page* (5, 10, 15, 20) en la Home. Ver [Ordenación y posts por página](#ordenación-y-posts-por-página-pt05). |
| Editar perfil (Pt05) | *My profile* (`perfil.php`, enlace en el nombre de la cabecera): avatar, username y email con los datos actuales ya rellenados. Ver [Editar perfil](#editar-perfil-pt05). |
| Usuario administrador (Pt05) | `admin` / `Admin1234`: *Manage users* para borrar usuarios; sus personajes pasan al admin. Ver [Usuario administrador](#usuario-administrador-pt05). |
| Seguridad del servidor (Pt05) | `.htaccess` (páginas de error, sin listado, bloqueo de IP, ficheros y carpetas internas → 403, anti-hotlinking, cabeceras), `WEBS_AUTORIZADAS` en `config/config.php`, credenciales en `.env` y `open_basedir` en `php.ini`. Ver [Seguridad del servidor](#seguridad-del-servidor-pt05). |
| Barra de búsqueda (Pt05) | Busca en el nombre y en el voice actor, y **mantiene lo buscado** (también al volver a la Home). Ver [Barra de búsqueda](#barra-de-búsqueda-pt05). |
| Formulario de crear / editar | `personaje_form.php`: nombre, VA, descripción e imagen principal, más los datos opcionales de *General info* (frase, cumpleaños, altura, peso) y la gestión de **outfits** (renombrar, cambiar imagen, borrar y añadir hasta 3 nuevos por envío, máximo 10 por personaje). Todo se guarda en una transacción; si algo falla, se deshacen los cambios y las imágenes recién subidas. **Rediseño (Pt05):** al entrar solo se ven los campos obligatorios; *Additional info* abre los opcionales a la derecha (el bloque obligatorio se desliza a la izquierda, mientras el título, *Additional outfits* y *Create* se quedan quietos, con una transición de 0,35 s, desactivada si el sistema pide reducir movimiento) y *Additional outfits* abre los outfits debajo, de uno en uno (cada outfit rellenado se encoge en una tarjeta con miniatura). Se abren solos al editar si tienen datos o si hay errores. El título, los campos y los botones (incluido *Create*) empiezan en el mismo borde izquierdo. Es mejora progresiva (`assets/js/personaje_form.js`): sin JavaScript se ve todo abierto y funciona igual. |
| Foco de teclado visible | Regla global `:focus-visible` en `includes/head.php`: doble anillo, blanco pegado al elemento y negro por fuera, para que destaque sobre cualquier fondo (el azul de la cabecera, el lila de los botones o el fondo claro). Solo aparece al navegar con teclado, no al hacer clic. |
| Detalle del personaje | `personaje.php`: carrusel de outfits accesible (botones reales, `aria-live`), VA, frase, General Info y descripción. |
| Funciones | Toda la lógica está en funciones (`modelo/`, `controlador/`, `config/`). |
| Git | Repositorio Git. Cada fichero lleva mi nombre y el código está comentado. |

## Usuario administrador (Pt05)

**Credenciales:** usuario `admin`, contraseña `Admin1234` (se crea con `sql/pt05_Raul_Rubio_dades_prova.sql`).

- La tabla `usuaris` tiene la columna `admin` (`1` = administrador, `0` = usuario normal).
- El administrador ve el enlace **Manage users** (`admin_usuarios.php`): lista de usuarios con su email, nº de personajes y fecha de registro, y un botón para borrarlos.
- **Seguridad:** el permiso se comprueba en el servidor en cada petición (`exigirAdmin()`), consultando la BDD y no la sesión. El borrado solo acepta POST con token CSRF. Un administrador nunca se puede borrar: ni a sí mismo, ni a otro (`DELETE ... WHERE id = :u AND admin = 0`).

### ¿Qué pasa con los personajes de un usuario borrado?
**Pasan a ser del administrador que lo borra.** Se descartaron las otras dos opciones:

| Opción | Por qué no |
|---|---|
| Borrarlos con el usuario (`ON DELETE CASCADE`) | Se perdería contenido de la web que otros usuarios pueden estar viendo. |
| Dejarlos sin dueño (`usuari_id = NULL`) | Nadie podría editarlos ni borrarlos, y habría que cambiar la BDD y todas las consultas de autoría. |

Se hace en una **transacción** (`borrarUsuarioPasandoPersonajes()`): primero `UPDATE articles SET usuari_id = admin`, después `DELETE` del usuario. Si el usuario no se puede borrar, se hace `rollBack()` y los personajes vuelven a su dueño. El orden importa: si se borrara primero el usuario, el `ON DELETE CASCADE` de la tabla `articles` se llevaría sus personajes.

## Login con Google (OAuth 2.0)

**Configuración (una vez):**
1. En [Google Cloud Console](https://console.cloud.google.com/) → *APIs & Services* → *OAuth consent screen*: tipo *External*, y añadir tu cuenta como *test user*.
2. *Credentials* → *Create credentials* → *OAuth client ID* → *Web application*.
   *Authorized redirect URI*: `http://localhost/ProjecteBackendDisseny/umamusume/oauth_callback.php` (tiene que ser idéntica a la de `.env`).
3. Copiar `.env.example` a `.env` y pegar el *Client ID* y el *Client secret*.

**Cómo funciona:**
1. `oauth_google.php` genera un `state` aleatorio y un `code_verifier` (PKCE), los guarda en la **sesión** y redirige a Google.
2. Google devuelve al usuario a `oauth_callback.php?code=...&state=...`. Si el `state` no coincide con el de la sesión, se rechaza (protección CSRF). El `state` solo vale para un intento.
3. El servidor cambia el `code` por un *access token* (con el `client_secret` y el `code_verifier`) y pide el perfil: `sub`, `email`, `email_verified`, nombre.
4. Con el perfil (`controlador/oauth.php`):
   - si ya hay un usuario con ese `google_id` → entra;
   - si hay una cuenta local con el mismo email **y Google dice que está verificado** → se vincula (`google_id`) y entra;
   - si no → se crea la cuenta con un *username* generado del nombre (`maria_jose`, `maria_jose2`...) y `password_hash = NULL`.
5. Se llama al mismo `loguearUsuario()` que el login normal, así que la sesión de 45 min, la regeneración del id y las cookies funcionan igual.

**Decisiones:**
- Sin librerías (Composer): así se ve el flujo completo y la práctica sigue funcionando con solo XAMPP.
- Las credenciales van en `.env` (en `.gitignore`), nunca en el código. Solo se sube `.env.example` como plantilla vacía; las claves se entregan aparte (ver [Entrega de las claves](#entrega-de-las-claves)).
- Las cuentas creadas con Google no tienen contraseña local: el login por formulario las rechaza con el mismo mensaje genérico.
- `CURLOPT_SSL_VERIFYPEER` activado: el servidor comprueba que habla con Google de verdad.

## Sesiones y cookies: cuándo uso cada una

- **Sesión (servidor)** para todo lo que no debe poder tocar el usuario: quién está logueado, el token CSRF y los mensajes de aviso. Solo viaja un identificador opaco en la cookie `PHPSESSID`
  (`HttpOnly`, `SameSite=Lax`, y `Secure` si hay HTTPS). Al iniciar sesión se regenera el id (evita *session fixation*).
- **Cookie (navegador)** solo para algo no sensible que debe sobrevivir al cierre de sesión: `ultimo_usuario` guarda el nombre de usuario 30 días para rellenar el login, y `sort` / `per_page` guardan la preferencia del listado 30 días.
  **Nunca** se guarda en una cookie la contraseña, su hash ni el id del usuario. La única cookie que da acceso es la de *Remember me*, que lleva un token aleatorio de un solo uso (ver [Remember me](#remember-me-pt05)).
- El `state` y el `code_verifier` de OAuth van en **sesión**: si fueran en cookie, el propio navegador podría leerlos o cambiarlos.

## Remember me (Pt05)

Si se marca la casilla al hacer login, el usuario entra solo durante **30 días** aunque cierre el navegador o caduque la sesión de 45 min.

**Cómo funciona (patrón *selector + validator*):**
1. Al hacer login se generan dos valores aleatorios con `random_bytes()`: el **selector** (para buscar) y el **validator** (el secreto).
2. La cookie `remember_me` (`HttpOnly`, `SameSite=Lax`) guarda `selector:validator`. En la tabla `remember_tokens` solo se guarda el selector y el **hash SHA-256 del validator**, con su fecha de caducidad.
3. Si llega alguien sin sesión pero con la cookie, se busca el selector, se comprueba que no haya caducado y se compara el hash con `hash_equals()`. Si es correcto, se le loguea.
4. **Rotación:** cada token se usa una sola vez. Al entrar se borra y se crea uno nuevo, así una cookie robada deja de servir en cuanto se usa.
5. El logout borra el token de la BDD y la cookie. Si se borra el usuario, sus tokens se borran solos (`ON DELETE CASCADE`).

**Por qué así y no de otra forma:**
- No se guarda el `id` del usuario en la cookie: el usuario puede modificar sus cookies y entraría como otro.
- No se guarda la contraseña ni su hash en la cookie: si se robara la cookie, se tendría la contraseña.
- En la BDD solo está el hash del validator: si alguien robara la BDD, no podría fabricar cookies válidas. Se usa SHA-256 y no `password_hash()` porque el validator ya es aleatorio y largo; un hash lento solo hace falta contra contraseñas que inventan las personas.
- La caducidad la calcula y la comprueba MySQL (`NOW() + INTERVAL 30 DAY`), para no depender de la zona horaria de PHP.

**Login con Google:** el *Remember me* solo se ofrece en el login con usuario y contraseña. Google ya mantiene su propia sesión, así que volver a entrar con Google es un solo clic.

## Editar perfil (Pt05)

El nombre de usuario de la cabecera (con su avatar, o la inicial si no tiene) es un enlace a **My profile** (`perfil.php`). El formulario sale con los datos actuales ya rellenados.

| Tipo de cuenta | Qué puede cambiar |
|---|---|
| Con contraseña (registro normal) | Avatar, username y email |
| Creada con Google (sin contraseña) | Avatar y username. El email lo gestiona Google |

- **Cambiar el email pide la contraseña actual** (`password_verify`). Si alguien se deja la sesión abierta, otra persona no puede poner su email y quedarse con la cuenta. El avatar y el username no la piden.
- **Siempre sobre el usuario de la sesión** (`usuarioId()`): el formulario no lleva id, y si se añade uno a mano se ignora.
- **Validación reutilizada** del registro (`errorUsername()`, `errorEmail()`) y de las imágenes (`validarImagenSubida()`: contenido real, máx. 2 MB, JPG/PNG/WEBP).
- **Duplicados:** se comprueba que el username o el email no los use **otro** usuario (`... AND id <> :id`). Si dos personas lo guardan a la vez, el `UNIQUE` de la BDD lanza el error 23000 y se muestra un aviso en vez de fallar.
- **Avatar:** se guarda en `uploads/avatars/` con nombre aleatorio. El antiguo se borra del disco **después** de guardar en la BDD; si la BDD falla, se borra el nuevo para no dejar ficheros sueltos. También se borra al quitarlo (*Remove avatar*) y cuando el admin borra al usuario.
- **Después de guardar** se actualiza el username en la sesión (la cabecera lo lee de ahí) y en la cookie `ultimo_usuario`, y se hace POST → redirect → GET con un aviso.
- **Vista previa** del avatar con JavaScript (`assets/js/perfil.js`). Sin JS funciona igual.

Decisión: no se incluye cambiar la contraseña, para mantener el perfil sencillo (avatar, username y email).

## Barra de búsqueda (Pt05)

- **Dónde busca:** en el **nombre** y en el **voice actor**, lo que se ve en la tarjeta de la Home. Es una búsqueda "contiene", sin distinguir mayúsculas: `titol LIKE '%texto%' OR va LIKE '%texto%'`.
- **Dos placeholders con el mismo valor** (`:q1`, `:q2`): con prepares reales (`ATTR_EMULATE_PREPARES = false`) no se puede repetir un mismo placeholder en la consulta. La condición está en una constante (`SQL_BUSQUEDA`) que usan el `COUNT(*)` y el listado, así el total y la paginación siempre cuadran.
- **Se mantiene lo buscado:**
  - El texto se queda en la caja y viaja en los enlaces de página y en el formulario de orden.
  - Además se guarda en la **sesión**: si entras en un personaje y vuelves a *Home*, sigue la misma búsqueda.
  - Prioridad: `?q=` de la URL → la de la sesión → ninguna. `?q=` vacío la borra.
  - Uso sesión y no cookie porque lo que alguien busca puede ser personal: se olvida al cerrar sesión o el navegador.
- **Siempre se ve que hay un filtro:** *"5 results for "ta"" · Clear search*, o *No characters match… · See all* si no hay resultados. Los dos enlaces van a `index.php?q=`, que borra la búsqueda guardada.
- **Seguridad:**
  - Prepared statements.
  - `%` y `_` escritos por el usuario se escapan (`escaparLike()`): buscar `%` no devuelve todo.
  - Máximo 100 caracteres (`maxlength` y `mb_substr` en el servidor).
  - Si llega un array (`?q[]=`) se ignora.
  - Al pintar se usa `e()`, para evitar XSS.

## Ordenación y posts por página (Pt05)

En la Home, al lado de *UMAMUSUME*, hay un formulario GET con dos desplegables y el botón *Apply*:

| Opción (`?orden=`) | Texto | `ORDER BY` |
|---|---|---|
| `newest` (por defecto) | Newest first | `data_creacio DESC, id DESC` |
| `oldest` | Oldest first | `data_creacio ASC, id ASC` |
| `az` | Name A→Z | `titol ASC, id ASC` |
| `za` | Name Z→A | `titol DESC, id DESC` |

Y `?por_pagina=` acepta 5, 10 (por defecto), 15 o 20: múltiplos de 5 porque la cuadrícula tiene 5 columnas.

- **Lista blanca.** `ORDER BY` no admite placeholders de PDO: un placeholder siempre es un *valor* (como `'titol'` entre comillas), no un nombre de columna. Por eso `sqlOrden()` (modelo) traduce cada clave a un texto SQL fijo con `match`. Lo que escribe el usuario nunca llega al SQL; cualquier otra cosa (`?orden=DROP TABLE…`) cae en el `default` (*newest*). El nº por página solo se acepta si está en `POR_PAGINA_OPCIONES` (`in_array` estricto) y se enlaza en el `LIMIT` con `bindValue(..., PDO::PARAM_INT)`.
- **Desempate por `id`.** Si dos personajes tienen la misma fecha o el mismo nombre, el `id` fija el orden y no saltan de una página a otra.
- **Se recuerda en cookies** `sort` y `per_page` (30 días, `HttpOnly`, `SameSite=Lax`). Prioridad: lo de la URL → lo de la cookie → el valor por defecto (`preferenciaListado()` en el controlador). La cookie también se valida, porque el usuario la puede editar. Uso cookie y no sesión porque es una preferencia no sensible que debe durar entre visitas, también sin login.
- **Todo viaja junto.** Los enlaces *Previous/Next* llevan búsqueda, orden y nº por página. El buscador manda el orden en campos ocultos y el formulario de orden manda la búsqueda. Al cambiar el orden o el nº por página se vuelve a la página 1.
- **Sin envío automático al cambiar el desplegable**, a propósito: cambiar de página sin pulsar nada desorienta a quien navega con teclado o lector de pantalla (WCAG 3.2.2). Hay que pulsar *Apply*.

## reCAPTCHA tras 3 intentos fallidos

Con **3 contraseñas incorrectas en los últimos 15 minutos** (para ese usuario **o** desde esa IP), el login muestra la casilla *"No soy un robot"* de **reCAPTCHA v2**.

**Cómo funciona:**
1. Cada contraseña incorrecta se guarda en la tabla `login_intentos` (lo que se escribió en el login, la IP y la fecha).
2. Si hay 3 o más fallos recientes, la vista pinta el widget con la **clave del sitio** (pública). El script de Google solo se carga en ese caso.
3. Al enviar, el servidor manda el token del widget a Google (`siteverify`) junto con la **clave secreta**, que nunca sale del servidor (`config/recaptcha.php`, reutilizando `httpJson()` de OAuth).
4. Si el captcha es necesario y no es válido, **ni siquiera se comprueba la contraseña**: un robot no puede saber si ha acertado.
5. Al entrar bien se borran los fallos de ese usuario (por su username y por su email).

**Decisiones:**
- **Los intentos se cuentan en la BDD, no en la sesión:** un robot puede borrar su cookie de sesión y empezar de cero, pero no puede borrar las filas de la BDD.
- **Por usuario y por IP:** por usuario se protege una cuenta aunque el atacante cambie de IP; por IP se frena a quien prueba muchas cuentas desde el mismo sitio.
- **La IP es `REMOTE_ADDR`:** cabeceras como `X-Forwarded-For` las puede inventar el cliente.
- **Al entrar bien solo se borran los fallos del usuario, no los de la IP:** si no, un atacante podría entrar con su propia cuenta para poner a cero el contador de su IP.
- **Sin FK hacia `usuaris`:** también hay que contar los intentos con usuarios que no existen.
- **Fail closed:** si no hay claves en el `.env` o Google no responde, no se deja pasar. Sin claves, tras 3 fallos el login se bloquea 15 minutos.
- **Solo en el login con usuario y contraseña:** el login con Google ya tiene sus propias protecciones.

## Base de datos (`pt05_raul_rubio`)

- `usuaris` (`id`, `username` UNIQUE, `email` UNIQUE, `password_hash` (NULL en cuentas creadas con Google), `google_id` UNIQUE (NULL si nunca ha entrado con Google), `admin` (1 = administrador), `avatar` (ruta en `uploads/avatars/`, NULL = se ve la inicial), `data_registre`)
- `articles` (`id`, `usuari_id` FK → `usuaris.id` con `ON DELETE CASCADE`, `titol`, `cos`, `va`, `imatge`, `data_creacio`, y opcionales: `height`, `frase`, `anniversary`, `weight`)
- `outfits` (`id`, `article_id` FK → `articles.id` con `ON DELETE CASCADE`, `nom`, `imatge`, `ordre`): los trajes que se ven en el carrusel de `personaje.php`
- `remember_tokens` (`id`, `usuari_id` FK → `usuaris.id` con `ON DELETE CASCADE`, `selector` UNIQUE, `validator_hash`, `expira`): los tokens de *Remember me* (Pt05)
- `login_intentos` (`id`, `identificador`, `ip`, `fecha`): intentos de login fallidos, para el reCAPTCHA. Sin FK a propósito

Un *article* es un personaje: `titol` = nombre, `cos` = descripción. `va` (doblador) e `imatge` son campos extra que pedía el diseño.

## Seguridad del servidor (Pt05)

Como se dijo en clase, la configuración de seguridad de Apache va en el **`.htaccess`**; la de PHP que solo se puede poner globalmente, en el **`php.ini`**; los secretos, en el **`.env`**; y la configuración no secreta de la aplicación, en un **fichero PHP de config**.

### `.htaccess` (raíz del proyecto)

| Medida | Directiva | Por qué |
|---|---|---|
| Fichero de arranque | `DirectoryIndex index.php` | Al pedir la carpeta se sirve la Home. |
| Sin listado de carpetas | `Options -Indexes` | XAMPP enseña la lista de ficheros de una carpeta sin index (p. ej. `uploads/`). Ahora: 403. |
| Páginas de error propias | `ErrorDocument 403/404 → error.php`, `500 → error500.html` | Con el estilo de la web y sin datos técnicos. La 500 es HTML estático: si falla PHP, una página en PHP también podría fallar. |
| Bloquear una IP o rango | `Require not ip 203.0.113.0/24` dentro de `<RequireAll>` | Rango "de ejemplo" reservado para documentación (RFC 5737): se ve cómo se hace sin bloquear a nadie real. |
| Ficheros sensibles | `<FilesMatch>` → `Require all denied` | `.env`, `.gitignore`, `.htaccess`, `*.sql`, `*.md`, `*.log`… → 403. |
| Carpetas internas | `RewriteRule ^(\.git\|\.notas\|sql\|config\|modelo\|controlador\|includes)(/\|$) - [F]` | Solo se piden por URL las páginas de la raíz, `assets/` y `uploads/`. El resto lo carga PHP con `require`. |
| Anti-hotlinking | `RewriteCond %{HTTP_REFERER}` + `[F]` en `.jpg/.png/.gif/.webp/.svg` | Otra web no puede poner nuestras imágenes en su página (gastando nuestro ancho de banda). Se permite el Referer vacío y el de `localhost` / `127.0.0.1`. El Referer se puede falsificar: protege frente a otras webs, no frente a quien descarga a mano. |
| Cabeceras de seguridad | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, sin `X-Powered-By` | No adivinar tipos de fichero, nada de iframes de otras webs (*clickjacking*), no filtrar URLs completas (con la búsqueda) a otras webs, no decir la versión de PHP. |
| Sin firma | `ServerSignature Off` | Las páginas de error de Apache no muestran su versión. |
| Redirecciones (comentadas) | `Redirect 301`, quitar `www.`, HTTP → HTTPS (+ HSTS) | Explicadas en el fichero. En localhost no hay `www` ni certificado real; en producción se activarían (Let's Encrypt). |

`uploads/.htaccess` añade que en la carpeta de subidas **nunca se ejecute PHP**.

### `config/config.php` (no secreto, sí va a GitHub)

- **`WEBS_AUTORIZADAS = ['localhost', '127.0.0.1']`.** `bootstrap.php` corta con **400** cualquier petición cuya cabecera `Host` no esté en la lista. El `Host` lo manda el navegador y se puede falsificar; como la URL de vuelta del login con Google se construye con él, un `Host` falso podría mandar al usuario a otra web (*Host header injection*). Para entrar con otro nombre o IP, se añade a la lista.
- **`APP_DEBUG`** (del `.env`): solo con `APP_DEBUG=1` se enseñan los errores en pantalla; si no, `display_errors` se pone a 0 con `ini_set` y van solo al log.

### `.env` (secretos)

- **Credenciales de la BDD:** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, leídas en `config/conexion.php`. Si no están, se usan las del enunciado (`localhost` / `pt05_raul_rubio` / `root` / sin contraseña). Así se puede poner una contraseña a MySQL sin tocar el código.
- La función `env()` está en `config/env.php`. La usan la conexión, el modo debug, Google y el reCAPTCHA.
- El `.env` está en `.gitignore` y no se sube a GitHub.

### Entrega de las claves

En GitHub, `.env.example` es solo una **plantilla**: los nombres de las variables, sin las claves.
El `.env` completo (con las claves de Google y reCAPTCHA) se entrega **aparte, en un fichero `.txt` adjunto a la entrega**, solo para el profesorado. Para evaluar: crear en la raíz del proyecto un fichero llamado `.env` y pegar en él todo el contenido del `.txt` (o renombrar el `.txt` a `.env`).

Así los secretos nunca pasan por Git. Lo que se sube a un repositorio queda en su historial aunque después se borre.

### `php.ini` (configuración global)

El `php.ini` no está en el repositorio (es de cada XAMPP) y afecta a **todas** las webs del servidor. Cambios recomendados en `C:\xampp\php\php.ini`, y después **reiniciar Apache**:

```ini
open_basedir = "C:/xampp/htdocs/ProjecteBackendDisseny/umamusume;C:/xampp/tmp"
expose_php = Off
display_errors = Off
```

- **`open_basedir`:** PHP solo puede abrir ficheros de estas carpetas (`include`, `file()`, `move_uploaded_file`, `unlink`…). Si hubiera un fallo que dejara elegir qué fichero leer, no podría salir del proyecto (p. ej. `C:/xampp/passwords.txt`). `C:/xampp/tmp` hace falta porque ahí van las **sesiones** y las **subidas temporales**. Es el mínimo imprescindible (*mínimo privilegio*). Probado: login, subidas, borrado de imágenes, login con Google y reCAPTCHA siguen funcionando (cURL lee sus certificados por su cuenta, sin pasar por `open_basedir`).
- **`expose_php = Off`:** no se anuncia la versión de PHP.
- **`display_errors = Off`:** los errores no salen en pantalla. A diferencia del `ini_set` de `config.php`, también oculta los errores de sintaxis.

**Límites conocidos:**
- La cabecera `Server: Apache/2.4.x (Win64) PHP/8.x` solo se puede recortar en `httpd.conf` (`ServerTokens Prod`), no en el `.htaccess`.
- `ErrorDocument 500` cubre los errores de Apache; si PHP falla después de empezar a enviar la página, Apache ya no puede cambiarla.

## Seguridad (decisiones)

- **Inyección SQL:** todas las consultas son Prepared Statements con `ATTR_EMULATE_PREPARES = false`. Los comodines `%` y `_` del buscador se escapan.
- **XSS:** todo lo que viene de usuarios o BDD se imprime con `e()` (`htmlspecialchars`).
- **CSRF:** token en todos los formularios POST. Login, registro, crear, editar, borrar y logout lo comprueban. Borrar y logout solo aceptan POST (un enlace no puede borrar nada).
- **Subida de imágenes:** se valida el contenido real con `finfo` + `getimagesize` (no la extensión del cliente), máximo 2 MB, solo JPG/PNG/WEBP, nombre aleatorio, y `uploads/.htaccess` prohíbe ejecutar PHP en esa carpeta. Al borrar o reemplazar un personaje (o un avatar) se borra su imagen anterior, pero nunca las de `assets/`.
- **Login:** mismo mensaje si falla el usuario o la contraseña, para no revelar qué usuarios existen.

## Estructura

```
index.php, login.php, register.php, logout.php   → páginas (solo vista + llamada al controlador)
oauth_google.php, oauth_callback.php             → inicio y retorno del login con Google
personaje.php, personaje_form.php, personaje_borrar.php
perfil.php                                       → editar el perfil
admin_usuarios.php, admin_usuario_borrar.php     → gestión de usuarios (admin)
error.php, error500.html                         → páginas de error (ErrorDocument)
.htaccess     seguridad de Apache (uploads/.htaccess: sin PHP en las subidas)
config/       config.php (WEBS_AUTORIZADAS, debug) · env.php (lee el .env) · conexion.php (PDO)
              sesion.php (sesión, cookies, flash, CSRF) · oauth.php (Google) · recaptcha.php
modelo/       usuarios.php · personajes.php (consultas SQL)
controlador/  auth.php · oauth.php · personajes.php · perfil.php · admin.php · validacions.php (lógica)
.env.example  plantilla de secretos (Google, reCAPTCHA, BDD, debug), sin valores; el .env real no se sube
includes/     head, header, footer, logo, social, flash, helpers, bootstrap (piezas de vista)
assets/       img/ (logo, personajes de prueba) · js/ (formulario de personaje, perfil, selector de ficheros)
sql/          esquema y datos de prueba
uploads/      imágenes subidas por usuarios (characters/, avatars/)
```

## Pendiente / no incluido

- Recuperación de contraseña (opcional en el enunciado): no implementada.
- De los botones de redes sociales solo funciona Google; Reddit, Facebook y X son decorativos.
- El enlace *Fan letters* de la cabecera lleva a una página "Coming soon": la sección aún no está hecha.
