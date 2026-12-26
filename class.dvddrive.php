<?php

	require_once 'config.local.php';
	require_once 'dart.device.php';

	class DVDDrive {

		public $device;
		public $debug;
		public $has_media = false;

		/**
		 * Load the class. Assume it's a device, and return false otherwise.
		 */
		function __construct($device) {

			global $device_type;

			global $debug;

			if($debug)
				echo "[DVDDrive]\n";

			$this->device = $device;

			$arg_device = escapeshellarg($device);

			if($device_type == 'windows_drive' || $device_type == 'wsl_mount')
				return true;

			if($device_type == 'device' && file_exists($device))
				return true;

			if($device_type != 'device')
				echo "* $arg_device is not a device\n";

			if(!file_exists($device))
				echo "* $arg_device doesn't exist\n";

			return false;

		}

		/** Hardware **/

		/**
		 * Get the status of a DVD drive
		 */
		function get_status($device) {

			global $os;
			global $debug;

			$status = '';

			$arg_device = escapeshellarg($this->device);

			echo "* Checking drive status ... ";

			if($os == 'tux') {

				$cmd = "dvd_drive_status $arg_device";

				if($debug)
					echo "> cmd: $cmd\n";
				else
					$cmd .= " 2> /dev/null";

				exec($cmd, $arr, $retval);

				if($debug)
					echo "> retval: $retval\n";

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

			if($os == 'bsd') {

				$cmd = "dvd_drive_status '$device'";

				if($debug)
					echo "> cmd: $cmd\n";
				else
					$cmd .= " 2> /dev/null";

				exec($cmd, $arr, $retval);

				if($debug)
					echo "> retval: $retval\n";

				if($retval == 2) {
					$status = 'has media :D';
					$message = 'Drive is ready and has media';
					$ready = true;
				}

			}

			if($os == 'wsl') {
				echo "WSL not supported, assuming it is okay\n";
					return 0;
			}

			if($os == 'mingw') {
				echo "msys2 not supported, assuming it is okay\n";
					return 0;
			}

			echo "$status\n";

			return $retval;

		}

	}

?>
