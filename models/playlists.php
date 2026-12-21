<?php

	class Playlists_Model extends DBTable {

		function __construct($id = null) {

			$table = 'tracks';

			$this->id = parent::__construct($table, $id);

		}

		public function get_first_english_streamid() {

			$sql = "SELECT COALESCE(streamid, '0x1100') FROM audio WHERE track_id = {$this->id} AND langcode = 'eng' AND (format = 'ac3' OR format = 'dts') AND active = 1 ORDER BY streamid LIMIT 1;";

			$var = $this->get_one($sql);

			return $var;

		}

	}

?>
