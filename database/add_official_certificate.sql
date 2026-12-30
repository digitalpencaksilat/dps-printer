-- Manual MariaDB migration for existing event databases only.
-- Back up the event database and select it before running this file.
-- Adds certificate number and print status to officials.

ALTER TABLE `official`
  ADD COLUMN IF NOT EXISTS `nomor_sertifikat` varchar(50) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `status_sertifikat` enum('belum_dicetak','sudah_dicetak') NOT NULL DEFAULT 'belum_dicetak';
