-- Manual MariaDB migration for existing event databases only.
-- Back up the event database and select it before running this file.
-- Prepared as SQL only; no database execution was performed.

ALTER TABLE `peserta_seni`
  ADD COLUMN IF NOT EXISTS `nomor_sptjm` varchar(50) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `status_sptjm` enum('belum_dicetak','sudah_dicetak') NOT NULL DEFAULT 'belum_dicetak';

ALTER TABLE `peserta_tanding`
  ADD COLUMN IF NOT EXISTS `nomor_sptjm` varchar(50) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `status_sptjm` enum('belum_dicetak','sudah_dicetak') NOT NULL DEFAULT 'belum_dicetak';
