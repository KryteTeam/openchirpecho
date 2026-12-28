<?php
	require "base.php";

	$email = htmlspecialchars($_POST["email"]);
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

	if (!preg_match('/^([a-z0-9]+)$/iu',$username)) {
		apiError("Your username must not contain anything other than English letters A-Z and numbers.");
	}

	if (empty($email)) {
		apiError("Please fill out the email address field.");
	}

	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		apiError("Specified email is invalid.");
	}

	if (strlen($username) < 1) {
		apiError("Your username must have at least one letter.");
	}

	if (strlen($username) > 25) {
		apiError("Your username must have less than 25 letters.");
	}

	if (strlen($password) < 6) {
		apiError("Your password must be at least 6 letters long.");
	}

	if (strlen($password) > 25) {
		apiError("Your password must have less than 25 letters.");
	}

	if (loadUserByUsername($username)) {
		apiError("This username is already taken.");
	}

	$password = password_hash($password,PASSWORD_BCRYPT);

	$nuser = createNewUser();
	if (!$nuser) { api_error("Error creating new user, try again later?"); return; }
	$nuser->username = $username;
	$nuser->email = $email;
	$nuser->password = $password;
	$nuser->update();

	$token = createNewToken($nuser->id,-1,$useragent,$clientident);
	if (!$token) { api_error("Error creating new token, try again later?"); return; }

	apiSuccess("Registered successfuly.",[$token,$nuser]);
?>