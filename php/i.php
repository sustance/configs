<!DOCTYPE html>
<html lang="en">
<head>
<title>IDNIX</title>
 <!--<link rel="stylesheet" href="https://sustance.github.io/head.css" />-->
</head>
<body>
<?php
    $head = file_get_contents('https://raw.githubusercontent.com/sustance/configs/refs/heads/main/php/head.svg');
    echo $head;
?>
<?php
    $head = file_get_contents('https://sustance.github.io/bookmark.html');
    echo $head;
?>
<?php
    $head = file_get_contents('https://raw.githubusercontent.com/sustance/configs/refs/heads/main/php/head-land.html');
    echo $head;
?>
<p> 
   pdfbook2 --paper=a5paper --no-crop --inner-margin=0 --outer-margin=0 a6.pdf<br>
   pdfbook2 --paper=a5paper -o 20 -i 20 -t 20 b 20 a6.pdf
</p>
<?php
$tail = file_get_contents('https://raw.githubusercontent.com/sustance/sustance.github.io/refs/heads/main/tail-land.html');
echo $tail;
?>
