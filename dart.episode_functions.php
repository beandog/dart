<?php

	// Standalone file to get metadata about an episode

	require_once 'models/dbtable.php';
	require_once 'models/episodes.php';

	function get_epix($season, $episode_number) {

		$str = 's' . str_pad($season, 2, '0', STR_PAD_LEFT) . 'e' . str_pad($episode_number, 2,'0', STR_PAD_LEFT);

		return $str;

	}

	function episode_details($arr_metadata) {

		extract($arr_metadata);

		/*
		if(file_exists($episode_filename))
			$rip_status = '@';
		else
			$rip_status = '!';
		*/

		if($episode_part)
			$episode_title .= ", Part $episode_part";

		$d_epix = get_epix($season, $episode_number);

		$arr_d_details = array("[ $episode_filename ] $d_epix - $series_title", $episode_title);

		$d_details = implode(' : ', $arr_d_details);

		return $d_details;

	}

	function media_info($filename) {

		$arg_filename = escapeshellarg($filename);

		$cmd_json = "ffprobe -hide_banner -loglevel quiet -print_format json -show_format -show_streams $arg_filename 2> /dev/null";

		$arr = array();
		exec($cmd_json, $arr, $retval);

		if($retval != 0)
			return array();

		$str = implode("\n", $arr);

		$json = json_decode($str, true);

		if(!count($json))
			return array();

		$container = pathinfo($filename, PATHINFO_EXTENSION);

		$arr = explode('/', $json['streams'][0]['r_frame_rate']);
		$fps = floatval(bcdiv($arr[0], $arr[1], 2));
		$filesize = filesize($filename);
		$filesize_mbs = ceil($filesize / 1048576);
		$file_mtime = filemtime($filename);
		$file_mdate = date('Y-m-d', $file_mtime);

		$duration = intval($json['format']['duration']);
		$hours = floor($duration / 3600);
		$minutes = floor($duration / 60);
		$seconds = floor($duration % 60);
		$d_hours = str_pad($hours, 2, 0, STR_PAD_LEFT);
		$d_minutes = str_pad($minutes, 2, 0, STR_PAD_LEFT);
		$d_seconds = str_pad($seconds, 2, 0, STR_PAD_LEFT);
		$length = "$d_hours:$d_minutes:$d_seconds";

		if($json['streams'][0]['width'] >= 1920)
			$bluray = true;
		else
			$bluray = false;

		$media_info = array(
			'filename' => $filename,
			'filesize' => $filesize,
			'filesize_mbs' => $filesize_mbs,
			'file_mtime' => $file_mtime,
			'file_mdate' => $file_mdate,
			'container' => $container,
			'duration' => $duration,
			'length' => $length,
			'bluray' => $bluray,
			'vcodec' => $json['streams'][0]['codec_name'],
			'width' => $json['streams'][0]['width'],
			'height' => $json['streams'][0]['height'],
			'aspect_ratio' => $json['streams'][0]['display_aspect_ratio'],
			'pix_fmt' => $json['streams'][0]['pix_fmt'],
			/*
			'color_range' => $json['streams'][0]['color_range'],
			'color_space' => $json['streams'][0]['color_space'],
			*/
			'fps' => $fps,
			'acodec' => $json['streams'][1]['codec_name'],
			'audio_channels' => $json['streams'][1]['channels'],
			// 'audio_lang' => $json['streams'][1]['tags']['language'],
		);

		return $media_info;

	}

