-- Raul Rubio - Pt05 (Umamusume: Pretty Derby)
-- Esquema de la BDD (sin datos). Importar a nivel de servidor en phpMyAdmin.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS `pt05_raul_rubio`;
CREATE DATABASE IF NOT EXISTS `pt05_raul_rubio` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pt05_raul_rubio`;

-- --------------------------------------------------------
-- Tabla `usuaris`: usuarios registrados
-- --------------------------------------------------------
CREATE TABLE `usuaris` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,      -- resultado de password_hash(), nunca la contraseña en claro.
                                                  -- NULL si la cuenta se creó con Google (no tiene contraseña local)
  `google_id` varchar(255) DEFAULT NULL,          -- identificador "sub" de Google (login OAuth), NULL si nunca ha entrado con Google
  `admin` tinyint(1) NOT NULL DEFAULT 0,          -- 1 = administrador (puede borrar usuarios), 0 = usuario normal
  `avatar` varchar(255) DEFAULT NULL,             -- ruta de la foto de perfil (uploads/avatars/...), NULL = sin avatar (se ve la inicial)
  `data_registre` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email` (`email`),
  UNIQUE KEY `uq_google_id` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla `articles`: los "posts" (characters)
--   titol = nombre del personaje, cos = descripcion
--   height (cm), frase (frase del personaje), anniversary (cumpleaños, texto libre)
--   y weight (texto libre) se muestran en la pantalla de detalle; todos son opcionales
-- --------------------------------------------------------
CREATE TABLE `articles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuari_id` int(11) NOT NULL,                   -- autor del post
  `titol` varchar(100) NOT NULL,
  `cos` text NOT NULL,
  `va` varchar(100) NOT NULL,                     -- voice actor
  `imatge` varchar(255) DEFAULT NULL,             -- ruta relativa de la imagen (puede ser NULL)
  `data_creacio` timestamp NOT NULL DEFAULT current_timestamp(),
  `height` smallint(5) unsigned DEFAULT NULL,     -- altura en cm
  `frase` varchar(255) DEFAULT NULL,
  `anniversary` varchar(30) DEFAULT NULL,         -- cumpleaños, p. ej. "May 22"
  `weight` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_usuari` (`usuari_id`),
  KEY `idx_titol` (`titol`),
  CONSTRAINT `fk_articles_usuaris` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla `outfits`: los trajes de cada personaje (diapositivas del carrusel del detalle)
--   ordre = posición en el carrusel (de menor a mayor); no puede repetirse dentro de un mismo personaje
-- --------------------------------------------------------
CREATE TABLE `outfits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `article_id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,                    -- nombre del traje, p. ej. "Default racewear"
  `imatge` varchar(255) NOT NULL,                 -- ruta relativa de la imagen
  `ordre` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_article_ordre` (`article_id`,`ordre`),   -- también sirve de índice para la clave foránea
  CONSTRAINT `fk_outfits_articles` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- --------------------------------------------------------
-- Tabla `remember_tokens`: sesiones "Remember me" (Pt05)
--   La cookie guarda "selector:validator". Aquí solo se guarda el selector (para buscar)
--   y el HASH SHA-256 del validator: si alguien robara la BDD, no podría fabricar cookies válidas.
--   Un usuario puede tener varios (uno por navegador/dispositivo).
-- --------------------------------------------------------
CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuari_id` int(11) NOT NULL,
  `selector` char(24) NOT NULL,                   -- 12 bytes aleatorios en hexadecimal
  `validator_hash` char(64) NOT NULL,             -- hash('sha256', validator) en hexadecimal
  `expira` datetime NOT NULL,                     -- a partir de esta fecha el token ya no vale
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_selector` (`selector`),
  KEY `idx_usuari` (`usuari_id`),
  CONSTRAINT `fk_tokens_usuaris` FOREIGN KEY (`usuari_id`) REFERENCES `usuaris` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- --------------------------------------------------------
-- Tabla `login_intentos`: intentos de login FALLIDOS (Pt05, reCAPTCHA)
--   Se cuentan en la BDD y no en la sesión: un robot puede borrar su cookie de sesión
--   y empezar de cero, pero no puede borrar estas filas.
--   Sin FK a `usuaris` a propósito: también se cuentan los intentos con usuarios que no existen.
-- --------------------------------------------------------
CREATE TABLE `login_intentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `identificador` varchar(100) NOT NULL,          -- lo que se escribió en el login (usuario o email)
  `ip` varchar(45) NOT NULL,                      -- $_SERVER['REMOTE_ADDR'] (45 = longitud máxima de una IPv6)
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_identificador_fecha` (`identificador`,`fecha`),
  KEY `idx_ip_fecha` (`ip`,`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
