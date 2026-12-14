-- Raul Rubio - Pt05: datos de prueba (OPCIONAL). Importar DESPUES de pt05_Raul_Rubio.sql.
-- Usuarios de prueba: trainer / Trainer123 (normal) y admin / Admin1234 (administrador)
SET NAMES utf8mb4;
USE `pt05_raul_rubio`;

INSERT INTO `usuaris` (`id`,`username`,`email`,`password_hash`,`admin`) VALUES
(1,'trainer','trainer@example.com','$2y$10$ZEj7FpFeJYBd6hgEOvxfZ.y.ECn23x9iBNE3mBBoSTpyeVYnP43MG',0),
(2,'admin','admin@example.com','$2y$10$5JOYuHel7YB3.2TlBo9DSexGBYlkXetIFnpQr6f3C3YkEMQwTZ7SO',1);

INSERT INTO `articles` (`usuari_id`,`titol`,`cos`,`va`,`imatge`) VALUES
(1,'Copano Rickey','Descripcion de prueba de Copano Rickey. Editala desde la web si eres su autor.','Komoni Inagaki','assets/img/characters/copano-rickey.png'),
(1,'Matikanefukukitaru','Descripcion de prueba de Matikanefukukitaru. Editala desde la web si eres su autor.','Hiyori Nitta','assets/img/characters/matikanefukukitaru.png'),
(1,'Marvelous Sunday','Descripcion de prueba de Marvelous Sunday. Editala desde la web si eres su autor.','Marie Miyake','assets/img/characters/marvelous-sunday.png'),
(1,'Grass Wonder','Descripcion de prueba de Grass Wonder. Editala desde la web si eres su autor.','Rena Maeda','assets/img/characters/grass-wonder.png'),
(1,'El Condor Pasa','Descripcion de prueba de El Condor Pasa. Editala desde la web si eres su autor.','Minami Takahashi','assets/img/characters/el-condor-pasa.png'),
(1,'Tamamo Cross','Descripcion de prueba de Tamamo Cross. Editala desde la web si eres su autor.','Naomi Ozora','assets/img/characters/tamamo-cross.png'),
(1,'Mayano Top Gun','Descripcion de prueba de Mayano Top Gun. Editala desde la web si eres su autor.','Mio Hoshitani','assets/img/characters/mayano-top-gun.png'),
(1,'Twin Turbo','Descripcion de prueba de Twin Turbo. Editala desde la web si eres su autor.','Miharu Hanai','assets/img/characters/twin-turbo.png'),
(1,'Yamanin Zephyr','Descripcion de prueba de Yamanin Zephyr. Editala desde la web si eres su autor.','Riona Imaizumi','assets/img/characters/yamanin-zephyr.png'),
(1,'Shinko Windy','Descripcion de prueba de Shinko Windy. Editala desde la web si eres su autor.','Yuuki Takada','assets/img/characters/shinko-windy.png');

-- Datos completos de ejemplo para la pantalla de detalle (Matikanefukukitaru)
UPDATE `articles` SET
  `cos` = 'A fortune-telling fanatic and lover of the supernatural, she''s content to leave the outcomes of races and many other things up to luck. If she''s not divining for her own sake, then she''s divining for someone else''s. She places an immense faith in a revelation from a certain god stating that as long as she keeps running, the way forward will open up before her. The name of the cat shaped bag that she carries is "Miss Nya."',
  `frase` = 'Oho, what''s this I see? Today''s divination: great fortune! ☆',
  `anniversary` = 'May 22',
  `height` = 158,
  `weight` = 'No change because today is my lucky day!'
WHERE `titol` = 'Matikanefukukitaru';

-- Un outfit por defecto para cada personaje de prueba (usa su imagen actual).
-- Para probar el carrusel, añade más filas con otro `nom`, otro `imatge` y `ordre` 2, 3...
INSERT INTO `outfits` (`article_id`,`nom`,`imatge`,`ordre`)
SELECT `id`, 'Default racewear', `imatge`, 1 FROM `articles` WHERE `imatge` IS NOT NULL;

