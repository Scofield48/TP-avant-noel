CREATE TRIGGER interdit_chevauchement_insertion
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1 FROM reservation
        WHERE id_bungalow = NEW.id_bungalow
          AND statut = 'CONFIRMEE'
          AND arrivee < NEW.depart
          AND depart > NEW.arrivee
    );
END;

CREATE TRIGGER interdit_chevauchement_modification
BEFORE UPDATE ON reservation
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
    WHERE EXISTS (
        SELECT 1 FROM reservation
        WHERE id_bungalow = NEW.id_bungalow
          AND id <> NEW.id
          AND statut = 'CONFIRMEE'
          AND arrivee < NEW.depart
          AND depart > NEW.arrivee
    );
END;
