<?php

	function os() {

		if(str_contains(php_uname('r'), 'WSL2'))
			return 'wsl';

		if(getenv('MINGW_PREFIX'))
			return 'mingw';

		if(php_uname('s') == 'FreeBSD')
			return 'bsd';

		return 'tux';

	}

	function get_device_type($device) {

		global $os;
		global $debug;

		if(!$os)
			$os = os();

		if($debug) {
			echo "> os: $os\n";
			echo "> get_device_type($device)\n";
			if(is_link($device))
				echo "> symlink: yes\n";
			elseif(is_file($device))
				echo "> is_file($device): yes\n";
			echo "> realpath: ".realpath($device)."\n";
			echo "> filesize: ".filesize(realpath($device))."\n";
		}

		$device_type = '';

		if(is_link($device) || is_file($device))
			$device = realpath($device);

		if(is_dir($device))
			$device_type = 'directory';

		if(is_file($device) && filesize($device))
			$device_type = 'iso';

		if($os == 'tux' && dirname($device) == '/dev')
			$device_type = 'device';

		if($os == 'bsd' && dirname($device) == '/dev')
			$device_type = 'device';

		if($os == 'wsl' && is_dir($device) && dirname($device) == '/mnt')
			$device_type = 'wsl_mount';

		if($os == 'wsl' && ($device == 'D:' || $device == 'E:'))
			$device_type = 'windows_drive';

		if($os == 'mingw')
			$device_type = 'windows_drive';

		if($debug)
			echo "> device_type: $device_type\n";

		return $device_type;

	}

	function get_disc_type($device) {

		global $debug;
		global $os;
		global $device_type;

		if(!$os)
			$os = os();

		if(!$device_type)
			$device_type = get_device_type($device);

		if($device_type == 'windows_drive') {

			$device = $device[0];

			$cmd = "disc_type.exe $device:\\";

			if($debug)
				echo "> cmd: $cmd\n";

			$str = trim(shell_exec($cmd));

			if($debug)
				echo "> $str\n";

			if($str == 'dvd' || $str == 'bluray')
				return $str;

			return '';

		}

		if(is_dir($device) && is_dir("$device/VIDEO_TS"))
			return 'dvd';

		if(is_dir($device) && is_dir("$device/BDMV"))
			return 'bluray';

		$arg_device = escapeshellarg($device);

		$cmd = "disc_type $arg_device";

		if($debug)
			echo "> cmd: $cmd\n";
		else
			$cmd .= " 2> /dev/null";

		$str = trim(shell_exec($cmd));

		if($str == 'dvd' || $str == 'bluray')
			return $str;

		return '';

	}

	function udfinfo($device) {

		global $debug;

		if(!file_exists('/usr/bin/udfinfo')) {
			echo "# !!! Missing 'udfinfo' binary\n";
			exit(1);
		}

		$device = realpath($device);

		$arg_device = escapeshellarg($device);

		$cmd = "udfinfo $arg_device";

		if($debug)
			echo "> cmd: $cmd\n";
		else
			$cmd .= " 2> /dev/null";

		$output = array();

		exec($cmd, $output, $retval);

		if($debug)
			echo "> retval: $retval\n";

		if($retval !== 0 || !count($output)) {
			return false;
		}

		$arr_udfinfo = array();

		foreach($output as $str) {
			$arr = explode('=', $str);
			$arr_udfinfo[$arr[0]] = trim($arr[1]);
		}

		extract($arr_udfinfo);

		$udf_info = array(
			'label' => $label,
			'uuid' => $uuid,
			'blocksize' => $blocksize,
			'blocks' => $blocks,
			'numfiles' => $numfiles,
			'numdirs' => $numdirs,
			'udfrev' => $udfrev,
		);

		return $udf_info;

	}

	// Get DVD total filesize, rounding up to megabytes, so unless it's not a file it will always be 1+
	function disc_filesize($device) {

		global $debug;
		global $device_type;
		global $os;

		if(!$os)
			$os = os();

		if(!$device_type)
			$device_type = get_device_type($device);

		if($debug)
			echo "> disc_filesize($device)\n";

		if(!$device_type)
			return 0;

		$bytes = 0;
		$megabytes = 0;

		if($device_type == 'windows_drive' || $device_type == 'wsl_mount') {

			$bytes = 0;

			if($device == '/mnt/d')
				$device = 'D:';
			elseif($device == '/mnt/e')
				$device = 'E:';

			$device = strtoupper($device[0]).":";

			$cmd = "pwsh.exe -NoProfile -Command \"Get-CimInstance Win32_LogicalDisk -Filter DriveType=5 | Select-Object Name, VolumeName, VolumeSerialNumber, FileSystem, Size | ConvertTo-Json\"";

			if($debug)
				echo "> cmd: $cmd\n";

			$str_json = shell_exec($cmd);

			$arr_drive_info = json_decode($str_json, true);

			foreach($arr_drive_info as $arr) {
				if($arr['Name'] == $device) {
					$bytes = $arr['Size'];
					break;
				}
			}

		}

		if($device_type == 'iso')
			$bytes = filesize($device);

		if($device_type == 'device' && $os == 'tux') {

			$arr_udf_info = udfinfo($device);

			if(!$arr_udf_info)
				return 0;

			$blocks = intval($arr_udf_info['blocks']);

			$bytes = $blocks * 2048;

		}

		if($device_type == 'device' && $os == 'bsd') {

			$cmd = "diskinfo '$device'";

			if($debug)
				echo "> $cmd\n";

			$str = shell_exec($cmd);
			$str = trim($str);

			$arr = preg_split('/\s+/', $str);

			if(count($arr))
				$bytes = intval($arr[2]);

		}

		if($device_type == 'directory') {

			require_once 'File/Find.php';
			$file_find = new File_Find;

			$arr_maptree = $file_find->maptree($device);

			if(!is_array($arr_maptree))
				return 0;

			$arr_filenames = $arr_maptree[1];

			foreach($arr_filenames as $filename) {

				$filename = realpath($filename);

				// Look for strange anomalies where the file doesn't actually exist ???
				// This really shouldn't happen unless there happens to be garbage in the directory
				if(!file_exists($filename))
					continue;

				$filesize = filesize($filename);

				if($filesize)
					$bytes += $filesize;

			}

		}

		if($bytes) {
			$megabytes = $bytes / 1048576;
			$megabytes = ceil($megabytes);
			return $megabytes;
		}

		return 0;

	}
