<?php


function xtermRun($cmd) {
    shell_exec("xterm -e " . escapeshellarg($cmd) . " > /dev/null 2>&1 &");
}

function termRun($cmds) {

    if (!is_array($cmds)) {
        $cmds = [$cmds];
    }

    $display = getenv('DISPLAY') ?: ':0';
    $xuth = getenv('XAUTHORITY') ?: getenv('HOME') . '/.Xauthority';
    $env = ""; // = "DISPLAY=" . escapeshellarg($display) . " XAUTHORITY=" . escapeshellarg($xuth);

    $session = 'termrun_' . getmypid() . '_' . bin2hex(random_bytes(4));
    $sessionArg = escapeshellarg($session);

    // start a detached tmux session
    exec("tmux new-session -d -s $sessionArg");

    // create panes (one per command) and send each command
    foreach ($cmds as $i => $cmd) {
        if ($i > 0) {
            $prevPane = escapeshellarg($session . ":0." . ($i - 1));
            exec("tmux split-window -h -t $prevPane");
            exec("tmux select-layout -t " . escapeshellarg($session . ":0") . " even-horizontal");
        }

        $pane = escapeshellarg($session . ":0." . $i);
        $bashCmd = "bash -lc ".escapeshellarg($env . " " . $cmd);
        exec("tmux send-keys -t $pane " . escapeshellarg($bashCmd) . " C-m");
    }

    // attach to the tmux session and passthru its output to the calling shell
    passthru("tmux attach-session -t $sessionArg", $rc);

    // ensure session cleaned up (ignore errors)
    exec("tmux kill-session -t $sessionArg > /dev/null 2>&1 || true");

    return $rc;

}