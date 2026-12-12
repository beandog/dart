<?php

	class Bluray {

		public $device;
		public $is_iso;
		public $debug;

		public $opened;

		// Bluray
		public $dvdread_id;
		public $disc_id;
		public $disc_title;
		public $title;
		public $title_tracks;
		public $bd_playlists;
		public $playlists;
		public $longest_playlist;
		public $main_playlist;
		public $size;

		// Bluray Playlist
		public $playlist;
		public $playlist_filesize;
		public $playlist_blocks;
		public $playlist_length;
		public $playlist_msecs;
		public $playlist_seconds;
		public $title_track_chapters;
		public $title_track_audio_tracks;

		// Bluray Video
		public $video_track;
		public $video_stream;
		public $video_resolution;
		public $video_aspect_ratio;
		public $video_fps;

		// Bluray Audio
		public $audio_track;
		public $audio_stream;
		public $audio_track_lang_code;
		public $audio_track_codec;
		public $audio_track_format;
		public $audio_track_channels;

		// Bluray Chapter
		public $chapter;
		public $chapter_length;
		public $chapter_seconds;
		public $chapter_msecs;
		public $chapter_filesize;
		public $chapter_blocks;

		// Bluray Metadata
		public $bdinfo_titles;
		public $hdmv_titles;
		public $bdj_titles;

		// All
		public $playlist_info;

		function __construct($device = "/dev/bluray", $debug = false) {

			$this->device = $device;
			$this->debug = boolval($debug);

			if(!file_exists($this->device)) {
				$this->opened = false;
				return null;
			}

			$dirname = dirname($this->device);
			if($dirname != "/dev")
				$this->is_iso = true;
			else
				$this->is_iso = false;

			// Run bluray_info first and return if it passes or not
			$bool = $this->bluray_json();

			if($bool === false)
				return false;
			else
				$this->opened = true;

			$this->title = $this->title();
			$this->longest_playlist = $this->longest_playlist();
			$this->main_playlist = $this->main_playlist();
			$this->playlists = $this->playlists();
			$this->title_tracks = $this->title_tracks();
			$this->size = $this->size();

			return true;

		}

		/** Hardware **/

		// Scan device to get information, and use helper files if they exist
		private function bluray_json() {

			$realpath = realpath($this->device);

			$bluray_json = '';
			$bluray_json_filename = "$realpath/BLURAY_JSON";
			$bluray_md5 = '';
			$bluray_md5_filename = "$realpath/BLURAY_MD5SUM";

			// Check if it has the JSON already created
			if(is_dir($realpath)) {

				if(file_exists($bluray_json_filename)) {
					echo "* Using $bluray_json_filename\n";
					$bluray_json_str = file_get_contents($bluray_json_filename);
					$bluray_json_str = trim($bluray_json_str);
					$bluray_json = json_decode($bluray_json_str, true);
				}

				if(file_exists($bluray_md5_filename)) {
					echo "* Using $bluray_md5_filename\n";
					$bluray_md5 = file_get_contents($bluray_md5_filename);
					$bluray_md5 = trim($bluray_md5);
				}

			}

			if(!$bluray_md5) {

				$arg_device = escapeshellarg($this->device);

				// Get bluray_id
				$cmd = "bluray_id $arg_device";

				if($this->debug)
					echo "* Executing: $cmd\n";
				else
					$cmd .= " 2> /dev/null";

				$output = array();

				exec($cmd, $output, $retval);

				if($retval !== 0 || !count($output)) {
					echo "* bluray_id FAILED\n";
					return false;
				}

				$bluray_md5 = current($output);
				$bluray_md5 = trim($bluray_md5);

				if(!strlen($bluray_md5)) {
					echo "* bluray_id $arg_device FAILED\n";
					return false;
				}

			}

			// Create an MD5SUM file for faster lookup
			if(is_dir($realpath) && !file_exists($bluray_md5_filename)) {
				echo "* Creating $bluray_md5_filename\n";
				file_put_contents($bluray_md5_filename, $bluray_md5);
			}

			$this->dvdread_id = $bluray_md5;

			// Get bluray_json
			if($bluray_json) {

				$this->dvd_info = $bluray_json;
				$this->dvd_info['dvdread_id'] = $bluray_md5;

			} else {

				$cmd = "bluray_info --json $arg_device";

				if($this->debug)
					echo "* Executing: $cmd\n";
				else
					$cmd .= " 2> /dev/null";

				$output = array();

				exec($cmd, $output, $retval);

				if($retval !== 0 || !count($output)) {
					echo '* bluray_info(): FAILED\n';
					return false;
				}

				$bluray_json_str = implode(' ', $output);

				// Create an assoc. array
				$bluray_json = json_decode($bluray_json_str, true);

				// Create a JSON file for faster lookup
				$bluray_json_filename = "$realpath/BLURAY_JSON";
				if(is_dir($realpath) && !file_exists($bluray_json_filename)) {
					echo "* Creating $bluray_json_filename\n";
					$bluray_json_str = json_encode($bluray_json, JSON_PRETTY_PRINT);
					file_put_contents($bluray_json_filename, $bluray_json_str);
				}

				$this->dvd_info = $bluray_json;

			}

			$this->dvd_info['dvdread_id'] = $bluray_md5;

			// Legacy metadata
			// $this->disc_id = strtolower($this->dvd_info['bluray']['disc id']);
			$this->disc_name = trim($this->dvd_info['bluray']['disc name']);
			$this->bdinfo_titles = $this->dvd_info['bluray']['bdinfo titles'];
			$this->hdmv_titles = $this->dvd_info['bluray']['hdmv titles'];
			$this->bdj_titles = $this->dvd_info['bluray']['bd-j titles'];

			return true;

		}

		protected function dvd_info_number($arr, $key) {

			if(!array_key_exists($key, $arr))
				return 0;
			else
				return $arr[$key];

		}

		/** Metadata **/

		// Use bluray_info to get dvdread id
		public function dvdread_id() {

			if(!$this->opened)
				return null;

			$dvdread_id = $this->dvd_info['bluray']['dvdread id'];

			if(strlen($dvdread_id) != 32)
				return false;

			return $dvdread_id;

		}

		/**
		 * Get the disc title
		 *
		 * Blu-ray discs title is optional, but will have a UDF volume name. The
		 * volume name will only be accessible if the disc is imported directly, though.
		 */
		private function title() {

			if(!$this->opened)
				return null;

			$udf_title = trim($this->dvd_info['bluray']['udf title']);

			return $udf_title;

		}

		/** Tracks **/
		private function title_tracks() {

			// First make sure we can get tracks
			if(!array_key_exists('playlists', $this->dvd_info)) {

				if($this->debug) {
					echo "* Blu-ray has no titles!!! This is bad.\n";
				}

				return 0;

			}

			$title_tracks = count($this->dvd_info['playlists']);

			return $title_tracks;

		}

		/**
		 * Get the longest playlist
		 */
		private function longest_playlist() {

			if(!$this->opened)
				return null;

			$longest_playlist = $this->dvd_info['bluray']['longest playlist'];

			return $longest_playlist;

		}

		/**
		 * Get the main playlist
		 */
		private function main_playlist() {

			if(!$this->opened)
				return null;

			$main_playlist = $this->dvd_info['bluray']['main playlist'];

			return $main_playlist;

		}

		/** Tracks **/
		private function playlists() {

			$this->dvd_info['playlists'] = array();

			// First make sure we can get tracks
			if(!array_key_exists('titles', $this->dvd_info)) {

				if($this->debug) {
					echo "* Blu-ray has no titles!!! This is bad.\n";
				}

				return 1;

			}

			foreach($this->dvd_info['titles'] as $arr) {
				$this->dvd_info['playlists'][$arr['playlist']] = $arr;
				$this->bd_playlists[] = $arr['playlist'];
			}

			// Completely move from titles to playlists
			unset($this->dvd_info['titles']);

			ksort($this->dvd_info['playlists'], SORT_NATURAL);

			sort($this->bd_playlists);

			return $this->dvd_info['playlists'];

		}

		/**
		 * Get the size of the filesystem on the device
		 */
		public function size() {

			// Running stat on a single image file not supported right now
			$kb_size = 0;

			$dirname = dirname($this->device);
			if($dirname == "/dev") {

				$block_device = basename($this->device, "/dev/");
				$num_sectors = intval(trim(file_get_contents("/sys/block/$block_device/size")));
				$b_size = $num_sectors * 512;
				$kb_size = $b_size / 1024;

			} elseif(is_dir($this->device)) {

				$arg_device = escapeshellarg($this->device);

				$cmd = "du -s $arg_device";

				if($this->debug)
					echo "* Executing: $cmd\n";

				$output = array();

				exec($cmd, $output, $retval);

				if($retval == 0)
					$kb_size = intval(current(preg_split("/\s/", current($output))));

			}

			$mb_size = intval($kb_size / 1024);

			return $mb_size;

		}

		/** DVD Track **/

		public function load_playlist($playlist) {

			$playlist = abs(intval($playlist));

			$this->playlist = $playlist;
			$this->playlist_info = $this->dvd_info['playlists'][$playlist];

			$this->playlist_length = $this->playlist_length();
			$this->playlist_msecs = $this->playlist_msecs();
			$this->playlist_seconds = $this->playlist_seconds();
			$this->playlist_filesize = $this->playlist_filesize();
			$this->playlist_blocks = $this->playlist_blocks();

			$this->title_track_chapters = $this->title_track_chapters();
			$this->title_track_audio_tracks = $this->title_track_audio_tracks();

			$this->video_codec = $this->video_codec();
			$this->video_stream = $this->video_stream();
			$this->video_resolution = $this->video_resolution();
			$this->video_aspect_ratio = $this->video_aspect_ratio();
			$this->video_fps = $this->video_fps();

			return true;

		}

		private function playlist_length() {
			return $this->playlist_info['length'];
		}

		private function playlist_msecs() {
			return $this->dvd_info_number($this->playlist_info, 'msecs');
		}

		private function playlist_seconds() {

			$msecs = abs(intval($this->playlist_msecs()));
			$seconds = 0;
			// Should be div by 1000, current bug in bluray_info
			if($msecs)
				$seconds = floatval(bcdiv($msecs, 100, 3));

			return $seconds;

		}

		private function playlist_filesize() {
			return $this->dvd_info_number($this->playlist_info, 'filesize');
		}

		private function playlist_blocks() {
			return $this->dvd_info_number($this->playlist_info, 'blocks');
		}

		private function title_track_audio_tracks() {

			if(!array_key_exists('audio', $this->playlist_info))
				return 0;

			return count($this->playlist_info['audio']);

		}

		private function title_track_chapters() {

			if(!array_key_exists('chapters', $this->playlist_info))
				return 0;

			return count($this->playlist_info['chapters']);

		}

		private function video_codec() {
			if(count($this->playlist_info['video']))
				return strval($this->playlist_info['video'][0]['codec']);
			else
				return '';
		}

		private function video_stream() {
			if(count($this->playlist_info['video']))
				return strval($this->playlist_info['video'][0]['stream']);
			else
				return '';
		}

		private function video_resolution() {
			if(count($this->playlist_info['video']))
				return strval($this->playlist_info['video'][0]['format']);
			else
				return '';
		}

		private function video_aspect_ratio() {
			if(count($this->playlist_info['video']))
				return strval($this->playlist_info['video'][0]['aspect ratio']);
			else
				return '';
		}

		private function video_fps() {
			if(count($this->playlist_info['video']))
				return strval($this->playlist_info['video'][0]['framerate']);
			else
				return '';
		}

		/** DVD Audio Track **/

		public function load_audio_track($playlist, $audio_track) {

			$playlist = abs(intval($playlist));
			$audio_track = abs(intval($audio_track));

			$this->load_playlist($playlist);

			$this->audio_track = $audio_track;
			$this->audio_track_info = $this->playlist_info['audio'][$this->audio_track - 1];
			$this->audio_track_active = 1;
			$this->audio_track_lang_code = $this->audio_track_info['language'];
			$this->audio_track_codec = $this->audio_track_info['codec'];
			$this->audio_track_stream_id = $this->audio_track_info['stream'];

			// bluray_info doesn't detect # audio channels above stereo
			if($this->audio_track_info['format'] == 'mono')
				$this->audio_track_channels = 1;
			else if($this->audio_track_info['format'] == 'stereo')
				$this->audio_track_channels = 2;
			else
				$this->audio_track_channels = 0;

			return true;

		}

		/** DVD Chapter **/

		public function load_chapter($playlist, $chapter) {

			$playlist = abs(intval($playlist));
			$chapter = abs(intval($chapter));

			$playlist_loaded = $this->load_playlist($playlist);

			if(!$playlist_loaded || $chapter === 0 || $chapter > $this->title_track_chapters) {

				return false;
			}

			$this->chapter = $chapter;
			$this->chapter_info = $this->playlist_info['chapters'][$this->chapter - 1];
			$this->chapter_seconds = floatval(bcdiv($this->chapter_info['duration'], 100, 2));
			$this->chapter_filesize = $this->chapter_info['filesize'];
			$this->chapter_blocks = $this->chapter_info['blocks'];

			return true;

		}

		/** KEYDB.cfg testing **/
		public function test_keydb($filename) {

			if(!file_exists($filename))
				return false;

			$arg_device = escapeshellarg($this->device);
			$arg_keydb = escapeshellarg($filename);

			$cmd = "bluray_info -m -k $arg_keydb $arg_device 2>&1 | grep -q 'aacs_open() failed'";

			if($this->debug)
				echo "* Executing: $cmd\n";

			$output = array();

			exec($cmd, $output, $retval);

			if($retval == 0)
				return false;
			else
				return true;

		}

	}
