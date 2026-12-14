#!/bin/bash

USER="rileyp"
SERVER="colossus.it.mtu.edu"
REMOTE_DIR="/local/my_web_files/rileyp/classdb"

# Copy all PHP files to the server
scp *.php "${USER}@${SERVER}:${REMOTE_DIR}/" 2>/dev/null || scp *.php "${USER}@${SERVER}:${REMOTE_DIR}/"

echo "Deploy complete."