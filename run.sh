#!/bin/bash
cd /home/gomers/bin/hdmi-recorder
php record.php
exit_code=$?
echo ""
echo "Script exited with code: $exit_code"
