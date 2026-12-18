<?php

	require_once 'dart.device.php';

	class DVD {

		public $dvd_info = array();
		public $debug = false;
		public $opened = false;

		function __construct($device, $debug = false) {

			if($debug) {
				echo "> DVD->__construct()\n";
				$this->debug = true;
			} else {
				$this->debug = false;
			}

			$this->dvd_info = $this->get_dvd_info($device, $debug);

			if(count($this->dvd_info))
				$this->opened = true;
			else
				$this->opened = false;

		}

		public function __get($variable) {

			if($this->debug)
				echo "> DVD->__get($variable)\n";

			if($variable == 'dvd_info')
				return $this->dvd_info;

			$variable = str_replace('_', ' ', $variable);

			if(array_key_exists($variable, $this->dvd_info['dvd']))
				return $this->dvd_info['dvd'][$variable];

			return $this->dvd_info[$variable];

		}

		/** Hardware **/

		public function get_dvd_info($device, $debug = false) {

			if($debug)
				echo "> DVD->get_dvd_info($device)\n";

			$dvd_info = array();

			$binary = 'dvd_info';

			$device_type = get_device_type($device, $debug);

			if($device_type == 'windows_drive' || $device_type == 'wsl_mount')
				$binary = 'dvd_info.exe';

			$cmd = "$binary --json $device";
			if(!$debug)
				$cmd .= " 2> /dev/null";

			if($debug)
				echo "> cmd: $cmd\n";

			$output = array();

			exec($cmd, $output, $retval);

			if($debug)
				echo "> \tretval: $retval\n";

			if($retval !== 0 || !count($output)) {
				echo "* Running $cmd FAILED\n";
				return array();
			}

			$json = implode('', $output);

			// Create an assoc. array
			$dvd_info = json_decode($json, true);

			if(is_null($dvd_info)) {
				echo "> dvd_info(): json_decode() FAILED\n";
				return array();
			}

			if($device_type == 'directory') {
				$filename = realpath("$device/UDF_VOL_NAME");
				if(file_exists($filename))
					$dvd_info['dvd']['title'] = file_get_contents($filename);
			}

			if($device_type == 'windows_drive' || $device_type == 'wsl_mount') {

				$cmd = "pwsh.exe -NoProfile -Command \"Get-CimInstance Win32_LogicalDisk -Filter DriveType=5 | Select-Object Name, VolumeName, VolumeSerialNumber, FileSystem, Size | ConvertTo-Json\"";

				$str_json = shell_exec($cmd);

				$arr_drive_info = json_decode($str_json, true);

				foreach($arr_drive_info as $arr) {
					if($arr['Name'] == $device) {
						$dvd_info['dvd']['title'] = trim($arr['VolumeName']);
						break;
					}
				}

			}

			return $dvd_info;

		}

	}

