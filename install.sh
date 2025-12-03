#!/bin/bash

FN=/usr/share/applications/HDMIRecord.desktop

dir=$(dirname "$FN")

if [ -e "$FN" ]; then
    rm "$FN"
    update-desktop-database $dir
fi



cp HDMIRecord.desktop $dir
chmod +x $FN

update-desktop-database $dir

