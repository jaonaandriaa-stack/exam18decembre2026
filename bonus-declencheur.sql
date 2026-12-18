-- Bonus B : la base se defend elle-meme.
-- A executer sur une base de demonstration :
--   sqlite3 data/bungalows.sqlite < bonus-declencheur.sql
-- ou, depuis PHP : $db->exec(file_get_contents('bonus-declencheur.sql'));

DROP TRIGGER IF EXISTS empecher_chevauchement;

CREATE TRIGGER empecher_chevauchement
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
  AND (
        EXISTS (
          SELECT 1 FROM reservation r
           WHERE r.id_bungalow = NEW.id_bungalow
             AND r.statut = 'CONFIRMEE'
             AND r.arrivee < NEW.depart
             AND r.depart  > NEW.arrivee
        )
        OR EXISTS (
          SELECT 1 FROM fermeture f
           WHERE f.id_bungalow = NEW.id_bungalow
             AND f.debut < NEW.depart
             AND f.fin   > NEW.arrivee
        )
      )
BEGIN
  SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;

-- Demonstration avec deux INSERT directs (sans passer par l'application).
--
-- 1) Premier INSERT : accepte, les nuits des 10 et 11 mai 2027 sont libres sur Ylang.
-- INSERT INTO reservation
--   (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
--    statut, net, taxe, verse, cree_le)
-- VALUES
--   (1, 'Premier client', 'client@exemple.mg', '2027-05-10', '2027-05-12',
--    2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18');
--
-- 2) Deuxieme INSERT : refuse par le declencheur avec le message CHEVAUCHEMENT,
--    car la nuit du 11 mai est deja prise.
-- INSERT INTO reservation
--   (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
--    statut, net, taxe, verse, cree_le)
-- VALUES
--   (1, 'Second client', 'second@exemple.mg', '2027-05-11', '2027-05-13',
--    2, 0, 'CONFIRMEE', 240000, 8000, 72000, '2026-12-18');
-- SQLite renvoie bien le message CHEVAUCHEMENT (RAISE ABORT).
