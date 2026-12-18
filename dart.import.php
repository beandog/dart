<?php

	/**
	 * --import, --archive
	 *
	 * Import a new DVD / Blu-ray into the database or check for missing metadata
	 */

	// Keep track of some numbers for debugging or displaying when metadata
	// is brought to spec
	$new_title_tracks = 0;
	$new_audio_tracks = 0;
	$new_chapters = 0;

	$missing_dvd_metadata = false;
	$missing_dvd_tracks_metadata = false;
	$missing_bluray_metadata = false;
	$missing_episode_metadata = false;

	/*
	if(is_null($dvds_model->dvd_json)) {
		if($debug)
			echo "# populating 'dvd_json' column\n";
		$dvds_model->dvd_json = json_encode($dvd->dvd_info);
	} elseif($dvds_model->dvd_json != $dvd->dvd_info) {
		if($debug)
			echo "# updating 'dvd_json' column\n";
		$dvds_model->dvd_json = json_encode($dvd->dvd_info);
	}
	*/

	if($disc_indexed && $access_device && $disc_type == 'dvd') {
		$missing_dvd_metadata = $dvds_model->dvd_missing_metadata($debug);
		$missing_dvd_tracks_metadata = $dvds_model->dvd_tracks_missing_metadata($debug);
		$missing_episode_metadata = $dvds_model->dvd_missing_episode_metadata();
	}

	if($disc_indexed && $access_device && $disc_type == 'bluray') {
		$missing_bluray_metadata = $dvds_model->missing_bluray_metadata($debug);
		$missing_dvd_tracks_metadata = $dvds_model->bluray_playlists_missing_metadata($debug);
	}

	// Some conditions apply where importing may be skipped.

	// Set this to say if we *can* import it, if requested
	$allow_import = false;

	// Set a persistent value to see if it was a new DVD or not
	$new_dvd = false;
	if(!$disc_indexed)
		$new_dvd = true;

	if($opt_import || $new_dvd || $missing_dvd_metadata || $missing_dvd_tracks_metadata || $missing_bluray_metadata)
		$allow_import = true;

	// If backing up the DVD, then skip importing it. This is useful when there
	// are problems accessing the DVD, and import is expected to fail.
	if($opt_backup && !$opt_import)
		$allow_import = false;

	// Start import
	if($disc_type == 'dvd' && $access_device && $allow_import) {

		if($new_dvd || $missing_dvd_metadata)
			require 'dart.import.dvd.php';

		if($new_dvd || $missing_dvd_tracks_metadata)
			require 'dart.import.dvd_tracks.php';

		if($opt_import && $new_dvd)
			echo "* New DVD imported! Yay! :D\n";

	}

	if($disc_type == 'bluray' && $access_device && $allow_import) {

		if($new_dvd || $missing_bluray_metadata)
			require 'dart.import.bluray.php';

		if($new_dvd || $missing_dvd_tracks_metadata)
			require 'dart.import.bluray_playlists.php';

		if($opt_import && $new_dvd)
			echo "* New Blu-ray imported! Yay! :D\n";

	}

	if($missing_dvd_metadata || $missing_dvd_tracks_metadata) {

		echo "[Import]\n";

		$missing_dvd_metadata = false;
		$missing_dvd_tracks_metadata = false;

		if($new_title_tracks)
			echo "* New title tracks: $new_title_tracks\n";
		if($new_audio_tracks)
			echo "* New audio tracks: $new_audio_tracks\n";
		if($new_chapters)
			echo "* New chapters: $new_chapters\n";

		if(!$new_dvd)
			echo "* Updated metadata to latest spec! :D\n";

	}

	next_disc:

