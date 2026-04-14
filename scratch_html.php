<?php
$html = file_get_contents('http://localhost/lophocthaynguyendhs/');
if (preg_match('/<nav[^>]*navbar[^>]*>.*?<\/nav>/s', $html, $matches)) {
    echo "Navbar HTML:\n" . $matches[0] . "\n";
} else {
    echo "Navbar not found.\n";
}
