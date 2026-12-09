<?php

		// Sample source strings:
		// Closed Captions (iso639-2: eng) (Text)(CC)
		// Closed Caption [CC608]
		// Avoid false positives: "English (Closed Caption) (iso639-2: eng) (Bitmap)(VOBSUB)"
		// I have seen *one* DVD where the language is und for the CC, the rest
		// all being eng. I'm not going to scan for language. :)

		// In 1.9.2 there are these two possibilities:
		// English Closed Caption (4:3) [VOBSUB]
		// English, Closed Caption [CC608]
		$closed_captioning = preg_grep("/.*Closed Caption(\s.*CC608|s?.*Text.*CC*)/", $arr);

		/**
		 * Open the DVD tray
		 */
		function eject() {

			$arg_device = escapeshellarg($this->device);

			if($this->debug)
				echo "* Ejecting drive $arg_device\n";

			$os = os();

			if($os == 'tux')
				return $this->eject_tux_drive();

			if($os == 'wsl' || $os == 'windows')
				return $this->eject_wsl_drive();

			return false;

		}

		function eject_tux_drive() {

			$arg_device = escapeshellarg($this->device);

			$cmd = "dvd_eject $arg_device";

			if($this->debug)
				echo "* Executing $cmd\n";
			else
				$cmd .= " &> /dev/null";

			exec($cmd, $arr, $retval);

			if($retval === 0 || $retval === 2)
				return true;

			return false;

		}

		function eject_wsl_drive() {

			echo "* Ejecting not supported on WSL\n";

			/*
			$arg_device = escapeshellarg($this->device);

			$cmd = "powershell.exe -Command \"(New-Object -comObject Shell.Application).Namespace(17).ParseName($arg_device).InvokeVerb('Eject')\"";

			if($this->debug)
				echo "* Executing $cmd\n";

			shell_exec($cmd);
			*/

			return true;

		}

		/**
		 * Close the tray
		 *
		 * Use dvd_eject to close the tray and wait until it can be opened
		 *
		 * If the tray is closed and has media, dvd_eject will return a
		 * status of 2.
		 */
		function close_tray($disc_type = '') {

			$arg_device = escapeshellarg($this->device);

			$os = os();

			if($os == 'tux') {

				$arg_device = escapeshellarg($this->device);

				if($disc_type == 'dvd')
					$cmd = "dvd_eject -t -w -d $arg_device";
				else
					$cmd = "dvd_eject -t -w $arg_device";

				if($this->debug)
					echo "* Executing $cmd\n";
				else
					$cmd .= " &> /dev/null";

				passthru($cmd, $retval);

				if($retval === 0)
					return true;

				return false;

			}

			if($os == 'wsl') {

				echo "* Closing tray not supported on WSL\n";
				return true;

				/*
				$arg_device = escapeshellarg($this->device);

				$powershell_script_file = $powershell_scripts_dir."dvd_eject.ps1";
				$cmd = "powershell.exe -File $powershell_script_file $arg_device";

				if($this->debug)
					echo "* Running $cmd\n";

				exec($cmd, $output, $retval);

				return true;
				*/

			}

		}


			// HD Blu-rays, first PGS is 0x1200
			// UHD Blu-rays, first PGS is 0x12a0 (usually, 4KSAN has 1200)
			/*
			if($encode_subtitles) {
				$ffmpeg->enable_subtitles();
				$ffmpeg->add_subtitle_stream('0x1200?');
				$ffmpeg->add_subtitle_stream('0x12a0?');
			}
			*/

	// Remove closed captioning. There are only 367 cartoon episodes that have CC and *not* vobsub
	// TMNT '87 (208), TMNT 2012 (119), Droopy, and Scooby-Doo Show
	// It adds an extra step to encoding because they have to be extracted first.
	// Another reason they are being removed is that ffmpeg garbles them, they do not play
	// at the correct index time.
	// See 'view_episode_eng_subs' database view
	// https://trac.ffmpeg.org/wiki/HowToExtractAndRemoveClosedCaptions
	if($tracks_model->has_closed_captioning())
		$ffmpeg->add_argument('bsf:v', 'filter_units=remove_types=39');


		function ffprobe() {

			$cmd[] = 'ffprobe';

			if($this->debug)
				$cmd[] = "-loglevel 'verbose'";
			elseif($this->verbose)
				$cmd[] = "-loglevel 'info'";

			if(!$this->use_pipe) {
				if($this->disc_type == 'dvd')
					$cmd[] = "-f 'dvdvideo'";
				if($this->dvd_track && $this->disc_type == 'dvd')
					$cmd[] = "-title '".$this->dvd_track."'";
				if($this->disc_type == 'bluray')
					$cmd[] = "-playlist '".$this->dvd_track."'";
				if($this->start_chapter && $this->disc_type == 'dvd')
					$cmd[] = "-chapter_start '".$this->start_chapter."'";
				if($this->start_chapter && $this->disc_type == 'bluray')
					$cmd[] = "-chapter '".$this->start_chapter."'";
			}

			$arg_input = escapeshellarg($this->input_filename);
			if($this->disc_type == 'bluray')
				$arg_input = "bluray:$arg_input";
			$cmd[] = "-i $arg_input";

			$str = implode(' ', $cmd);

			return $str;

		}

		if($disc_type == 'bluray' && $dvd_encoder == 'ffprobe') {

			if($disc_type == 'bluray') {

				$dvd_bugs = $dvds_model->get_bugs();

				$ffmpeg->set_disc_type('bluray');

				$ffmpeg->input_filename($device);

				$ffmpeg->input_track($tracks_model->ix);

				$starting_chapter = $episodes_model->starting_chapter;
				if($starting_chapter)
					$ffmpeg->set_chapters($starting_chapter, null);

			}

			if($opt_encode_info) {
				echo "$ffmpeg_command\n";
				continue;
			}

			// If you ever feel like showing it in JSON
			/*
			$opt_json = false;
			if($opt_json) {
				$ffmpeg_command .= ' -show_format -of json -show_streams 2> /dev/null';
				passthru($ffmpeg_command);
				continue;
			}

			echo "[Probing]\n";
			$arg_device = escapeshellarg($device);
			echo "* Source: $arg_device\n";
			echo "* Track: ".$tracks_model->ix."\n";

			echo "[ffmpeg]\n";

			passthru($ffmpeg_command);

			continue;
			*/

		}

		// Rip-or-skip-o-matic :D
		/*
		if($opt_rip_o_matic && $rippy_rip_rip) {

			echo "[Rip-o-Matic!]\n";
			echo "* Welcome, ".gethostname()."!\n";
			echo "* Rippy rip directory: $rippy_rip_dir\n";

			$opt_backup = true;
			$arg_backup_dir = $rippy_rip_dir;
			if($device == '/dev/sr0' && !$rippy_rip_sr0)
				$rip_rip_hooray = false;
			if($device == '/dev/sr1' && !$rippy_rip_sr1)
				$rip_rip_hooray = false;
			if(!$rip_rip_hooray) {
				echo "* $device disabled in local config, skipping\n";
				goto next_device;
			}
			$cmd_ogg = "/usr/bin/ogg123 /usr/share/sounds/freedesktop/stereo/service-login.oga &> /dev/null &";
			shell_exec($cmd_ogg);
		}
		*/

	// Just kept for reference and fun
	function beep_error() {
		// system("beep -f 1000 -n -f 2000 -n -f 1500 -n -f 1750 -n -f 1750 -n -f 1750")
		// Stole this from beep manpage
		// system("beep -f 1000 -r 2 -n -r 5 -l 10 --new");
	}

		/**
		 * Check if drive works and its status
		 */
		function load_wsl_drive() {

			return true;

			/*
			global $ps1_dirname;

			$arg_device = escapeshellarg($this->device);

			$ps1_filename = $ps1_dirname."dvd_drive_status.ps1";

			$os = os();

			if($os == 'wsl')
				$cmd = "powershell.exe -File '$ps1_filename' $arg_device";
			elseif($os == 'windows')
				$cmd = "powershell.exe -InputFormat none -File $ps1_filename $arg_device";

			if($this->debug)
				echo "* Running $cmd\n";

			exec($cmd, $output, $retval);

			if($retval)
				return false;

			$json = implode("\n", $output);

			if($this->debug)
				echo "$json\n";

			if(!json_validate($json)) {
				echo "* Could not parse output from $cmd\n";
				return false;
			}

			$arr_json = json_decode($json, true);

			$this->has_media = $arr_json['has_media'];

			if($this->debug && $arr_json['has_media']) {
				echo "* Device has media\n";
				return true;
			}

			if($arr_json['has_media'])
				return true;

			if($this->debug && $arr_json['status'] == 'OK') {
				echo "* Device status reports 'OK'\n";
				return true;
			} elseif($this->debug && $arr_json['status'] != 'OK') {
				$d_drive_status = escapeshellarg($arr_json['status']);
				echo "* Device status: $d_drive_status\n";
				return false;
			}

			return false;

			*/

		}

				$ps1_filename = $ps1_dirname."dvd_drive_status.ps1";
				if($os == 'wsl')
					$cmd = "powershell.exe -File '$ps1_filename' $arg_device";
				elseif($os == 'windows')
					$cmd = "powershell.exe -InputFormat none -File $ps1_filename $arg_device";

				if($this->debug)
					echo "* Executing $cmd\n";

				exec($cmd, $arr);

				$str = implode("\n", $arr);

				$json = json_decode($str, true);

				if($json['has_media'] == 1) {
					$status = 'has media :D';
					$message = 'Drive is ready and has media';
					$ready = true;
					$retval = 0;
				} else {
					$status = 'device ready';
					$message = 'Drive is ready but there is no media';
					$retval = 1;
				}
