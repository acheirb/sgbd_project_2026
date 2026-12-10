-- Configuration « APRÈS » du banc d'essai : les index de performance de create.sql.
CREATE INDEX idx_emprunt_depart          ON emprunt (date_heure_depart);
CREATE INDEX idx_emprunt_reference       ON emprunt (reference, date_heure_depart);
CREATE INDEX idx_emprunt_adherent        ON emprunt (id_adherent, date_heure_depart);
CREATE INDEX idx_emprunt_station_depart  ON emprunt (id_station_depart, date_heure_depart);
CREATE INDEX idx_emprunt_station_arrivee ON emprunt (id_station_arrivee, date_heure_arrivee);
CREATE INDEX idx_intervention_velo       ON intervention (reference, date_intervention);
CREATE INDEX idx_velo_station_etat       ON velo (id_station, etat);
CREATE INDEX idx_station_commune         ON station (id_commune);
