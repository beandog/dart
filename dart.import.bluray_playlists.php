<?php

if($disc_type == 'bluray' && $bluray_info['bluray']['dvdread_id']) {

	/** Blu-ray Playlists **/

	$bd_playlists = $dvd->bd_playlists;
	$num_playlists = count($bd_playlists);

	if(!$num_playlists) {

		$broken_dvd = true;
		echo "# !!! No tracks found, skipping disc\n";

		goto next_disc;

	}

	if($missing_dvd_tracks_metadata && $disc_type == 'bluray' && !$new_dvd) {
		if($debug)
			echo "* Missing playlists metadata\n";
		echo "* Updating BD playlists metadata: ";
	} elseif($opt_import && $new_dvd) {
		echo "* Importing $num_playlists tracks: ";
	}

	foreach($bd_playlists as $playlist) {

		// reference
		$title_track = $playlist;

		echo "$playlist ";

		$playlist_loaded = $dvd->load_playlist($playlist);

		// Lookup the database tracks.id
		$tracks_model = new Tracks_Model;
		$tracks_model_id = $tracks_model->find_track_id($dvds_model_id, $playlist);

		// Create new database entry
		if(!$tracks_model_id) {

			$tracks_model_id = $tracks_model->create_new();

			if($debug)
				echo "* Created new track id: $tracks_model_id\n";

			$new_title_tracks++;

			$tracks_model->dvd_id = $dvds_model_id;
			$tracks_model->ix = $playlist;
			$tracks_model->closed_captioning = 0;

		} else {

			$tracks_model->load($tracks_model_id);

		}

		// Handle broken tracks! :D
		if(!$playlist_loaded) {
			echo "\n";
			echo "* Opening $device playlist $playlist FAILED\n";

			// Set some of the data so it won't trigger false positives on
			// missing metadata.
			$tracks_model->length = 0;
			$tracks_model->closed_captioning = 0;

			continue;
		}

		// Database model returns a string
		$tracks_model_length = floatval($tracks_model->length);

		if($tracks_model_length != $dvd->playlist_seconds) {
			$tracks_model->length = $dvd->playlist_seconds;
			if($debug)
				echo "* Updating playlist length (msecs): $tracks_model_length -> ".$dvd->playlist_seconds."\n";
		}

		if($tracks_model->resolution != $dvd->video_resolution) {
			$tracks_model->resolution = $dvd->video_resolution;
			if($debug)
				echo "* Updating video resolution: ".$dvd->video_resolution."\n";
		}

		if($tracks_model->aspect != $dvd->video_aspect_ratio) {
			$tracks_model->aspect = $dvd->video_aspect_ratio;
			if($debug)
				echo "* Updating aspect ratio: ".$dvd->video_aspect_ratio."\n";
		}

		if($tracks_model->codec != $dvd->video_codec) {
			$tracks_model->codec = $dvd->video_codec;
			if($debug)
				echo "* Updating video codec: ".$dvd->video_codec."\n";
		}

		if($tracks_model->fps != $dvd->video_fps) {
			$tracks_model->fps = $dvd->video_fps;
			if($debug)
				echo "* Updating video FPS: ".$dvd->video_fps."\n";
		}

		$filesize = $dvd->playlist_filesize;
		if($tracks_model->filesize != $filesize && $filesize) {
			$tracks_model->filesize = $filesize;
			if($debug)
				echo "* Updating playlist filesize: $filesize\n";
		}

		$blocks = $dvd->playlist_blocks;
		if($tracks_model->blocks != $blocks && $blocks) {
			$tracks_model->blocks = $blocks;
			if($debug)
				echo "* Updating playlist blocks: $blocks\n";
		}

		require 'dart.import.audio.php';
		require 'dart.import.chapters.php';

	}

	// Moving right along ...
	next_disc:

	// Close off the newline that the track count was displaying
	echo "\n";

}
