<?php

	class Bluray {

		public $device;
		public $is_iso;

		public $opened;

		// Bluray
		public $dvdread_id;
		public $disc_id;
		public $disc_title;
		public $disc_name;
		public $title;
		public $title_tracks;
		public $bd_playlists;
		public $playlists;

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

		// All
		public $playlist_info;

		function __construct($device = '/dev/bluray') {

			global $debug;
			global $os;
			global $disc_type;
			global $bluray_info;

			if($debug)
				echo "> Bluray->construct($device)\n";

			// Run bluray_info first and return if it passes or not
			$bool = $this->bluray_json();

			if($bool === false)
				return false;
			else
				$this->opened = true;

			$this->title = $bluray_info['bluray']['udf volname'];
			$this->title_tracks = $bluray_info['bluray']['titles'];

			return true;

		}

		/** Hardware **/

		// Scan device to get information, and use helper files if they exist
		private function bluray_json() {

			global $debug;
			global $device;
			global $device_type;
			global $bluray_info;

			if($debug)
				echo "> bluray->bluray_json()\n";

			$bluray_info = array();

			$bluray_json = '';
			$bluray_md5 = '';

			// Check if it has the JSON already created
			if($device_type == 'directory') {

				$realpath = realpath($device);

				$bluray_md5_filename = "$realpath/BLURAY_MD5SUM";

				if(file_exists($bluray_md5_filename)) {
					echo "* Using $bluray_md5_filename\n";
					$bluray_md5 = file_get_contents($bluray_md5_filename);
					$bluray_md5 = trim($bluray_md5);
				}

			}

			if(!$bluray_md5 && $device_type == 'directory') {

				$arg_device = escapeshellarg($device);

				// Get bluray_id
				$cmd = "bluray_id $arg_device";

				if($debug)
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

				$bluray_info['bluray']['dvdread_id'] = $bluray_md5;

			}

			// Create an MD5SUM file for faster lookup
			if($device_type == 'directory' && !file_exists($bluray_md5_filename)) {
				echo "* Creating $bluray_md5_filename\n";
				file_put_contents($bluray_md5_filename, $bluray_md5);
			}

			$this->dvdread_id = $bluray_md5;

			// Get bluray_json
			if($bluray_json) {

				$bluray_info = $bluray_json;
				$bluray_info['bluray']['dvdread_id'] = $bluray_md5;

			} else {

				$binary = 'bluray_info';

				if($device_type == 'windows_drive')
					$binary = 'bluray_info.exe';

				$cmd = "$binary --json $device";

				if($debug)
					echo "* Executing: $cmd\n";
				else
					$cmd .= " 2> /dev/null";

				$output = array();

				exec($cmd, $output, $retval);

				if($debug)
					echo "> retval: $retval\n";

				if($retval !== 0 || !count($output)) {
					echo '* bluray_info(): FAILED\n';
					return false;
				}

				$bluray_json_str = implode(' ', $output);

				// Create an assoc. array
				$bluray_info = json_decode($bluray_json_str, true);

			}

			$bluray_info['bluray']['dvdread_id'] = $bluray_md5;

			// Legacy metadata
			// $this->disc_id = strtolower($this->bluray_info['bluray']['disc id']);
			$this->disc_name = trim($bluray_info['bluray']['disc name']);

			foreach($bluray_info['titles'] as $arr) {
				if($arr['playlist'] == $bluray_info['bluray']['main playlist']) {
					$bluray_info['bluray']['main title'] = $arr['title'];
					break;
				}
			}

			return true;

		}

		protected function bluray_info_number($arr, $key) {

			global $debug;

			if($debug)
				echo "> bluray->bluray_info_number($key)\n";

			if(!array_key_exists($key, $arr))
				return 0;
			else
				return $arr[$key];

		}

		/** Metadata **/

		// Use bluray_info to get dvdread id
		public function dvdread_id() {

			global $debug;
			if($debug)
				echo "> bluray->dvdread_id()\n";

			global $bluray_info;

			$dvdread_id = $bluray_info['bluray']['dvdread_id'];

			return $dvdread_id;

		}

		/** Tracks **/
		private function title_tracks() {

			global $debug;
			global $bluray_info;

			if($debug)
				echo "> bluray->title_tracks()\n";

			// First make sure we can get tracks
			if(!array_key_exists('playlists', $bluray_info)) {

				if($debug)
					echo "* Blu-ray has no titles!!! This is bad.\n";

				return 0;

			}

			$title_tracks = count($bluray_info['playlists']);

			return $title_tracks;

		}

		/** Tracks **/
		private function playlists() {

			global $debug;

			if($debug)
				echo "> bluray->playlists()\n";

			global $bluray_info;

			$bluray_info['playlists'] = array();

			// First make sure we can get tracks
			if(!array_key_exists('titles', $bluray_info)) {

				if($debug)
					echo "* Blu-ray has no playlists!!! This is bad.\n";

				return 1;

			}

			foreach($bluray_info['titles'] as $arr) {
				$bluray_info['playlists'][$arr['playlist']] = $arr;
				$this->bd_playlists[] = $arr['playlist'];
			}

			// Completely move from titles to playlists
			unset($bluray_info['titles']);

			ksort($bluray_info['playlists'], SORT_NATURAL);

			sort($this->bd_playlists);

			return $bluray_info['playlists'];

		}

		/** DVD Track **/

		public function load_playlist($playlist) {

			global $debug;
			global $bluray_info;

			if($debug)
				echo "> bluray->load_playlist()\n";

			$playlist = abs(intval($playlist));

			$this->playlist = $playlist;
			$this->playlist_info = $bluray_info['playlists'][$playlist];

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
			return $this->bluray_info_number($this->playlist_info, 'msecs');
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
			return $this->bluray_info_number($this->playlist_info, 'filesize');
		}

		private function playlist_blocks() {
			return $this->bluray_info_number($this->playlist_info, 'blocks');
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

	}
