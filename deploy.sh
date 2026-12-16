#!/bin/bash

USER="jaburket"
SERVER="guardian.it.mtu.edu"
REMOTE_DIR="/local/my_web_files/jaburket/classdb"

# Copy all PHP files to the server
scp -r ./*.php ./styles/ "${USER}@${SERVER}:${REMOTE_DIR}/"

echo "Deploy complete."