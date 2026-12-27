<?php

if($disc_type == 'dvd') {

	// DVD

	$dvdread_id = $dvd->dvdread_id;

	if($dvdread_id) {
		echo "!!! No dvdread_id found! SKIPPING\n";
		goto next_disc;
	}

	$dvd_title = $dvd->title;

	// Create a new database record for the DVD
	if($new_dvd) {

		echo "[Import]\n";

		$dvds_model_id = $dvds_model->create_new();

		if($debug)
			echo "* Created new DVD id: $dvds_model_id\n";
	}

	// Hand off control of whether a DVD is missing metadata to the dvds model,
	// but if it is flagged as missing metadata, run *all* the checks in the
	// import process, regardless of what the model says.

	if($new_dvd || ($disc_indexed && $missing_dvd_metadata)) {

		if(!$new_dvd) {
			echo "[Metadata]\n";
			echo "* Updating legacy DVD metadata\n";
		}

		if(!$dvds_model->dvdread_id) {
			echo "* dvdread id = $dvdread_id\n";
			$dvds_model->dvdread_id = $dvdread_id;
		}

		if(!$dvds_model->title) {
			echo "* title: $dvd_title\n";
			$dvds_model->title = $dvd_title;
		}

		$dvd_filesize = disc_filesize($device);
		if($dvd_filesize && ($dvds_model->filesize != $dvd_filesize)) {
			echo "* Filesize: $dvd_filesize\n";
			$dvds_model->filesize = $dvd_filesize;
		}

		if(!$dvds_model->side && $disc_type == "dvd") {
			echo "* DVD side:\t".$dvd->side."\n";
			$dvds_model->side = $dvd->side;
		}

		if(!$dvds_model->region && $disc_type == "dvd") {
			echo "* DVD region:\t".$dvd->region."\n";
			$dvds_model->region = $dvd->region;
		}

	}

	// Flag it as indexed
	$disc_indexed = true;

	next_disc:

}

?>
