<?php

namespace App\Support;

/**
 * A solid, shaded picture of an STL model in plain PHP (GD), for servers where the Python renderer
 * (tools/library/make_thumbs.py) can't run. Same view and light as that renderer: turned 50
 * degrees, seen from 20 degrees above, lit from the upper left, grey-blue on white. Triangles are
 * read one at a time (binary or ASCII STL), so large files don't need much memory.
 */
class StlRender
{
    /** Bigger files are skipped: rendering them in PHP would take too long. */
    public const MAX_BYTES = 150_000_000;

    /**
     * @return \GdImage|null the model cropped to its outline and padded to a white square
     */
    public static function render(string $path, int $res = 1000): ?\GdImage
    {
        $size = @filesize($path);
        if (! $size || $size > self::MAX_BYTES) {
            return null;
        }
        $az = deg2rad(-50);
        $el = deg2rad(20);
        [$ca, $sa, $ce, $se] = [cos($az), sin($az), cos($el), sin($el)];
        // Light: -view*0.75 + up*0.55 + (-0.35, 0, 0), in rotated model space.
        $lx = -0.35;
        $ly = -$ce * 0.75 + $se * 0.55;
        $lz = $se * 0.75 + $ce * 0.55;
        $ln = sqrt($lx * $lx + $ly * $ly + $lz * $lz);
        [$lx, $ly, $lz] = [$lx / $ln, $ly / $ln, $lz / $ln];

        // Pass 1: screen bounds.
        $minX = $minY = INF;
        $maxX = $maxY = -INF;
        $count = 0;
        foreach (self::triangles($path) as $t) {
            for ($i = 0; $i < 9; $i += 3) {
                $x = $ca * $t[$i] - $sa * $t[$i + 1];
                $y = $sa * $t[$i] + $ca * $t[$i + 1];
                $sy = $y * $se + $t[$i + 2] * $ce;
                $minX = min($minX, $x);
                $maxX = max($maxX, $x);
                $minY = min($minY, $sy);
                $maxY = max($maxY, $sy);
            }
            $count++;
        }
        if ($count === 0 || ! is_finite($minX)) {
            return null;
        }
        $scale = ($res * 0.9) / max($maxX - $minX, $maxY - $minY, 1e-6);
        $cx = ($minX + $maxX) / 2;
        $cy = ($minY + $maxY) / 2;
        $half = $res / 2;

        // Pass 2: depth buffer.
        $depth = array_fill(0, $res * $res, INF);
        $shade = array_fill(0, $res * $res, -1.0);
        foreach (self::triangles($path) as $t) {
            $p = [];
            $r = [];
            for ($i = 0; $i < 9; $i += 3) {
                $x = $ca * $t[$i] - $sa * $t[$i + 1];
                $y = $sa * $t[$i] + $ca * $t[$i + 1];
                $z = $t[$i + 2];
                $r[] = [$x, $y, $z];
                $p[] = [($x - $cx) * $scale + $half, $half - (($y * $se + $z * $ce) - $cy) * $scale, $y * $ce - $z * $se];
            }
            $ux = $r[1][0] - $r[0][0];
            $uy = $r[1][1] - $r[0][1];
            $uz = $r[1][2] - $r[0][2];
            $vx = $r[2][0] - $r[0][0];
            $vy = $r[2][1] - $r[0][1];
            $vz = $r[2][2] - $r[0][2];
            $nx = $uy * $vz - $uz * $vy;
            $ny = $uz * $vx - $ux * $vz;
            $nz = $ux * $vy - $uy * $vx;
            $nl = sqrt($nx * $nx + $ny * $ny + $nz * $nz) ?: 1e-12;
            $s = 0.22 + 0.78 * abs(($nx * $lx + $ny * $ly + $nz * $lz) / $nl);

            [$x0, $y0, $z0] = $p[0];
            [$x1, $y1, $z1] = $p[1];
            [$x2, $y2, $z2] = $p[2];
            $bx0 = max(0, (int) floor(min($x0, $x1, $x2)));
            $bx1 = min($res - 1, (int) ceil(max($x0, $x1, $x2)));
            $by0 = max(0, (int) floor(min($y0, $y1, $y2)));
            $by1 = min($res - 1, (int) ceil(max($y0, $y1, $y2)));
            $area = ($x1 - $x0) * ($y2 - $y0) - ($x2 - $x0) * ($y1 - $y0);
            if (abs($area) < 1.0 || ($bx1 - $bx0) < 1 || ($by1 - $by0) < 1) {
                // Smaller than a pixel: mark its centre so fine detail leaves no holes.
                $px = (int) (($x0 + $x1 + $x2) / 3);
                $py = (int) (($y0 + $y1 + $y2) / 3);
                $pz = ($z0 + $z1 + $z2) / 3;
                if ($px >= 0 && $px < $res && $py >= 0 && $py < $res && $pz < $depth[$k = $py * $res + $px]) {
                    $depth[$k] = $pz;
                    $shade[$k] = $s;
                }

                continue;
            }
            $inv = 1.0 / $area;
            for ($py = $by0; $py <= $by1; $py++) {
                $fy = $py + 0.5;
                for ($px = $bx0; $px <= $bx1; $px++) {
                    $fx = $px + 0.5;
                    $w0 = (($x1 - $fx) * ($y2 - $fy) - ($x2 - $fx) * ($y1 - $fy)) * $inv;
                    $w1 = (($x2 - $fx) * ($y0 - $fy) - ($x0 - $fx) * ($y2 - $fy)) * $inv;
                    $w2 = 1.0 - $w0 - $w1;
                    if ($w0 < -0.01 || $w1 < -0.01 || $w2 < -0.01) {
                        continue;
                    }
                    $pz = $w0 * $z0 + $w1 * $z1 + $w2 * $z2;
                    $k = $py * $res + $px;
                    if ($pz < $depth[$k]) {
                        $depth[$k] = $pz;
                        $shade[$k] = $s;
                    }
                }
            }
        }

        $im = imagecreatetruecolor($res, $res);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        $minPx = $res;
        $maxPx = -1;
        $minPy = $res;
        $maxPy = -1;
        for ($py = 0; $py < $res; $py++) {
            for ($px = 0; $px < $res; $px++) {
                $s = $shade[$py * $res + $px];
                if ($s < 0) {
                    continue;
                }
                imagesetpixel($im, $px, $py, ((int) (0.66 * $s * 255) << 16) | ((int) (0.70 * $s * 255) << 8) | (int) (0.78 * $s * 255));
                $minPx = min($minPx, $px);
                $maxPx = max($maxPx, $px);
                $minPy = min($minPy, $py);
                $maxPy = max($maxPy, $py);
            }
        }
        if ($maxPx < 0) {
            return null;
        }
        $w = $maxPx - $minPx + 1;
        $h = $maxPy - $minPy + 1;
        $side = (int) ceil(max($w, $h) * 1.06);
        $out = imagecreatetruecolor($side, $side);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopy($out, $im, (int) (($side - $w) / 2), (int) (($side - $h) / 2), $minPx, $minPy, $w, $h);

        return $out;
    }

    /** WebP of the picture at the given width (square). */
    public static function webp(\GdImage $im, int $size): string
    {
        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $im, 0, 0, 0, 0, $size, $size, imagesx($im), imagesy($im));
        ob_start();
        imagewebp($dst, null, 82);

        return (string) ob_get_clean();
    }

    /**
     * The triangles of an STL file, nine floats each.
     *
     * @return \Generator<int, list<float>>
     */
    public static function triangles(string $path): \Generator
    {
        $fh = fopen($path, 'rb');
        if (! $fh) {
            return;
        }
        $head = fread($fh, 84);
        $n = strlen($head) === 84 ? unpack('V', substr($head, 80, 4))[1] : 0;
        if ($n > 0 && filesize($path) === 84 + 50 * $n) {
            while (($rec = fread($fh, 50)) !== false && strlen($rec) === 50) {
                yield array_values(unpack('g9', substr($rec, 12, 36)));
            }
            fclose($fh);

            return;
        }
        rewind($fh);
        $v = [];
        while (($line = fgets($fh)) !== false) {
            if (preg_match('/^\s*vertex\s+(\S+)\s+(\S+)\s+(\S+)/i', $line, $m)) {
                array_push($v, (float) $m[1], (float) $m[2], (float) $m[3]);
                if (count($v) === 9) {
                    yield $v;
                    $v = [];
                }
            }
        }
        fclose($fh);
    }
}
