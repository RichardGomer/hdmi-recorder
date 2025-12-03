<?php 

require 'lib/pipewire.php';
require 'lib/termrunner.php';

$pw = new Pipewire();

$dev = $pw->findDevice('Guermok');

var_dump($dev);

// Loop through to find an alsa path and v4l device
$alsa = null;
$v4l2 = null;
foreach ($dev as $device) {
    if(!$alsa && $device['alsapath']) {
        $alsa = $device['alsapath'];
    }

    if(!$v4l2 && $device['videopath']) {
        $v4l2 = $device['videopath'];
    }
}

echo "ALSA Path: " . ($alsa ?? 'not found') . "\n";
echo "V4L2 Path: " . ($v4l2 ?? 'not found') . "\n";

$filename = '/home/gomers/Videos/hdmi-capture/output-' . date('Ymd-His') . '.ts';


$ffcmd = "ffmpeg ".

" -thread_queue_size 4096 -f v4l2 -use_wallclock_as_timestamps 1 " .

# Video capture settings
" -framerate 25 -video_size 720x576 -input_format yuyv422 -i " . escapeshellarg($v4l2) . 

# Audio capture settings
" -thread_queue_size 2048 -f alsa -use_wallclock_as_timestamps 1 -i " . escapeshellarg($alsa) . 

" -fflags +genpts -vsync cfr ".

# Encoding settings
" -c:v libx264 -crf 12 -pix_fmt yuv420p -g 25 -keyint_min 25 -preset veryslow -tune film " .

# Audio
" -c:a aac -b:a 256k " .

# Explicitly map streams so video is included
" -map 0:v:0 -map 1:a:0 " .

# Output settings
" -f mpegts -mpegts_flags +resend_headers " . escapeshellarg($filename);

echo $ffcmd."\n";

// Create a preview window on the created file
$fpvcmd = __DIR__."/playwhenexists.sh " . escapeshellarg($filename);

// Create a command that will stop the others when a key is pressed
$stopCmd = __DIR__."/presstokill.sh";

xtermRun($ffcmd . "");
xtermRun($fpvcmd);
xtermRun($stopCmd);

//shell_exec("xterm -e " . escapeshellarg($pvcmd) . " &");

//termRun([$ffcmd, $stopCmd]);