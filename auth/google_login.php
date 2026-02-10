
<?php
$client_id = "938681289440-l8pvfdrq6p0aego0p66rjpi3ure4q0md.apps.googleusercontent.com";
$redirect_uri = "http://localhost/website/plat/auth/google_callback.php";

$scope = urlencode("email profile");

$auth_url = "https://accounts.google.com/o/oauth2/v2/auth?"
    . "client_id=$client_id"
    . "&redirect_uri=" . urlencode($redirect_uri)
    . "&response_type=code"
    . "&scope=$scope"
    . "&access_type=online";

header("Location: $auth_url");
exit;
