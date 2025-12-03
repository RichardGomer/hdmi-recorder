#!/bin/bash

FN=$1

echo "Waiting for file $FN to exist and be ready..."

BYTES=1849
FS=0
while [ ! -f $FN ] || [ $FS -le $BYTES ]; do 
sleep 0.5; 
FS=$(stat -c%s $FN)
echo "Current file size: $FS bytes";
done; 


ffplay $FN;


sleep 30;v $FN;