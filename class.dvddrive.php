<?php

	require_once 'config.local.php';
	require_once 'dart.device.php';

	class DVDDrive {

		public $device;
		public $debug;
		public $has_media = false;
		public $arr_drive_status = array('', 'CDS_NO_DISC', 'CDS_TRAY_OPEN', 'CDS_DRIVE_NOT_READY', 'CDS_DISK_OK', 'CDS_ERR_DEVTYPE', 'CDS_ERR_OPEN');

		/**
		 * Load the class. Assume it's a device, and return false otherwise.
		 */
		function __construct($device, $debug) {

			if($debug)
				echo "[DVDDrive]\n";

			$device_type = get_device_type($device);

			if($debug)
				echo "* Device type: $device_type\n";

			$this->device = $device;

			$this->debug = boolval($debug);

			$arg_device = escapeshellarg($device);

			if($device_type == 'wsl')
				return true;

			if($device_type == 'device' && file_exists($device))
				return true;

			if($device_type != 'device')
				echo "* $arg_device is not a device\n";

			if(!file_exists($device))
				echo "* $arg_device doesn't exist\n";

			return false;

		}

		function load_drive() {

			$os = os();

			if($os == 'tux') {
				return $this->load_tux_drive();
			} elseif($os == 'wsl') {
				// return $this->load_wsl_drive();
				return true;
			} else {
				return false;
			}

		}

		function get_tux_drive_status() {

			$arg_device = escapeshellarg($this->device);

			if($this->debug)
				echo "* Getting Linux optical drive status for $arg_device\n";

			$cmd = "dvd_drive_status $arg_device";

			if($this->debug)
				echo "* Executing $cmd\n";
			else
				$cmd .= " &> /dev/null";

			exec($cmd, $output, $retval);

			$drive_status = $this->arr_drive_status[$retval];
			$d_drive_status = escapeshellarg($drive_status);

			if($this->debug)
				echo "* Drive status: $d_drive_status";

			return $retval;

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

		/** Hardware **/

		/**
		 * Get the status of a DVD drive
		 */
		function get_status() {

			global $os;
			global $ps1_dirname;

			$arg_device = escapeshellarg($this->device);

			echo "* Checking drive status ... ";

			if($os == 'tux') {

				$cmd = "dvd_drive_status $arg_device";

				if($this->debug)
					echo "* Executing $cmd\n";
				else
					$cmd .= " 2> /dev/null";

				exec($cmd, $arr, $retval);

				switch($retval) {

					case 0:
						$status = 'device ready';
						$message = 'Drive is ready but there is no media';
						break;

					case 1:
						$status = 'no disc';
						break;

					case 2:
						$status = 'tray open';
						$message = 'Tray is open';
						break;

					case 3:
						$status = 'drive not ready';
						$mesage = "Drive isn't ready, sleeping two seconds and trying again ...";
						$retry = true;
						break;

					case 4:
						$status = 'has media :D';
						$message = 'Drive is ready and has media';
						$ready = true;
						break;

					case 5:
						$status = 'wrong device type';
						$message = "Device is not an optical drive!";
						break;

					case 6:
						$status = 'error opening';
						$message = "Drive couldn't be opened, sleeping two seconds and ttrying again";
						$retry = true;
						break;
				}

			}

			if($os == 'wsl') {

				echo "WSL not supported, assuming it is okay\n";
					return 0;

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

			}

			echo "$status\n";

			return $retval;

		}

	}

?>
