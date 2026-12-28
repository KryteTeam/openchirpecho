<?php
	require "base.php";

	$username = htmlspecialchars($_POST["username"]);
	$password = $_POST["password"];
	$clientident = htmlspecialchars($_POST["clientident"]);
	$useragent = $_SERVER["HTTP_USER_AGENT"];

	if (empty($clientident)) {
		apiError("Your client did not identify, please contact the developer of your client and tell them about this problem.");
	}

	if (empty($useragent)) {
		$useragent = "Unknown";
	}

	if (!$user = loadUserByUsername($username)) {
		apiError("User does not exist, perhaps you want to Register?");
	}

	if(!password_verify($password,$user->password)) {
		apiError("Incorrect password.");
	}

	$token = createNewToken($user->id,-1,$useragent,$clientident);
	if (!$token) { api_error("Error creating new token, try again later?"); return; }

	apiSuccess("Logged in successfuly.",[$token,$user]);
?>