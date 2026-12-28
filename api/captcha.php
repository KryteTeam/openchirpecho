<?php
	require "base.php";

	header("Content-Type: image/png");
	imagepng(createNewCaptcha());
?>