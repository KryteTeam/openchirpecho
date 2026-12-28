<?php
	require "base.php";

	$token = $_POST["token"];
	$file = $_FILES["upload"];

	if (empty($file)) {
		apiError("No file uploaded.");
	}

	if (!empty($token)) {
		if (!$ntoken = loadTokenByToken($token)) {
			apiError("Couldn't upload file. (o1s1)");
		}
		if (!$user = loadUserById($ntoken->foracc)) {
			apiError("Couldn't upload file (o1s2)");
		}
	} else {
		apiError("Couldn't upload file. (o2s1)");
	}

	$usercontent = $_SERVER["DOCUMENT_ROOT"] . "/usercontent/";

	if (!is_dir($usercontent)) {
		mkdir($usercontent);       
	}

	while (empty($updfname) || file_exists($updfname)) {
		$updfname = md5(mt_rand(0,100000) . basename($file["name"]));
	}

	$basename = basename($file["name"]);
	$fpath = str_replace("//","/",$basename);

	if ($file['size'] > 200000000) {
		apiError("File exceeds 200MB.");
	}

	if (!move_uploaded_file($file['tmp_name'], $fpath)) {
	    apiError("Error uploading file.");
	}

	$phpath = $fpath . "phar";

	try
	{
	    $tar = new PharData($phpath);

	    $tar->addFile($fpath,$basename);

	    $tar->convertToExecutable(Phar::TAR, Phar::GZ);

	    unlink($fpath);
	    unlink($phpath);

	    rename(explode(".",$fpath)[0] . ".phar.tar.gz", $usercontent . $updfname . ".tar.gz");

	    apiSuccess("File uploaded.",[$updfname . ".tar.gz"]);
	} 
	catch (Exception $e) 
	{
	    unlink($fpath);
	    if (file_exists($phpath)) {
	    	unlink($phpath);
	    }
	    if (file_exists($fpath . ".tar.gz")) {
	 		unlink($fpath . ".tar.gz");
	    }
	    apiError("wtf??? exception?????? " . $e);
	}
?>