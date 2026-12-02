<?php

/** Encode DVDs with ffmpeg **/

if($disc_type == 'dvd' && $dvd_encoder == 'ffmpeg') {

	$ffmpeg = new FFMpeg();

	if($debug)
		$ffmpeg->debug();

	if($verbose)
		$ffmpeg->verbose();

	if($quiet || $opt_encode)
		$ffmpeg->quiet();

	if($os == 'wsl' && $device_type == 'wsl')
		$ffmpeg->use_exe(true);
	else
		$ffmpeg->use_exe(false);

	$ffmpeg->input_filename($device);
	$ffmpeg->input_track($tracks_model->ix);

	$arr_metadata = array();

	$video_deint = $series_model->bwdif;
	$dvd_deint = $dvds_model->get_deint();
	if($dvd_deint)
		$video_deint = $dvd_deint;

	if(!$video_deint)
		$video_deint = 'interlaced';

	if($opt_test_existing)
		$ffmpeg->overwrite(false);
	else
		$ffmpeg->overwrite(true);

	/** Video **/

	$digital_video = boolval($series_model->get_preset_digital());
	$ivtc_video = boolval($series_model->get_preset_ivtc());

	if($opt_no_crop)
		$crop_video = false;
	else
		$crop_video = boolval($series_model->get_preset_crop_video());

	$vf = '';

	if($ivtc_video)
		$vf = "fieldmatch=order=tff:combpel=100:combmatch=full,bwdif=deint=$video_deint";
	else
		$vf = "bwdif=deint=$video_deint";

	if($video_format == 'pal')
		$vf = "bwdif=deint=$video_deint";

	if($crop_video) {
		$vf_crop = $episodes_model->crop;
		if($vf_crop)
			$vf .= ",crop=$vf_crop";
	}

	if($arg_vf)
		$vf .= ",$arg_vf";

	// Can use chapters when not piping
	if(!$use_pipe) {
		$starting_chapter = $episodes_model->starting_chapter;
		if($starting_chapter && $disc_type == 'dvd')
			$ffmpeg->set_chapters($starting_chapter, NULL);
		$ending_chapter = $episodes_model->ending_chapter;
		if($ending_chapter && $disc_type == 'dvd')
			$ffmpeg->set_chapters(NULL, $ending_chapter);
		if($starting_chapter && $disc_type == 'bluray')
			$ffmpeg->set_chapters($starting_chapter, NULL);
	}

	$ffmpeg->add_argument('vf', $vf);
	$ffmpeg->add_argument('vcodec', 'h264_nvenc');
	$ffmpeg->add_argument('preset', 'p7');
	$ffmpeg->add_argument('tune', 'hq');
	$ffmpeg->add_argument('rc', 'vbr');
	$ffmpeg->add_argument('cq', '18');
	$ffmpeg->add_argument('b:v', '0');
	$ffmpeg->add_argument('maxrate:v', '0');
	$ffmpeg->add_argument('rc-lookahead', '32');
	$ffmpeg->add_argument('spatial-aq', '1');
	if($digital_video)
		$ffmpeg->add_argument('aq-strength', '6');
	else
		$ffmpeg->add_argument('aq-strength', '10');
	/*
	// Features not available on GTX 1060
	if($hostname != 'tobe') {
		$ffmpeg->add_argument('temporal-aq', '1');
		$ffmpeg->add_argument('bf', '3');
		$ffmpeg->add_argument('b_ref_mode', 'middle');
	}
	*/
	$ffmpeg->add_argument('multipass', 'fullres');

	// Set color metadata to match same as source
	if($video_format == 'ntsc') {
		$ffmpeg->add_argument('g', '60');
		$ffmpeg->add_argument('keyint_min', '60');
		$ffmpeg->add_argument('color_primaries', 'smpte170m');
		$ffmpeg->add_argument('color_trc', 'smpte170m');
		$ffmpeg->add_argument('colorspace', 'smpte170m');
	} elseif($video_format == 'pal') {
		$ffmpeg->add_argument('g', '60');
		$ffmpeg->add_argument('keyint_min', '60');
		$ffmpeg->add_argument('color_primaries', 'bt470bg');
		$ffmpeg->add_argument('color_trc', 'bt470bg');
		$ffmpeg->add_argument('colorspace', 'bt470bg');
	}

	$ffmpeg->add_argument('profile:v', 'high');
	$ffmpeg->add_argument('pix_fmt', 'yuv420p');

	$ffmpeg->add_argument('map', 'v');

	/** Audio **/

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

	$audio_stream_id = '';
	$arr_audio_streams = $tracks_model->get_audio_streams();

	// Go ahead and set to first one by default
	$audio_channels = $arr_audio_streams[0]['channels'];

	// Find the first English track, default later to the first track if not found
	if(count($arr_audio_streams) > 1) {

		foreach($arr_audio_streams as $arr_audio_track) {

			if($arr_audio_track['langcode'] == 'en') {
				$audio_channels = $arr_audio_track['channels'];
				break;
			}

		}

	}
	if(!$audio_stream_id)
		$audio_stream_id = '0x80';
	$audio_bitrate = $arr_audio_channel_bitrates_map[$audio_channels];
	$ffmpeg->add_argument('map', "i:$audio_stream_id?");

	$ffmpeg->add_argument('c:a', 'aac');
	$ffmpeg->add_argument('b:a', $audio_bitrate);

	/** Subtitles **/
	if($encode_subtitles) {

		// ffmpeg doesn't always have indexing properly from DVD, and it looks like there are
		// some off by one (see MOTU2), so keep it simple. If there is *any* English one, then
		// map them. Normally there is only one, of course, but this will net all of them.
		if($tracks_model->get_num_active_subp_tracks('en')) {

			$ffmpeg->add_argument('scodec', 'copy');

			// MOTU2 is one I've run into that has two English ones. One is labeled as
			// 'Widescreen' and another as 'Letterbox'.
			$ffmpeg->add_argument('map', 's:m:language:eng');

		}

	}

	// Remove closed captioning. There are only 367 cartoon episodes that have CC and *not* vobsub
	// TMNT '87 (208), TMNT 2012 (119), Droopy, and Scooby-Doo Show
	// It adds an extra step to encoding because they have to be extracted first.
	// Another reason they are being removed is that ffmpeg garbles them, they do not play
	// at the correct index time.
	// See 'view_episode_eng_subs' database view
	// https://trac.ffmpeg.org/wiki/HowToExtractAndRemoveClosedCaptions
	if($tracks_model->has_closed_captioning())
		$ffmpeg->add_argument('bsf:v', 'filter_units=remove_types=39');

	if($prefix)
		$filename = $prefix.$filename;

	if($opt_experimental)
		$filename = "alpha-$filename";

	$str_metadata = "encoder_settings=ffmpeg=$ffmpeg_version";
	if($ivtc_video)
		$str_metadata .= ",ivtc=yes";
	else
		$str_metadata .= ",ivtc=no";
	$str_metadata .= ",bwdif=$video_deint";
	if($crop_video)
		$str_metadata .= ",crop=$vf_crop";
	else
		$str_metadata .= ",crop=no";
	if($use_pipe)
		$str_metadata .= ',use_pipe';
	if($remux_video)
		$str_metadata .= ',remux';
	$ffmpeg->add_argument('metadata', $str_metadata);

	if($opt_qa)
		$ffmpeg->add_argument('t', '30');

	$ffmpeg->add_argument('metadata:s', 'language=eng');

	if($arg_export_dir)
		$filename = $arg_export_dir.'/'.$filename;
	$ffmpeg->output_filename($filename);

	if(str_contains($filename, '.mp4'))
		$ffmpeg->add_argument('movflags', '+faststart');

	$ffmpeg->set_encoder($dvd_encoder);

	$ffmpeg->use_pipe($use_pipe);

	$ffmpeg->remux_video($remux_video);

	if($use_pipe) {

		$ffmpeg->input_filename('-');

		$dvd_copy = new DVDCopy();

		$dvd_copy->input_filename($device);
		$dvd_copy->output_filename('-');
		$dvd_copy->input_track($tracks_model->ix);

		$dvd_copy_command = $dvd_copy->get_executable_string();

		$dvd_copy_command .= ' 2> /dev/null';

	}

	$ffmpeg_command = $ffmpeg->get_executable_string();

	if($use_pipe)
		$ffmpeg_command = "$dvd_copy_command | $ffmpeg_command";

	if($opt_log_progress)
		$ffmpeg_command .= " -progress /tmp/$episode_id.txt";

	if($opt_time)
		$ffmpeg_command = "tout $ffmpeg_command";

	if(!$opt_encode && $opt_encode_info)
		fprintf(STDERR, "# ".escapeshellarg($filename)."\n");
	if($verbose || $opt_encode_info)
		echo "$ffmpeg_command\n";

	require 'dart.encode_episode.php';

}
