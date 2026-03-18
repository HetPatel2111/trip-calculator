<?php
// Include this file at the top of each secure page
require_once 'db.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php?msg=You%20have%20been%20logged%20out.%20Please%20login%20again.");
    exit();
}
?>
<!-- Put this script in your main page layout -->
<script>
(function () {
    history.pushState(null, '', location.href);
    window.addEventListener('popstate', function () {
        history.pushState(null, '', location.href);
    });

    window.onload = function () {
        if (window.history && window.history.forward) {
            window.history.forward();
        }
    };

    document.onkeydown = function (e) {
        if ((e.key === "F5") || (e.ctrlKey && e.key.toLowerCase() === "r")) {
            e.preventDefault();
        }
    };
})();
</script>
