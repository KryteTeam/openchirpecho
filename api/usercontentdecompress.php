<?php
	require "base.php";

	$file = $_GET["file"];

	if (empty($file)) {
		apiError("No file specified.");
	}

	$fpath = $_SERVER["DOCUMENT_ROOT"] . "/usercontent/" . $file;

	if (!file_exists($fpath)) {
		apiError("File doesn't exist.");
	}

	$tmp = "/tmp/" . mt_rand(0,99999) . "/";

	mkdir($tmp);

	try {
	    $phar = new PharData($fpath);
	    $phar->extractTo($tmp);
	} catch (Exception $e) {
	    rmdir($tmp);
	    apiError("wtf??? exception?????? " . $e);
	}

	$ffile = "";

	foreach (scandir($tmp) as $file) {
		if (!str_starts_with($file, ".")) {
			$ffile = $file;
			break;
		}
	}

	$fpath = $tmp . "/" . $ffile;

	$mime = mime_content_type($fpath);
	header("Content-Type: " . $mime);
	echo file_get_contents($fpath);

	rmdir($tmp);
?>