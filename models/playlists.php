<?php

	class Playlists_Model extends DBTable {

		function __construct($id = null) {

			$table = 'tracks';

			$this->id = parent::__construct($table, $id);

		}

		public function get_best_quality_audio_streamid() {

			$sql = "SELECT COALESCE(streamid, '0x80') FROM audio WHERE track_id = {$this->id} AND langcode = 'en' AND active = 1 AND channels = (SELECT MAX(channels) FROM audio WHERE track_id = {$this->id} AND active = 1) ORDER BY CASE WHEN format = 'dts' THEN 0 ELSE 1 END, streamid LIMIT 1;";

			$var = $this->get_one($sql);

			return $var;

		}

		// For Blu-rays, order quality by my preferred codecs:
		// LPCM - uncompressed, truhd - Dolby Atmos, DTS Master, DTS HD, DTS, Dolby Digital
		public function get_best_quality_audio_ix() {

			$sql = "SELECT COALESCE(ix, 1) FROM audio WHERE track_id = {$this->id} AND langcode = 'eng' AND active = 1 ORDER BY format = 'lpcm' DESC, format = 'truhd' DESC, format = 'dtshd-ma' DESC, format = 'dtshd' DESC, format = 'dts' DESC, format = 'ac3' DESC, ix;";

			$var = $this->get_one($sql);

			return $var;

		}

		public function get_first_english_streamid() {

			$sql = "SELECT COALESCE(streamid, '0x1100') FROM audio WHERE track_id = {$this->id} AND langcode = 'eng' AND active = 1 ORDER BY streamid LIMIT 1;";

			$var = $this->get_one($sql);

			return $var;

		}

	}

?>
