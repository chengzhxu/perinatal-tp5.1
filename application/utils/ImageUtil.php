<?php

namespace app\utils;

class ImageUtil
{
    public function createPregnantWeightPosters($parameter, $params = NULL)
    {
        $path = config('view_replace_str')['__STATIC__'].'/images/uploadqrcode/';
        !file_exists($path) && mkdir($path, 0777, TRUE);

        $md5  = md5(json_encode($parameter));
        $file = $md5 . ".jpg";
        if ( !is_file($path . $file)) {
            set_time_limit(0);
            @ini_set("memory_limit", "256M");

            $imgWidth  = $parameter['masterImg']['width'];
            $imgHeight = $parameter['masterImg']['height'];

            $target = imagecreatetruecolor($imgWidth, $imgHeight);
            $color  = imagecolorAllocate($target, 255, 255, 255);
            imagefill($target, 0, 0, $color);
            imagecopy($target, $target, 0, 0, 0, 0, $imgWidth, $imgHeight);
            $thumb  = preg_replace("/\\/0\$/i", "/96", $parameter["masterImg"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["masterImg"], $thumb);

            $target = $this->mergeText($target, $parameter["useInfo"], $parameter["useInfo"]["text"], true);

            $qrcode = preg_replace("/\\/0\$/i", "/96", $parameter["qrcode"]["thumb"]);
            $target = $this->mergeImage($target, $parameter["qrcode"], $qrcode);

            imagepng($target, $path . $file);
            imagedestroy($target);

        }

        $img = $path . $file;

        return $img;
    }

    public function mergeImage($target, $data, $imgurl)
    {
        $img = $this->createImage($imgurl);
        $w   = imagesx($img);
        $h   = imagesy($img);
        imagecopyresized($target, $img, $data["left"], $data["top"], 0, 0, $data["width"], $data["height"], $w, $h);
        imagedestroy($img);

        return $target;
    }


    public function createImage($imgurl)
    {
        ini_set("memory_limit", "-1");

        if (strpos($imgurl, 'http')) {
            $res = curlGet($imgurl);

            return imagecreatefromstring($res);
        }

        $imgurl = file_get_contents($imgurl);

        return imagecreatefromstring($imgurl);
    }

    public function mergeText($target, $data, $text, $center = FALSE)
    {
        $font   = config('view_replace_str')['__STATIC__'] . "/PingFang.ttc";
        $colors = $this->hex2rgb($data["color"]);
        $color  = imagecolorallocate($target, $colors["red"], $colors["green"], $colors["blue"]);
        if ($center) {
            $fontBox = imagettfbbox($data["size"], 0, $font, $data["text"]);
            imagettftext($target, $data["size"], 0, ceil(($data["width"] - $fontBox[2]) / 2), $data["top"] + $data["size"], $color, $font, $text);
        } else {
            imagettftext($target, $data["size"], 0, $data["left"], $data["top"] + $data["size"], $color, $font, $text);
        }

        return $target;
    }



    public function hex2rgb($colour)
    {
        if ($colour[0] == "#") {
            $colour = substr($colour, 1);
        }
        if (strlen($colour) == 6) {
            list($r, $g, $b) = [$colour[0] . $colour[1], $colour[2] . $colour[3], $colour[4] . $colour[5]];
        } else {
            if (strlen($colour) == 3) {
                list($r, $g, $b) = [$colour[0] . $colour[0], $colour[1] . $colour[1], $colour[2] . $colour[2]];
            } else {
                return FALSE;
            }
        }
        $r = hexdec($r);
        $g = hexdec($g);
        $b = hexdec($b);

        return ["red" => $r, "green" => $g, "blue" => $b];
    }
}