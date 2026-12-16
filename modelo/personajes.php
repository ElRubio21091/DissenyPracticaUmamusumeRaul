<?php
/**
 * Autor: Raul Rubio - Pt04
 * personajes.php (modelo)
 * Consultas sobre la tabla `articles` (cada artículo es un character).
 * Todas con Prepared Statements. Las operaciones de modificar y borrar
 * incluyen `usuari_id` en el WHERE: así la propiedad se comprueba en la propia consulta.
 */

require_once __DIR__ . '/../config/conexion.php';

/**
 * Condición de búsqueda: el texto puede estar en el nombre o en el voice actor (lo que se ve en la tarjeta).
 * Dos placeholders distintos (:q1, :q2) aunque lleven el mismo valor: con prepares reales
 * (ATTR_EMULATE_PREPARES = false) no se puede repetir el mismo nombre de placeholder en una consulta.
 * La usan contarPersonajes() y listarPersonajesPaginado(), así el total y la página siempre coinciden.
 */
const SQL_BUSQUEDA = '(titol LIKE :q1 OR va LIKE :q2)';

/** Valores para SQL_BUSQUEDA: % delante y detrás = "contiene" (con % y _ del usuario escapados). */
function valoresBusqueda(string $busqueda): array
{
    $patron = '%' . escaparLike($busqueda) . '%';
    return [':q1' => $patron, ':q2' => $patron];
}

/** Total de personajes; si hay búsqueda, solo los que coinciden en el nombre o el VA. */
function contarPersonajes(string $busqueda = ''): int
{
    $stmt = getConexion()->prepare('SELECT COUNT(*) FROM articles WHERE ' . SQL_BUSQUEDA);
    $stmt->execute(valoresBusqueda($busqueda));
    return (int) $stmt->fetchColumn();
}

/**
 * Trozo de ORDER BY para cada orden permitido.
 * ORDER BY no admite placeholders de PDO (solo sirven para valores, no para nombres de columna),
 * así que nunca se concatena lo que llega del usuario: se elige uno de estos textos fijos (lista blanca).
 * El id final es el desempate: con la misma fecha o el mismo nombre el orden no cambia entre páginas.
 */
function sqlOrden(string $orden): string
{
    return match ($orden) {
        'oldest' => 'data_creacio ASC, id ASC',
        'az'     => 'titol ASC, id ASC',
        'za'     => 'titol DESC, id DESC',
        default  => 'data_creacio DESC, id DESC',   // newest
    };
}

/**
 * Personajes de una página. LIMIT/OFFSET se enlazan como INT
 * (con prepares reales MySQL no acepta LIMIT '10').
 */
function listarPersonajesPaginado(string $busqueda, int $limite, int $desplazamiento, string $orden = 'newest'): array
{
    $sql = 'SELECT id, usuari_id, titol, va, imatge
            FROM articles
            WHERE ' . SQL_BUSQUEDA . '
            ORDER BY ' . sqlOrden($orden) . '
            LIMIT :limite OFFSET :desplazamiento';
    $stmt = getConexion()->prepare($sql);
    // bindValue uno a uno (y no execute([...])) porque LIMIT/OFFSET necesitan PDO::PARAM_INT
    foreach (valoresBusqueda($busqueda) as $placeholder => $valor) {
        $stmt->bindValue($placeholder, $valor);
    }
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Un personaje con el nombre de su autor (o false si no existe). */
function obtenerPersonaje(int $id): array|false
{
    $stmt = getConexion()->prepare(
        'SELECT a.*, u.username AS autor
         FROM articles a JOIN usuaris u ON u.id = a.usuari_id
         WHERE a.id = :id'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

/** Outfits de un personaje, en el orden indicado por `ordre` (para el carrusel del detalle). */
function obtenerOutfits(int $articleId): array
{
    $stmt = getConexion()->prepare(
        'SELECT id, nom, imatge FROM outfits WHERE article_id = :id ORDER BY ordre ASC, id ASC'
    );
    $stmt->execute([':id' => $articleId]);
    return $stmt->fetchAll();
}

/** Valor de texto vacío -> NULL (las columnas opcionales de la BDD admiten NULL). */
function textoONull(string $valor): ?string
{
    return $valor === '' ? null : $valor;
}

/**
 * Inserta un personaje. $extra trae frase, anniversary, height y weight (opcionales, '' = sin dato).
 * Devuelve el id generado.
 */
function crearPersonaje(int $usuarioId, string $titol, string $cos, string $va, ?string $imatge, array $extra): int
{
    $pdo  = getConexion();
    $stmt = $pdo->prepare(
        'INSERT INTO articles (usuari_id, titol, cos, va, imatge, frase, anniversary, height, weight)
         VALUES (:u, :titol, :cos, :va, :imatge, :frase, :anniversary, :height, :weight)'
    );
    $stmt->execute([
        ':u' => $usuarioId, ':titol' => $titol, ':cos' => $cos, ':va' => $va, ':imatge' => $imatge,
        ':frase' => textoONull($extra['frase']), ':anniversary' => textoONull($extra['anniversary']),
        ':height' => $extra['height'] === '' ? null : (int) $extra['height'], ':weight' => textoONull($extra['weight']),
    ]);
    return (int) $pdo->lastInsertId();
}

/**
 * Modifica un personaje SOLO si pertenece al usuario.
 * Si $imatge es null no se toca la imagen actual. Los campos de $extra se guardan siempre
 * (así se puede vaciar un dato dejando el campo en blanco).
 */
function modificarPersonaje(int $id, int $usuarioId, string $titol, string $cos, string $va, ?string $imatge, array $extra): bool
{
    $sql = 'UPDATE articles SET titol = :titol, cos = :cos, va = :va,
                   frase = :frase, anniversary = :anniversary, height = :height, weight = :weight'
         . ($imatge !== null ? ', imatge = :imatge' : '')
         . ' WHERE id = :id AND usuari_id = :u';
    $params = [
        ':titol' => $titol, ':cos' => $cos, ':va' => $va, ':id' => $id, ':u' => $usuarioId,
        ':frase' => textoONull($extra['frase']), ':anniversary' => textoONull($extra['anniversary']),
        ':height' => $extra['height'] === '' ? null : (int) $extra['height'], ':weight' => textoONull($extra['weight']),
    ];
    if ($imatge !== null) {
        $params[':imatge'] = $imatge;
    }
    $stmt = getConexion()->prepare($sql);
    $stmt->execute($params);
    // rowCount() es 0 si no hubo cambios; la propiedad ya se comprobó antes en el controlador
    return true;
}

/**
 * Borra un personaje SOLO si pertenece al usuario. true si se borró.
 * También borra sus outfits explícitamente (por si la BDD no tuviera el ON DELETE CASCADE).
 */
function borrarPersonaje(int $id, int $usuarioId): bool
{
    $pdo = getConexion();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('DELETE FROM articles WHERE id = :id AND usuari_id = :u');
        $stmt->execute([':id' => $id, ':u' => $usuarioId]);
        $borrado = $stmt->rowCount() > 0;
        if ($borrado) {
            $pdo->prepare('DELETE FROM outfits WHERE article_id = :id')->execute([':id' => $id]);
        }
        $pdo->commit();
        return $borrado;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Siguiente posición libre en el carrusel de un personaje. */
function siguienteOrdreOutfit(int $articleId): int
{
    $stmt = getConexion()->prepare('SELECT COALESCE(MAX(ordre), 0) + 1 FROM outfits WHERE article_id = :id');
    $stmt->execute([':id' => $articleId]);
    return (int) $stmt->fetchColumn();
}

/** Añade un outfit a un personaje. */
function crearOutfit(int $articleId, string $nom, string $imatge, int $ordre): void
{
    $stmt = getConexion()->prepare(
        'INSERT INTO outfits (article_id, nom, imatge, ordre) VALUES (:a, :nom, :imatge, :ordre)'
    );
    $stmt->execute([':a' => $articleId, ':nom' => $nom, ':imatge' => $imatge, ':ordre' => $ordre]);
}

/** Cambia el nombre (y la imagen, si $imatge no es null) de un outfit del personaje indicado. */
function modificarOutfit(int $id, int $articleId, string $nom, ?string $imatge): void
{
    $sql = 'UPDATE outfits SET nom = :nom' . ($imatge !== null ? ', imatge = :imatge' : '')
         . ' WHERE id = :id AND article_id = :a';
    $params = [':nom' => $nom, ':id' => $id, ':a' => $articleId];
    if ($imatge !== null) {
        $params[':imatge'] = $imatge;
    }
    getConexion()->prepare($sql)->execute($params);
}

/** Borra un outfit del personaje indicado. */
function borrarOutfit(int $id, int $articleId): void
{
    getConexion()->prepare('DELETE FROM outfits WHERE id = :id AND article_id = :a')
        ->execute([':id' => $id, ':a' => $articleId]);
}

/** Escapa % y _ para que el usuario no pueda usarlos como comodines en el LIKE. */
function escaparLike(string $texto): string
{
    return addcslashes($texto, '%_\\');
}
