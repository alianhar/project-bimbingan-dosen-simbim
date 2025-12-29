<?php
/**
 * Redirect to public folder
 * For security, all requests should go through public/index.php
 */

// Redirect to public folder
header('Location: public/');
exit;
