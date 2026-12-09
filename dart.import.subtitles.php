<?php

	/** Subtitles **/

	if(is_null($tracks_model->closed_captioning) && $disc_type == 'dvd') {

		$handbrake = new HandBrake;
		$handbrake->input_filename($device);
		$handbrake->input_track($title_track);

		$scan = $handbrake->scan();

		if(!$scan) {
			echo "* Handbrake scan failed\n";
		} else {
			echo "* Closed captioning: ".($handbrake->closed_captioning? 'yes' : 'no')."\n";
			$tracks_model->closed_captioning = intval($handbrake->closed_captioning);
		}

	}
