<?php

	// CD, CDDB classes
	require_once 'class.cd.php';

	$cddb_dirname = getenv('HOME').'/.cddb/';
	$opt_info = true;

foreach($devices as $device) {

	$arg_device = escapeshellarg($device);

	if(!file_exists($device)) {
		echo "# Device $arg_device does not exist\n";
		goto next_disc;
	}

	$cd = new CD($device);
	if(!$cd) {
		echo "# Could not open CD $arg_device\n";
		goto next_disc;
	}

	$tracks = $cd->tracks;
	$cddb_id = $cd->cddb_id;
	$cd_length = $cd->length;

	$cddb_filename = getenv('HOME')."/.cddb/$cddb_id";

	if(!file_exists($cddb_filename)) {
		echo "* Fetching CDDB id using 'abcde'\n";
		$cmd = "abcde -d $arg_device -a cddb";
		shell_exec($cmd);
	}

	$cddb = new CDDB($cddb_id);

	$arr_cd_info = $cddb->cddb_info($cddb_filename);

	if(!count($arr_cd_info)) {
		echo "# Could not grab CDDB for $arg_device\n";
		goto next_disc;
	}

	extract($arr_cd_info);

	$cover_art = "/home/steve/Music/Ripping/Cover-Art/$album.jpg";

	echo "[CD Info]\n";
	echo "* Album:	$album\n";
	echo "* Artist:	$artist\n";
	echo "* Year:		$year\n";
	echo "* Genre:	$genre\n";
	echo "* ID:		$cddb_id\n";
	echo "* Cover Art:	".(file_exists($cover_art) ? 'yes' : 'no')."\n";
	echo "[CD Tracks]\n";
	foreach($tracks as $track => $title) {
		echo "* $title\n";
	}

	if($opt_backup || $opt_encode) {

		$track = 1;

		foreach($arr_cd_info['tracks'] as $track => $title) {

			$cd_track = new CD_Track($track, $device);

			$d_cddb = strtoupper($cddb_id);
			$d_track = str_pad($track, 2, 0, STR_PAD_LEFT);

			$dirname = "/home/steve/Music/Backups/dart.$cddb_id";
			if(!file_exists($dirname)) {
				$bool = mkdir($dirname);
				if($bool === false) {
					echo "# Could not create ".escapeshellarg($dirname)."\n";
					goto next_disc;
				}
			}
			$filename = "$dirname/$d_track.wav";

			$cd_track->set_filename($filename);

			$cd_track->title = $title;
			$cd_track->artist = $artist;
			$cd_track->album = $album;
			$cd_track->year = $year;
			$cd_track->genre = $genre;

			if(file_exists($cover_art)) {
				$cd_track->cover_art = $cover_art;
			}

			echo "[Track $track]\n";
			echo "* WAV:	$filename\n";

			if(!file_exists($filename))
				$cd_track->backup();

			if($opt_encode && file_exists($filename)) {

				$mp3 = "$d_track.$title.mp3";

				echo "* MP3:	$mp3\n";

				if(file_exists($mp3))
					continue;

				$cd_track->rip($mp3);

			}

		}

	}

	next_disc:

}

