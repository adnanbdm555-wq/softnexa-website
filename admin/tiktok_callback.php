<?php
// Clean TikTok OAuth 2.0 Redirect URI (no query parameters required by TikTok)
$qs = $_GET;
$qs['tt_oauth'] = 'callback';
header('Location: /admin/agency_agents.php?' . http_build_query($qs));
exit;
