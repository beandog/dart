<?php

/** Blu-rays **/

if($disc_type == 'bluray' && $dvd_encoder == 'ffmpeg') {

	$playlists_model = new Playlists_Model;
	$playlists_model->load($tracks_model->id);

	$episodes_model = new Episodes_Model($episode_id);

	if($episodes_model->skip)
		goto next_episode;

	$ffmpeg = new FFMpeg();

	$ffmpeg->set_disc_type('bluray');

	$ffmpeg->set_encoder('ffmpeg');

	$ffmpeg->input_filename("bluray:$device");

	$ffmpeg->use_pipe($use_pipe);

	$ffmpeg->add_argument('map', 'v:0');
	$ffmpeg->add_argument('c:v', 'copy');
	$ffmpeg->add_argument('c:a', 'copy');

	if($use_pipe || $opt_pipe) {

		$ffmpeg->input_filename('-');

		$bluray_copy = new BlurayCopy();
		$bluray_copy->input_filename($device);

		$bluray_copy->input_track($tracks_model->ix);
		$bluray_copy->set_chapters($episodes_model->starting_chapter, $episodes_model->ending_chapter);

		$bluray_chapters = new BlurayChapters();

		$bluray_chapters->input_filename($device);

		$bluray_chapters->input_track($tracks_model->ix);

		$bluray_chapters->set_chapters($episodes_model->starting_chapter, $episodes_model->ending_chapter);

		$bluray_copy->output_filename('-');

		$bluray_copy_command = $bluray_copy->get_executable_string();

	}

	if($tracks_model->codec == 'vc1') {

		/** Video **/

		$ffmpeg->add_argument('vcodec', 'h264_nvenc');

		$ffmpeg->set_cq($cq);

	}

	$ffmpeg->output_filename($filename);

	$ffmpeg->input_track($tracks_model->ix);

	$audio_streamid = $playlists_model->get_first_english_streamid();

	if(!$audio_streamid) {

		echo "# !!! Couldn't find an audio stream for Blu-ray!\n";
		echo "# >>> track_id: ".$tracks_model->id."\n";
		goto next_episode;

	}

	$ffmpeg->add_argument('map', "i:$audio_streamid");

	$ffmpeg->add_option('sn');

	$ffmpeg->add_argument('metadata:s', 'language=eng');

	$starting_chapter = $episodes_model->starting_chapter;
	if($starting_chapter)
		$ffmpeg->set_chapters($starting_chapter, null);

	if($opt_qa)
		$ffmpeg->add_argument('t', $qa_max);

	if($opt_test_existing)
		$ffmpeg->add_option('y');
	else
		$ffmpeg->add_option('n');

	$ffmpeg_command = $ffmpeg->get_executable_string();

	if($opt_time)
		$ffmpeg_command = "tout $ffmpeg_command";

	if($use_pipe)
		$ffmpeg_command = "$bluray_copy_command 2> /dev/null | $ffmpeg_command";

	if($opt_encode_info)
		echo "$ffmpeg_command\n";

	if($opt_encode) {
		$encode_command = $ffmpeg_command;
		require 'dart.encode_episode.php';
	}

	next_episode:

}
