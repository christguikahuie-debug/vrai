<?php
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo 'This legacy payment notification endpoint is no longer used.';
