<?php

	error_reporting(E_ALL);

	$pg = new PDO('pgsql:host=dlna;dbname=dvds;', 'steve', '', array(PDO::ATTR_PERSISTENT => true));

