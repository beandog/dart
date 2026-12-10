all:
install:
	doas ln -sf `realpath dart.php` /usr/local/bin/dart
	doas ln -sf `realpath emo.php` /usr/local/bin/emo
	doas ln -sf `realpath jack.php` /usr/local/bin/jack
	doas ln -sf `realpath videoinfo` /usr/local/bin/
