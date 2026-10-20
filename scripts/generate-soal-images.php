<?php

$dir = __DIR__.'/../storage/app/public/soal';
if (! is_dir($dir)) {
    mkdir($dir, 0755, true);
}

// 1. Gambar Diagram Fisika: Rangkaian Listrik Jembatan Wheatstone / Hukum Kirchhoff
$imgFis = imagecreatetruecolor(640, 280);
$bg = imagecolorallocate($imgFis, 248, 250, 252);
$line = imagecolorallocate($imgFis, 30, 41, 59);
$blue = imagecolorallocate($imgFis, 37, 99, 235);
$dark = imagecolorallocate($imgFis, 15, 23, 42);
$white = imagecolorallocate($imgFis, 255, 255, 255);
imagefill($imgFis, 0, 0, $bg);

imagerectangle($imgFis, 0, 0, 639, 279, imagecolorallocate($imgFis, 203, 213, 225));

imagesetthickness($imgFis, 3);
imageline($imgFis, 80, 140, 200, 140, $line);
imageline($imgFis, 200, 140, 270, 70, $line);
imageline($imgFis, 200, 140, 270, 210, $line);
imageline($imgFis, 370, 70, 440, 140, $line);
imageline($imgFis, 370, 210, 440, 140, $line);
imageline($imgFis, 440, 140, 560, 140, $line);

// Resistor kotak
imagefilledrectangle($imgFis, 270, 55, 370, 85, $white);
imagerectangle($imgFis, 270, 55, 370, 85, $line);
imagestring($imgFis, 5, 290, 62, 'R1 = 4 Ohm', $dark);

imagefilledrectangle($imgFis, 270, 195, 370, 225, $white);
imagerectangle($imgFis, 270, 195, 370, 225, $line);
imagestring($imgFis, 5, 290, 202, 'R2 = 6 Ohm', $dark);

// Label
imagestring($imgFis, 5, 60, 115, 'V = 24 V', $blue);
imagestring($imgFis, 5, 480, 115, 'Arus I = ?', $blue);
imagestring($imgFis, 5, 220, 250, 'Gambar 1: Rangkaian Listrik Terbuka', $dark);

imagepng($imgFis, $dir.'/rangkaian-listrik.png');
imagedestroy($imgFis);

// 2. Gambar Grafik Matematika: Parabola Kurva Kuadrat
$imgMtk = imagecreatetruecolor(640, 280);
imagefill($imgMtk, 0, 0, $bg);
imagerectangle($imgMtk, 0, 0, 639, 279, imagecolorallocate($imgMtk, 203, 213, 225));

imagesetthickness($imgMtk, 2);
imageline($imgMtk, 60, 210, 580, 210, $line); // Sumbu X
imageline($imgMtk, 320, 30, 320, 250, $line); // Sumbu Y
imagestring($imgMtk, 5, 585, 202, 'X', $dark);
imagestring($imgMtk, 5, 325, 25, 'Y', $dark);

imagesetthickness($imgMtk, 3);
$prevX = 140;
$prevY = 210;
for ($x = 140; $x <= 500; $x += 5) {
    // Kurva terbuka ke bawah dengan puncak di (320, 70)
    $dx = ($x - 320);
    $y = 70 + ($dx * $dx) / 160;
    imageline($imgMtk, $prevX, $prevY, $x, (int) $y, $blue);
    $prevX = $x;
    $prevY = (int) $y;
}

imagefilledellipse($imgMtk, 320, 70, 14, 14, imagecolorallocate($imgMtk, 220, 38, 38));
imagestring($imgMtk, 5, 335, 60, 'Titik Puncak P(2, 9)', imagecolorallocate($imgMtk, 220, 38, 38));
imagestring($imgMtk, 5, 170, 250, 'Gambar 2: Grafik Fungsi Kuadrat f(x) = -x^2 + 4x + 5', $dark);

imagepng($imgMtk, $dir.'/grafik-kuadrat.png');
imagedestroy($imgMtk);

// 3. Gambar Reaksi Kimia: Sel Volta Elektrokimia
$imgKim = imagecreatetruecolor(640, 280);
imagefill($imgKim, 0, 0, $bg);
imagerectangle($imgKim, 0, 0, 639, 279, imagecolorallocate($imgKim, 203, 213, 225));

// Beaker 1
imagefilledrectangle($imgKim, 120, 110, 250, 230, imagecolorallocate($imgKim, 219, 234, 254));
imagerectangle($imgKim, 120, 110, 250, 230, $line);
imagefilledrectangle($imgKim, 165, 70, 205, 190, imagecolorallocate($imgKim, 148, 163, 184));
imagestring($imgKim, 5, 155, 48, 'Zn (Anoda)', $dark);

// Beaker 2
imagefilledrectangle($imgKim, 390, 110, 520, 230, imagecolorallocate($imgKim, 254, 215, 170));
imagerectangle($imgKim, 390, 110, 520, 230, $line);
imagefilledrectangle($imgKim, 435, 70, 475, 190, imagecolorallocate($imgKim, 194, 65, 12));
imagestring($imgKim, 5, 425, 48, 'Cu (Katoda)', $dark);

// Jembatan Garam
imagesetthickness($imgKim, 12);
imageline($imgKim, 220, 130, 220, 85, imagecolorallocate($imgKim, 203, 213, 225));
imageline($imgKim, 220, 85, 420, 85, imagecolorallocate($imgKim, 203, 213, 225));
imageline($imgKim, 420, 85, 420, 130, imagecolorallocate($imgKim, 203, 213, 225));

imagestring($imgKim, 4, 270, 68, 'Jembatan Garam', $dark);
imagestring($imgKim, 5, 170, 250, 'Gambar 3: Diagram Sel Volta Zn - Cu (E_sel = +1.10 V)', $blue);

imagepng($imgKim, $dir.'/sel-volta.png');
imagedestroy($imgKim);

echo 'Successfully generated diagrams in: '.realpath($dir)."\n";
