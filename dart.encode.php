<?php

// Display encode instructions about a disc
if($disc_indexed && ($opt_encode_info || $opt_encode || $opt_copy || $opt_ffmpeg)) {

	// Override in config.local.php
	if(isset($config_qa_max))
		$qa_max = $config_qa_max;
	else
		$qa_max = 90;

	$collection_id = $dvds_model->get_collection_id();

	// Override DVD encoder if disc is flagged with bugs
	$dvd_encoder = $dvds_model->get_encoder();

	$use_pipe = false;

	if($dvd_encoder == 'ffmpeg+pipe') {
		$dvd_encoder = 'ffmpeg';
		$use_pipe = true;
	}

	if($opt_pipe)
		$use_pipe = true;

	if($disc_type == 'dvd' && $dvd_encoder == '')
		$dvd_encoder = 'ffmpeg';
	elseif($disc_type == 'bluray' && $dvd_encoder == '')
		$dvd_encoder = 'ffmpeg';

	if($opt_handbrake)
		$dvd_encoder = 'handbrake';
	elseif($opt_ffmpeg)
		$dvd_encoder = 'ffmpeg';

	if($opt_ffmpeg && !$opt_pipe)
		$use_pipe = false;

	if($os == 'wsl' && $device_type == 'wsl' && $use_pipe && $dvd_encoder != 'handbrake') {
		echo "* Forcing to disable pipe on WSL + DVD drive\n";
		$use_pipe = false;
	}

	$dvd_episodes = $dvds_model->get_episodes();

	// On QA run, only encode the first one
	if($opt_qa || $opt_one) {
		foreach($dvd_episodes as $episode_id) {
			$episodes_model = new Episodes_Model($episode_id);
			if($episodes_model->skip)
				continue;
			$dvd_episodes = array($episode_id);
			break;
		}
	}

	$container = 'mkv';

	if($disc_type == 'dvd' && $opt_copy) {
		$dvd_encoder = 'dvd_copy';
		$container = 'mpg';
	} elseif($disc_type == 'bluray' && $opt_copy) {
		$dvd_encoder = 'bluray_copy';
		$container = 'm2ts';
	}

	$ffmpeg_version = trim(shell_exec("ffmpeg -version | head -n 1 | cut -d ' ' -f 3"));

	// Display the episode names
	foreach($dvd_episodes as $episode_id) {

		$episodes_model = new Episodes_Model($episode_id);

		if($episodes_model->skip)
			continue;

		$arr_episode_metadata = $episodes_model->get_metadata();
		$d_episode_details = episode_details($arr_episode_metadata);
		$d_epix = get_epix($arr_episode_metadata['season'], $arr_episode_metadata['episode_number']);
		$arr_episode_titles = $episodes_model->get_episode_titles();
		$episode_display_title = $arr_episode_titles['display_title'];

		$filename = $episodes_model->get_filename($container);

		// Filename overrides
		$prefix = '';
		if($arg_prefix)
			$prefix = "$arg_prefix-";

		if($opt_qa && $dvd_encoder == 'handbrake')
			$prefix .= "hb-qa-";
		elseif($opt_qa && $dvd_encoder == 'ffmpeg')
			$prefix .= "ffmpeg-qa-";
		elseif($opt_qa && $dvd_encoder == 'ffmpeg' && $use_pipe)
			$prefix .= "ffmpeg+pipe-qa-";

		// Skip existing output files
		if(file_exists($filename) && $opt_skip_existing)
			continue;

		$tracks_model = new Tracks_Model($episodes_model->track_id);
		$series_model = new Series_Model($episodes_model->get_series_id());
		$nsix = $series_model->nsix;
		$vcodec = $series_model->get_vcodec();
		$video_format = strtolower($tracks_model->format);

		if($disc_type == 'dvd' && $dvd_encoder == 'dvd_copy') {

			if($arg_prefix)
				$filename = "$arg_prefix-$filename";

			// Skip existing output files
			if(file_exists($filename) && $opt_skip_existing)
				continue;

			$dvd_copy = new DVDCopy();

			if($debug)
				$dvd_copy->debug();

			if($verbose)
				$dvd_copy->verbose();

			$dvd_copy->input_filename($device);
			$dvd_copy->output_filename($filename);
			$dvd_copy->input_track($tracks_model->ix);
			$dvd_copy->set_chapters($episodes_model->starting_chapter, $episodes_model->ending_chapter);

			$dvd_copy_command = $dvd_copy->get_executable_string();

			if($opt_encode_info) {
				echo "$dvd_copy_command\n";
				continue;
			}

			$arg_device = escapeshellarg($device);

			$arg_filename = escapeshellarg($filename);

			echo "[Copying]\n";
			echo "* $episode_display_title\n";
			echo "* Source: $arg_device\n";
			echo "* Target: $arg_filename\n";

			if($debug)
				echo "* Executing: $dvd_copy_command\n";

			passthru($dvd_copy_command);

			continue;

		}

		$uhd = false;
		if($disc_type == 'bluray' && substr($nsix, 0, 2) == '4K')
			$uhd = true;

		if($dvd_encoder == 'handbrake')
			require 'dart.encode_handbrake.php';

		if($disc_type == 'dvd' && $dvd_encoder == 'ffmpeg')
			require 'dart.encode_ffmpeg.php';

		if($disc_type == 'bluray')
			require 'dart.encode_bluray.php';

	}

}
