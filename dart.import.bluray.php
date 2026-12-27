<?php

if($disc_type == 'bluray') {

	// BD

	$dvdread_id = $bluray_info['bluray']['dvdread_id'];

	if(!$dvdread_id) {
		printf("* dvdread id is empty!\n");
		goto next_disc;
	}

	$bluray_title = $bluray_info['bluray']['udf volname'];
	$dvd_title = $bluray_title;

	// Create a new database record for the BD
	if($new_dvd) {

		echo "[Import]\n";

		$dvds_model_id = $dvds_model->create_new();
		$dvds_model->bluray = 1;

		if($debug)
			echo "* Created new BD id: $dvds_model_id\n";

	}

	// Hand off control of whether a DVD is missing metadata to the dvds model,
	// but if it is flagged as missing metadata, run *all* the checks in the
	// import process, regardless of what the model says.

	if($new_dvd || ($disc_indexed && ($missing_dvd_metadata || $missing_bluray_metadata))) {

		if($debug && $missing_bluray_metadata)
			echo "* Missing BD metadata\n";

		if(!$new_dvd) {
			echo "[Metadata]\n";
			echo "* Updating legacy BD metadata\n";
		}

		if(!$dvds_model->dvdread_id) {
			echo "* dvdread id = $dvdread_id\n";
			$dvds_model->dvdread_id = $dvdread_id;
		}

		if($access_device && $dvds_model->title != $bluray_title && $bluray_title) {
			echo "* Title: $bluray_title\n";
			$dvds_model->title = $bluray_title;
		}

		if($access_device && $dvds_model->disc_title !== $dvd->disc_name) {
			echo "* Disc title: ".$dvd->disc_name."\n";
			$dvds_model->disc_title = $dvd->disc_name;
		}

		$aacs_id = $bluray_info['bluray']['disc id'];
		if($access_device && !$dvds_model->aacs_id && $aacs_id) {
			echo "* AACS ID: $aacs_id\n";
			$dvds_model->aacs_id = $aacs_id;
		}

		if(!$dvds_model->filesize) {
			$dvd_filesize = disc_filesize($device);
			echo "* Filesize: $dvd_filesize\n";
			$dvds_model->filesize = $dvd_filesize;
		}

		if($dvds_model->bluray == 0) {
			echo "* Flagging as Blu-ray\n";
			$dvds_model->bluray = 1;
		}

	}

	// Flag it as indexed
	$disc_indexed = true;

}

	next_disc:

?>
