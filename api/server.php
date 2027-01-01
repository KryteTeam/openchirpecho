<?php
    $file = file_get_contents("/etc/chirpecho/server.json");

    if (!$file) {
        throw new Exception("\n\n!!!\n\nPlease create a configuration file at /etc/chirpecho/server.json with your MySQL's server credentials.\nConsult the guide on setting up your ChirpEcho instance at https://github.com/KryteTeam/openchirpecho/tree/unstable/SETTINGUP.md\n\n!!!\n\n");
        exit();
    }
    $conf = json_decode($file);
    if (!$conf->ip ||
        !$conf->user ||
        !$conf->pass ||
        !$conf->db) {
        throw new Exception("Invalid configuration file");
        exit();
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $mysqli = new mysqli($conf->ip,
                         $conf->user,
                         $conf->pass,
                         $conf->db);

    if ($mysqli->connect_error) {
        http_response_code(500);
        exit();
    }
?>
