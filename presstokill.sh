#!/bin/bash

set +x; clear; echo; echo; 

# Ignore Ctrl-C (SIGINT)
trap '' INT

# Restore default handlers on SIGTERM or normal exit
trap 'trap - INT; exit 0' TERM
trap 'trap - INT' EXIT

read -n 1 -s -r -p 'Press any key to stop recording...'; 

echo;

echo "Exiting...";

sleep 1;

pkill ffmpeg; 
pkill ffplay; 
pkill xterm;

sleep 1;