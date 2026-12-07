#!/usr/bin/env php
<?php

	require_once 'config.local.php';
	require_once 'class.ffmpeg.php';
	require_once 'dart.episode_functions.php';

	$dart_status= '';
	require_once 'dart.pcntl.php';

	$hostname = php_uname('n');

	require_once 'Console/CommandLine.php';

	$parser = new Console_CommandLine();
	$parser->description = "Episode More Options";
	$parser->addArgument('filenames', array('optional' => false, 'multiple' => true));
	$parser->addOption('opt_info', array(
		'long_name' => '--info',
		'description' => 'Display episode info',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_fetch', array(
		'long_name' => '--fetch',
		'description' => 'Fetch a copy of the current episode',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_upload', array(
		'long_name' => '--upload',
		'description' => 'Upload episode to media server',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_tails', array(
		'long_name' => '--tails',
		'description' => 'Upload episode to QA library',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_import', array(
		'long_name' => '--import',
		'description' => 'Import filesize and metadata into database',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_delete', array(
		'long_name' => '--delete',
		'description' => 'Delete episode and its realpath',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_delete_metadata', array(
		'long_name' => '--delete-metadata',
		'description' => 'Delete all metadata in current path',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_rename_episode', array(
		'long_name' => '--rename-episode',
		'description' => 'Fix episode filename',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_json', array(
		'long_name' => '--json',
		'description' => 'Display episode info in JSON format',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_dry_run', array(
		'short_name' => '-n',
		'long_name' => '--dry-run',
		'description' => 'Do a dry run and don\'t overwrite files',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('opt_reencode', array(
		'long_name' => '--reencode',
		'description' => 'Rencode to mp4',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('verbose', array(
		'short_name' => '-v',
		'description' => 'Verbose output',
		'action' => 'StoreTrue',
		'default' => false,
	));
	$parser->addOption('debug', array(
		'short_name' => '-z',
		'description' => 'Debugging output',
		'action' => 'StoreTrue',
		'default' => false,
	));

	try { $result = $parser->parse(); }
	catch(PEAR_Exception $e) {
		echo "Invalid options passed, try --help instead\n";
		exit(1);
	}

	extract($result->args);
	extract($result->options);

	if($debug)
		$verbose = true;

	$arr_audio_channel_bitrates_map = array(
		1 => '160k',
		2 => '320k',
		3 => '384k',
		4 => '512k',
		5 => '640k',
		6 => '640k',
		7 => '768k',
		8 => '768k',
	);

	if($opt_delete_metadata) {

		foreach($filenames as $dirname) {

			$dirname = realpath($dirname);

			if(!is_dir($dirname))
				continue;

			$dir_contents = scandir($dirname);

			foreach($dir_contents as $dir_filename) {

				$dir_filename = "$dirname/$dir_filename";
				$dir_filename_extension = pathinfo($dir_filename, PATHINFO_EXTENSION);

				if(in_array($dir_filename_extension, array('jpg', 'png', 'nfo'))) {
					echo "# !! Removing $dir_filename\n";
					if(!$opt_dry_run)
						unlink($dir_filename);
				}

			}

		}

	}

	require_once 'config.local.php';
	require_once 'models/dbtable.php';
	require_once 'models/series.php';
	require_once 'models/episodes.php';

foreach($filenames as $filename) {

	$src_filename = $filename;

	$extension = pathinfo($filename, PATHINFO_EXTENSION);
	if(!in_array($extension, array('mkv', 'mpg', 'mp4')))
		goto next_episode;

	if($opt_reencode && $extension == 'mp4')
		goto next_episode;

	if(is_link($filename)) {
		$src_basename = basename($filename);
		$src_realpath = realpath($filename);
		echo "# $src_basename -> $src_realpath\n";
		$filename = realpath($filename);
	}

	$dirname = pathinfo($filename, PATHINFO_DIRNAME);
	$basename = pathinfo($filename, PATHINFO_BASENAME);

	$expression = "/\d\.\d{3}\.\d{4}\.\d{5}\.[A-Z0-9.]{5}/";
	preg_match($expression, $basename, $arr_matches);
	if(count($arr_matches) != 1)
		goto next_episode;

	$episode_id = substr($arr_matches[0], 11, 5);

	if(!is_numeric($episode_id))
		goto next_episode;

	$episodes_model = new Episodes_Model($episode_id);

	$emo_filename = $episodes_model->get_filename($extension);

	$episode_metadata = $episodes_model->get_metadata();
	if(!is_array($episode_metadata) || !count($episode_metadata)) {
		echo "* !!! $basename - cannot find episode '$episode_id' in database\n";
		goto next_episode;
	}

	extract($episode_metadata);

		$arr_episode_titles = array(
			'series_title' => $series_title,
			'episode_title' => $episode_title,
			'episode_part' => $episode_part,
			'provider_id' => $provider_id,
			'display_title' => '',
		);

		if(str_contains($episode_title, '(') && str_contains($episode_title, ')')) {

			$arr = explode(')', $episode_title);
			$str = current($arr);
			$episode_title = end($arr);
			$episode_title = trim($episode_title);

			$str = substr($str, 1);

			$series_title = $str;

			if(str_contains($series_title, '|')) {

				$arr = explode('|', $series_title);

				$series_title = current($arr);
				$provider_id = end($arr);

			}

			$arr_episode_titles['series_title'] = $series_title;
			$arr_episode_titles['episode_title'] = $episode_title;

		}

		$display_title = "$series_title: ";

		if($episode_title)
			$display_title .= "$episode_title";

		if($episode_part)
			$display_title .= ", Part $episode_part";

		$arr_episode_titles['display_title'] = $display_title;

	$arr_d_info = array();
	$arr_d_info[] = "# $basename";
	$arr_d_info[] = $series_title;
	$d_season = '';
	if($season)
		$d_season = "s$season";
	if($episode_number)
		$d_season .= "e$episode_number";
	if($d_season)
		$arr_d_info[] = "$d_season";
	if($episode_part)
		$episode_title .= " ($episode_part)";
	$arr_d_info[] = "$episode_title";

	if(file_exists($filename)) {
		$filesize = filesize($filename);
		$mbs = number_format(ceil($filesize / 1048576));
		if($filesize)
			$arr_d_info[] = "$mbs MBs";
	}

	$d_info = implode(" : ", $arr_d_info);

	echo "$d_info\n";

	if(!file_exists($filename))
		goto next_episode;

	$realpath = realpath($filename);

	if($opt_delete) {

		$src_dirname = dirname($src_filename);
		$link_basename = $src_dirname.'/'.basename($src_filename, ".$extension");

		$nfo_filename = "$link_basename.nfo";
		$jpg_filename = "$link_basename-thumb.jpg";

		if(file_exists($filename)) {
			echo "# !! Removing '$src_basename'\n";
			if(!$opt_dry_run)
				unlink($src_filename);
			if(file_exists($nfo_filename)) {
				echo "# !! Removing '$nfo_filename'\n";
				if(!$opt_dry_run)
					unlink($nfo_filename);
			}
			if(file_exists($jpg_filename)) {
				echo "# !! Removing '$jpg_filename'\n";
				if(!$opt_dry_run)
					unlink($jpg_filename);
			}
			if(file_exists($realpath)) {
				echo "# !! Removing '$realpath'\n";
				if(!$opt_dry_run)
					unlink($realpath);
			}
		}

	}

	$arg_episode_filename = escapeshellarg($realpath);

	// Get JSON
	if($opt_json || $opt_info || $opt_import || $opt_reencode) {

		$media_info = media_info($filename);

		if(empty($media_info)) {
			echo "# $basename - no media info, probably encoding\n";
			continue;
		}

		if($opt_reencode) {

			$ffmpeg = new FFMpeg;
			$ffmpeg->set_disc_type('mkv');
			if($verbose)
				$ffmpeg->verbose();
			$ffmpeg->set_encoder('ffmpeg');
			$ffmpeg->input_filename($filename);
			$mp4_filename = str_replace('.mkv', '.mp4', $basename);
			$ffmpeg->output_filename($mp4_filename);
			$ffmpeg->add_argument('vcodec', 'copy');
			if($media_info['acodec'] == 'aac') {
				$ffmpeg->add_argument('c:a', 'copy');
			} else {
				$ffmpeg->add_argument('c:a', 'aac');
				$ffmpeg->add_argument('b:a', $arr_audio_channel_bitrates_map[$media_info['audio_channels']]);
			}
			/*
			if(!is_null($arr_info['scodec']))
				$ffmpeg->add_argument('scodec', 'copy');
			*/
			$ffmpeg->add_option('sn');
			$ffmpeg->add_argument('map_metadata', '0');
			$ffmpeg->add_argument('movflags', '+faststart');
			$ffmpeg->add_option('n');

			$ffmpeg_encode_cmd = $ffmpeg->get_executable_string();

			if($opt_dry_run || $verbose) {
				echo "$ffmpeg_encode_cmd\n";
			}

			if(!$opt_dry_run) {
				$dart_status = 'reencode_episode';
				passthru($ffmpeg_encode_cmd);
			}

			goto next_episode;

		}

		if($opt_json) {
			$str_json = json_encode($media_info, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
			echo "$str_json\n";
			goto next_episode;
		}

	}

	if($opt_tails)
		$opt_upload = true;

	if($opt_info || $opt_upload || $opt_import) {

		if($opt_upload) {

			$xfs = "";

			if($collection_id == 1)
				$xfs = "sd";
			elseif($collection_id == 2)
				$xfs = "tv";
			elseif($collection_id == 3)
				$xfs = "tv";
			elseif($collection_id == 4)
				$xfs = "tv";
			elseif($collection_id == 5)
				$xfs = "sd";
			elseif($collection_id == 6)
				$xfs = "sd";
			elseif($collection_id == 7)
				$xfs = "sd";
			elseif($collection_id == 8)
				$xfs = "bd";
			elseif($collection_id == 9)
				$xfs = "sd";
			if(str_contains($emo_filename, ".HD"))
				$xfs = "hd";
			elseif(str_contains($emo_filename, ".BD"))
				$xfs = "bd";
			elseif(str_contains($emo_filename, ".4K"))
				$xfs = "bd";

			if(!$xfs)
				goto next_episode;

			$upload_video = true;

			$cmd = "pgrep -l '^(HandBrakeCLI|ffmpeg)' -a";
			if($debug)
				echo "* Executing: $cmd\n";
			$str = shell_exec($cmd);
			if(is_null($str))
				$str = '';
			if(str_contains($str, $basename)) {
				$upload_video = false;
				echo "# $basename - video already encoding\n";
			}

			$cmd = "pgrep -l '^rsync' -a";
			if($debug)
				echo "* Executing: $cmd\n";
			$str = shell_exec($cmd);
			if(is_null($str))
				$str = '';
			if(str_contains($str, $basename)) {
				$upload_video = false;
				if($opt_tails)
					echo "# $basename -> dlna /opt/jfin/libraries/tails/$basename - already running\n";
				else
					echo "# $basename -> dlna /media/$xfs/$emo_filename - already running\n";
			}

			if($upload_video) {
				if($opt_tails) {
					$cmd = "rsync -q -u --zc none --whole-file $arg_episode_filename dlna/opt/jfin/libraries/tails/$basename";
					echo "# $basename -> dlna /opt/jfin/libraries/tails/$basename\n";
				} else {
					if($verbose)
						$cmd = "rsync -v -u -t --zc none --whole-file --progress $arg_episode_filename rsync://dlna/media/$xfs/$emo_filename";
					else
						$cmd = "rsync -q -u -t --zc none --whole-file $arg_episode_filename rsync://dlna/media/$xfs/$emo_filename";
					echo "# $basename -> dlna /media/$xfs/$emo_filename\n";
				}
				if($opt_dry_run)
					echo "$cmd\n";
				else
					passthru($cmd);
			}

		}

	}

	if($opt_fetch) {

		$hostname = gethostname();
		if($hostname == "dlna" || $hostname == "dlna.beandog.org")
			goto next_episode;

		if($basename == $emo_filename)
			goto next_episode;

		if(file_exists($emo_filename)) {
			echo "# $emo_filename exists, skipping\n";
			goto next_episode;
		}

		echo "# Fetching $emo_filename ...\n";
		$cmd = "scp dlna:/media/*/$emo_filename .";
		passthru($cmd);

	}

	if($opt_rename_episode) {

		if(file_exists($emo_filename))
			goto next_episode;

		$new_filename = "$dirname/$emo_filename";

		if($realpath == $new_filename)
			goto next_episode;

		$arg_new_filename = escapeshellarg($new_filename);
		echo "$arg_episode_filename -> $arg_new_filename\n";
		if(!$opt_dry_run)
			rename($realpath, $new_filename);

	}

	if($opt_import || $opt_delete) {

		require_once 'models/encodes.php';

		$encodes_model = new Encodes_Model();

		$encodes_model->delete_encodes($basename);
		if($opt_delete)
			continue;
		$encode_id = $encodes_model->create_new();

		extract($arr_info);

		$duration = intval($duration);
		$episode_mbs = ceil($episode_mbs);

		$encodes_model->episode_id = $episode_id;
		$encodes_model->filename = $basename;
		$encodes_model->filesize = $filesize;
		if($encoded_date)
			$encodes_model->encoded_date = $encoded_date;
		if($duration)
			$encodes_model->duration = $duration;
		if($application)
			$encodes_model->application = $application;
		if($library)
			$encodes_model->library = $library;
		if($encode_settings)
			$encodes_model->encode_settings = $encode_settings;
		if($encoded_date)
			$encodes_model->encoded_date = $encoded_date;
		if($episode_mbs)
			$encodes_model->episode_mbs = $episode_mbs;
		if($vcodec)
			$encodes_model->vcodec = $vcodec;
		if($acodec)
			$encodes_model->acodec = $acodec;
		if($scodec)
			$encodes_model->scodec = $scodec;

	}

	next_episode:

}
