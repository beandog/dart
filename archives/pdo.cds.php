<?php

	class Cds_Model extends DBTable {

		function __construct($id = null) {

			$table = 'cds';

			$this->id = parent::__construct($table, $id);

		}

		public function get_tracks() {

			$sql = "SELECT id FROM cd_tracks t WHERE cd_id = {$this->id} ORDER BY ix;";
			$arr = $this->get_col($sql);

			return $arr;

		}

		function load_cddb_id($cddb_id) {

			$cddbd_id = trim(strval($cddb_id));
			if($cddb_id === '') {
				trigger_error("cddb id is empty", E_USER_ERROR);
				exit(1);
			}

			$cddb_id = $this->quote($cddb_id);

			$sql = "SELECT id FROM cds WHERE cddb_id = $cddb_id;";
			$this->id = intval($this->get_one($sql));

			return $this->id;

		}

	}

	class Cd_Tracks_Model extends DBTable {

		function __construct($id = null) {

			$table = 'cds';

			$this->id = parent::__construct($table, $id);

		}

	}

?>
