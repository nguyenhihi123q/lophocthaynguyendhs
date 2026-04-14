<?php
define('CLI_SCRIPT', true);
require('d:/Xampp/htdocs/lophocthaynguyendhs/config.php');
echo "additionalhtmlhead:\n" . get_config('core', 'additionalhtmlhead') . "\n\n";
echo "additionalhtmltopofbody:\n" . get_config('core', 'additionalhtmltopofbody') . "\n\n";
echo "additionalhtmlfooter:\n" . get_config('core', 'additionalhtmlfooter') . "\n\n";
