-- v4: beslenme onerileri. report_explanations'a diet_text eklendi (json saklaniyor).
-- mevcut aciklamalarda null kalir; "Yeniden Acikla" ile dolar.
USE `tahlil_aciklayici`;

ALTER TABLE report_explanations
  ADD COLUMN diet_text MEDIUMTEXT NULL AFTER questions_text;
